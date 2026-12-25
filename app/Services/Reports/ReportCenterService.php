<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\AlertLog;
use App\Models\Availability;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\DeviceOutage;
use App\Models\Port;
use App\Models\PortGroup;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportCenterService
{
    /**
     * @return array{
     *     device_groups: list<array{id: int, name: string}>,
     *     port_groups: list<array{id: int, name: string}>,
     *     os_list: list<string>
     * }
     */
    public function getFilterOptions(User $user): array
    {
        $deviceGroups = DeviceGroup::hasAccess($user)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get()
            ->map(fn (DeviceGroup $g): array => ['id' => $g->id, 'name' => (string) $g->name])
            ->values()
            ->all();

        $portGroups = PortGroup::hasAccess($user)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get()
            ->map(fn (PortGroup $g): array => ['id' => $g->id, 'name' => (string) $g->name])
            ->values()
            ->all();

        $osList = Device::hasAccess($user)
            ->whereNotNull('os')
            ->where('os', '!=', '')
            ->distinct()
            ->orderBy('os')
            ->pluck('os')
            ->values()
            ->all();

        return [
            'device_groups' => $deviceGroups,
            'port_groups' => $portGroups,
            'os_list' => $osList,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getReportData(User $user, string $type, array $filters, int $limit = 100): array
    {
        return match ($type) {
            'ports' => $this->getPortsReport($user, $filters, $limit),
            'alerts' => $this->getAlertsReport($user, $filters, $limit),
            default => $this->getDevicesReport($user, $filters, $limit),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{headers: list<string>, rows: list<list<string|int|float|null>>}
     */
    public function getCsvRows(User $user, string $type, array $filters): array
    {
        $report = $this->getReportData($user, $type, $filters, 2000);

        return match ($type) {
            'ports' => [
                'headers' => ['设备名称', '端口名称', '端口描述', '状态', '入向速率 (bps)', '出向速率 (bps)', '总速率 (bps)', '入向错包率', '出向错包率'],
                'rows' => array_map(fn (array $r): array => [
                    $r['device_name'],
                    $r['if_name'],
                    $r['if_alias'],
                    $r['status_label'],
                    $r['in_bps'],
                    $r['out_bps'],
                    $r['total_bps'],
                    $r['in_errors_rate'],
                    $r['out_errors_rate'],
                ], $report['rows']),
            ],
            'alerts' => [
                'headers' => ['时间', '设备名称', '告警规则', '严重级别', '状态'],
                'rows' => array_map(fn (array $r): array => [
                    $r['time_logged'],
                    $r['device_name'],
                    $r['rule_name'],
                    $r['severity'],
                    $r['state_label'],
                ], $report['rows']),
            ],
            default => [
                'headers' => ['设备名称', '主机名/IP', '操作系统', '硬件型号', '状态', '24小时可用率 (%)', '延迟 (ms)', '运行时长 (秒)'],
                'rows' => array_map(fn (array $r): array => [
                    $r['name'],
                    $r['hostname'],
                    $r['os'],
                    $r['hardware'],
                    $r['status_label'],
                    $r['availability_24h'],
                    $r['ping_ms'],
                    $r['uptime'],
                ], $report['rows']),
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function getDevicesReport(User $user, array $filters, int $limit): array
    {
        $query = Device::hasAccess($user)
            ->when(! empty($filters['device_group_id']), fn ($q) => $q->inDeviceGroup((int) $filters['device_group_id']))
            ->when(! empty($filters['os']), fn ($q) => $q->where('os', (string) $filters['os']))
            ->when(($filters['status'] ?? 'all') === 'up', fn ($q) => $q->isUp())
            ->when(($filters['status'] ?? 'all') === 'down', fn ($q) => $q->isDown());

        $total = (clone $query)->count();
        $upCount = (clone $query)->isUp()->count();
        $downCount = (clone $query)->isDown()->count();

        $devices = $query
            ->with(['stats:device_id,ping_rtt_last'])
            ->select(['device_id', 'hostname', 'sysName', 'display', 'os', 'hardware', 'status', 'disabled', 'ignore', 'uptime'])
            ->orderBy('status')
            ->orderBy('hostname')
            ->limit($limit)
            ->get();

        $deviceIds = $devices->pluck('device_id')->all();
        $availMap = Availability::query()
            ->where('duration', 86400)
            ->whereIn('device_id', $deviceIds)
            ->pluck('availability_perc', 'device_id');

        $rows = $devices->map(function (Device $device) use ($availMap): array {
            $avail = $availMap->get($device->device_id);
            $pingRtt = $device->stats?->ping_rtt_last;

            return [
                'device_id' => $device->device_id,
                'name' => $device->shortDisplayName(),
                'hostname' => (string) $device->hostname,
                'os' => (string) ($device->os ?? ''),
                'hardware' => (string) ($device->hardware ?? ''),
                'status' => (bool) $device->status,
                'status_label' => $device->disabled ? '已停用' : ($device->status ? '在线' : '离线'),
                'availability_24h' => $avail !== null ? round((float) $avail, 2) : null,
                'ping_ms' => $pingRtt !== null ? round((float) $pingRtt, 2) : null,
                'uptime' => (int) ($device->uptime ?? 0),
                'url' => route('device.overview', ['device' => $device->device_id]),
            ];
        })->values()->all();

        $avgAvail = $availMap->isNotEmpty() ? round((float) $availMap->avg(), 2) : null;

        return [
            'summary' => [
                'total' => $total,
                'up' => $upCount,
                'down' => $downCount,
                'avg_availability_24h' => $avgAvail,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function getPortsReport(User $user, array $filters, int $limit): array
    {
        $query = Port::hasAccess($user)
            ->with(['device:device_id,hostname,sysName,display,status'])
            ->isNotDeleted()
            ->when(! empty($filters['port_group_id']), fn ($q) => $q->inPortGroup((int) $filters['port_group_id']))
            ->when(! empty($filters['device_group_id']), fn ($q) => $q->inDeviceGroup((int) $filters['device_group_id']), fn ($q) => $q->has('device'))
            ->when(! empty($filters['errored_only']), fn ($q) => $q->hasErrors());

        $total = (clone $query)->count();
        $errored = (clone $query)->hasErrors()->count();

        $ports = $query
            ->select([
                'port_id',
                'device_id',
                'ifName',
                'ifDescr',
                'ifAlias',
                'ifOperStatus',
                'ifInOctets_rate',
                'ifOutOctets_rate',
                'ifInErrors_rate',
                'ifOutErrors_rate',
            ])
            ->orderByRaw('(LEAST(COALESCE(ifInOctets_rate, 0), 9223372036854775807) + LEAST(COALESCE(ifOutOctets_rate, 0), 9223372036854775807)) DESC')
            ->limit($limit)
            ->get();

        $rows = $ports->map(function (Port $port): array {
            $inBps = round((float) ($port->ifInOctets_rate ?? 0) * 8, 2);
            $outBps = round((float) ($port->ifOutOctets_rate ?? 0) * 8, 2);

            return [
                'port_id' => $port->port_id,
                'device_name' => $port->device ? $port->device->shortDisplayName() : ('#' . $port->device_id),
                'if_name' => $port->getLabel(),
                'if_alias' => (string) ($port->ifAlias ?? ''),
                'status_label' => $port->ifOperStatus === 'up' ? '在线' : '离线',
                'in_bps' => $inBps,
                'out_bps' => $outBps,
                'total_bps' => round($inBps + $outBps, 2),
                'in_errors_rate' => round((float) ($port->ifInErrors_rate ?? 0), 2),
                'out_errors_rate' => round((float) ($port->ifOutErrors_rate ?? 0), 2),
                'port_url' => route('device.port', ['device' => $port->device_id, 'port' => $port->port_id]),
            ];
        })->values()->all();

        return [
            'summary' => [
                'total' => $total,
                'errored' => $errored,
                'showing' => count($rows),
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function getAlertsReport(User $user, array $filters, int $limit): array
    {
        $days = max(1, min(90, (int) ($filters['days'] ?? 7)));
        $since = Carbon::now()->subDays($days);

        $query = AlertLog::hasAccess($user)
            ->join('devices', 'alert_log.device_id', '=', 'devices.device_id')
            ->join('alert_rules', 'alert_log.rule_id', '=', 'alert_rules.id')
            ->where('alert_log.time_logged', '>=', $since)
            ->when(! empty($filters['device_group_id']), function ($q) use ($filters): void {
                $q->whereIn('alert_log.device_id', function ($sub) use ($filters): void {
                    $sub->select('device_id')
                        ->from('device_group_device')
                        ->where('device_group_id', (int) $filters['device_group_id']);
                });
            });

        $totalEvents = (clone $query)->count();
        $outageCount = DeviceOutage::hasAccess($user)
            ->where('going_down', '>=', $since->timestamp)
            ->count();

        $rows = $query
            ->select([
                'alert_log.id',
                'alert_log.device_id',
                'alert_log.state',
                'alert_log.time_logged',
                'devices.hostname',
                'devices.sysName',
                'devices.display',
                'alert_rules.name as rule_name',
                'alert_rules.severity',
            ])
            ->orderByDesc('alert_log.time_logged')
            ->limit($limit)
            ->get()
            ->map(function ($row): array {
                $deviceName = $row->display ?: ($row->sysName ?: $row->hostname);
                $stateInt = (int) $row->state;
                $stateLabel = match ($stateInt) {
                    0 => '已恢复',
                    1 => '触发告警',
                    2 => '已确认',
                    3 => '级别升级',
                    4 => '级别降低',
                    default => '状态变更',
                };

                return [
                    'id' => (int) $row->id,
                    'device_name' => (string) $deviceName,
                    'rule_name' => (string) $row->rule_name,
                    'severity' => (string) $row->severity,
                    'state' => $stateInt,
                    'state_label' => $stateLabel,
                    'time_logged' => (string) $row->time_logged,
                    'device_url' => route('device.overview', ['device' => $row->device_id]),
                ];
            })
            ->values()
            ->all();

        return [
            'summary' => [
                'days' => $days,
                'total_events' => $totalEvents,
                'outage_count' => $outageCount,
                'showing' => count($rows),
            ],
            'rows' => $rows,
        ];
    }
}
