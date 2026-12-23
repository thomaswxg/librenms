<?php

declare(strict_types=1);

namespace App\Http\Controllers\Custom;

use App\Http\Controllers\Controller;
use App\Jobs\ImportDeviceRowJob;
use App\Models\Device;
use App\Models\DeviceImportRow;
use App\Models\DeviceImportTask;
use App\Models\PollerGroup;
use App\Models\Secret;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeviceImportController extends Controller
{
    private const int MAX_ROWS = 500;

    public function index(Request $request): View
    {
        $this->authorize('create', Device::class);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $secrets = Secret::query()
            ->hasAccess($user)
            ->orderBy('description')
            ->get(['id', 'description', 'secret_type']);

        $pollerGroups = PollerGroup::query()
            ->orderBy('group_name')
            ->get(['id', 'group_name']);

        $tasks = DeviceImportTask::query()
            ->where('user_id', $user->user_id)
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('custom.import.index', [
            'secrets' => $secrets,
            'pollerGroups' => $pollerGroups,
            'tasks' => $tasks,
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $this->authorize('create', Device::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('file');
        if ($file === null) {
            abort(422, '未收到上传文件');
        }

        $parsed = $this->parseCsvFile($file->getRealPath());

        return response()->json([
            'filename' => $file->getClientOriginalName(),
            'total' => count($parsed['rows']),
            'valid_count' => $parsed['valid_count'],
            'invalid_count' => $parsed['invalid_count'],
            'rows' => $parsed['rows'],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Device::class);

        $validated = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'secret_id' => ['nullable', 'integer', 'exists:secrets,id'],
            'rows' => ['required', 'array', 'min:1', 'max:' . self::MAX_ROWS],
            'rows.*.hostname' => ['required', 'string', 'max:255'],
            'rows.*.display' => ['nullable', 'string', 'max:255'],
            'rows.*.snmp_version' => ['nullable', 'in:default,v1,v2c,v3,ping'],
            'rows.*.poller_group' => ['nullable', 'integer', 'min:0'],
            'rows.*.force_add' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $secretId = isset($validated['secret_id']) ? (int) $validated['secret_id'] : null;

        $task = DeviceImportTask::create([
            'user_id' => $user->user_id,
            'filename' => $validated['filename'],
            'status' => 'processing',
            'total_rows' => count($validated['rows']),
        ]);

        foreach ($validated['rows'] as $index => $rowData) {
            $importRow = DeviceImportRow::create([
                'task_id' => $task->id,
                'row_number' => $index + 1,
                'hostname' => trim((string) $rowData['hostname']),
                'display' => isset($rowData['display']) ? trim((string) $rowData['display']) : null,
                'snmp_version' => $rowData['snmp_version'] ?? 'default',
                'poller_group' => (int) ($rowData['poller_group'] ?? 0),
                'force_add' => (bool) ($rowData['force_add'] ?? false),
                'status' => 'pending',
            ]);

            ImportDeviceRowJob::dispatch($importRow->id, $secretId);
        }

        return response()->json([
            'task_id' => $task->id,
            'status' => $task->status,
            'total_rows' => $task->total_rows,
        ]);
    }

    public function show(Request $request, DeviceImportTask $task): JsonResponse
    {
        $this->authorize('create', Device::class);

        $user = $request->user();
        if ($user === null || ($task->user_id !== $user->user_id && ! $user->isAdmin())) {
            abort(403);
        }

        $rows = $task->rows()
            ->orderBy('row_number')
            ->get(['id', 'row_number', 'hostname', 'display', 'snmp_version', 'poller_group', 'status', 'device_id', 'message']);

        return response()->json([
            'id' => $task->id,
            'filename' => $task->filename,
            'status' => $task->status,
            'total_rows' => $task->total_rows,
            'processed_rows' => $task->processed_rows,
            'success_count' => $task->success_count,
            'failed_count' => $task->failed_count,
            'skipped_count' => $task->skipped_count,
            'rows' => $rows,
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('create', Device::class);

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['hostname', 'display', 'snmp_version', 'poller_group', 'force_add']);
            fputcsv($handle, ['192.168.1.1', '核心交换机-01', 'default', '0', '0']);
            fputcsv($handle, ['192.168.1.2', '汇聚交换机-02', 'ping', '0', '1']);
            fclose($handle);
        }, 'librenms-device-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{rows: list<array<string, mixed>>, valid_count: int, invalid_count: int}
     */
    private function parseCsvFile(string|false $path): array
    {
        if ($path === false || ! is_readable($path)) {
            return ['rows' => [], 'valid_count' => 0, 'invalid_count' => 0];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return ['rows' => [], 'valid_count' => 0, 'invalid_count' => 0];
        }

        $rows = [];
        $validCount = 0;
        $invalidCount = 0;
        $headers = null;
        $lineNum = 0;

        while (($data = fgetcsv($handle)) !== false) {
            $lineNum++;
            if ($lineNum === 1) {
                // Strip UTF-8 BOM if present
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($data[0] ?? '')) ?? '';
                $headers = array_map(fn ($h): string => strtolower(trim((string) $h)), $data);
                continue;
            }

            if ($headers === null || count(array_filter($data, fn ($v): bool => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                break;
            }

            $assoc = [];
            foreach ($headers as $idx => $key) {
                $assoc[$key] = trim((string) ($data[$idx] ?? ''));
            }

            $hostname = $assoc['hostname'] ?? '';
            $display = $assoc['display'] ?? '';
            $snmpVersion = strtolower($assoc['snmp_version'] ?? 'default');
            if (! in_array($snmpVersion, ['default', 'v1', 'v2c', 'v3', 'ping'], true)) {
                $snmpVersion = 'default';
            }
            $pollerGroup = is_numeric($assoc['poller_group'] ?? '') ? max(0, (int) $assoc['poller_group']) : 0;
            $forceAdd = in_array(strtolower($assoc['force_add'] ?? '0'), ['1', 'true', 'yes'], true);

            $error = null;
            if ($hostname === '') {
                $error = '主机名或 IP 不能为空';
            } elseif (! filter_var($hostname, FILTER_VALIDATE_IP) && ! filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                $error = '主机名或 IP 格式无效';
            }

            if ($error === null) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            $rows[] = [
                'row_number' => $lineNum,
                'hostname' => $hostname,
                'display' => $display,
                'snmp_version' => $snmpVersion,
                'poller_group' => $pollerGroup,
                'force_add' => $forceAdd,
                'valid' => $error === null,
                'error' => $error,
            ];
        }

        fclose($handle);

        return [
            'rows' => $rows,
            'valid_count' => $validCount,
            'invalid_count' => $invalidCount,
        ];
    }
}
