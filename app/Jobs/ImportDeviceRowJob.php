<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Device\ValidateDeviceAndCreate;
use App\Models\Device;
use App\Models\DeviceImportRow;
use App\Models\DeviceImportTask;
use App\Models\DevicePollingMethod;
use App\Models\Secret;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LibreNMS\Enum\PollingMethodType;
use LibreNMS\Exceptions\HostExistsException;
use Throwable;

class ImportDeviceRowJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public function __construct(
        public int $rowId,
        public ?int $secretId = null,
    ) {
    }

    public function handle(ValidateDeviceAndCreate $creator): void
    {
        $row = DeviceImportRow::query()->find($this->rowId);
        if (! $row instanceof DeviceImportRow) {
            return;
        }

        $status = 'failed';
        $deviceId = null;
        $message = '';

        try {
            $device = new Device([
                'hostname' => $row->hostname,
                'display' => $row->display ?: null,
                'poller_group' => $row->poller_group,
            ]);

            $pollingMethods = null;
            if ($row->snmp_version === 'ping') {
                $pollingMethods = collect([
                    new DevicePollingMethod([
                        'method_type' => PollingMethodType::Icmp,
                        'affects_availability' => true,
                    ]),
                ]);
            } elseif ($this->secretId !== null) {
                $secret = Secret::query()->find($this->secretId);
                if ($secret instanceof Secret) {
                    $pollingMethods = collect([
                        new DevicePollingMethod([
                            'method_type' => PollingMethodType::Snmp,
                            'secret_id' => $secret->id,
                            'affects_availability' => true,
                        ]),
                    ]);
                }
            }

            $created = $creator->execute(
                device: $device,
                pollingMethods: $pollingMethods,
                force: $row->force_add,
                pingFallback: false,
            );

            if ($created) {
                $status = 'success';
                $deviceId = $device->device_id;
                $message = '导入成功';
            } else {
                $status = 'failed';
                $message = '设备创建未完成';
            }
        } catch (HostExistsException $e) {
            $status = 'skipped';
            $message = '设备已存在（跳过）：' . Str::limit($e->getMessage(), 200);
        } catch (Throwable $e) {
            $status = 'failed';
            // Desensitize any potential credential patterns before persisting audit log
            $sanitized = preg_replace('/(community|authpass|cryptopass|password)\s*[:=]\s*\S+/i', '$1=***', $e->getMessage()) ?? $e->getMessage();
            $message = Str::limit($sanitized, 400);
        }

        DB::transaction(function () use ($row, $status, $deviceId, $message): void {
            $row->update([
                'status' => $status,
                'device_id' => $deviceId,
                'message' => $message,
            ]);

            $task = DeviceImportTask::query()->lockForUpdate()->find($row->task_id);
            if (! $task instanceof DeviceImportTask) {
                return;
            }

            $task->processed_rows++;
            if ($status === 'success') {
                $task->success_count++;
            } elseif ($status === 'skipped') {
                $task->skipped_count++;
            } else {
                $task->failed_count++;
            }

            $task->status = $task->processed_rows >= $task->total_rows ? 'completed' : 'processing';
            $task->save();
        });
    }
}
