<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\Alert;
use App\Models\Availability;
use App\Models\CustomMap;
use App\Models\Device;
use App\Models\DeviceStats;
use App\Models\Eventlog;
use App\Models\Link;
use App\Models\Port;
use App\Models\PortGroup;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use LibreNMS\Enum\AlertState;

class CockpitSummaryService
{
    private const int CACHE_TTL_SECONDS = 15;

    /**
     * Build the aggregated cockpit payload for the given user.
     *
     * @return array<string, mixed>
     */
    public function getSummary(User $user, ?int $portGroupId = null): array
    {
        $cacheKey = sprintf('cockpit:summary:u%d:pg%d', $user->user_id, $portGroupId ?? 0);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($user, $portGroupId): array {
            $deviceCounts = $this->getDeviceCounts($user);
            $portCounts = $this->getPortCounts($user);
            $alertsData = $this->getAlertData($user);
            $trafficSnapshot = $this->getTrafficSnapshot($user, $portGroupId);

            return [
                'generated_at' => Carbon::now()->toIso8601String(),
                'cache_ttl' => self::CACHE_TTL_SECONDS,
                'kpi' => [
                    'devices' => $deviceCounts,
                    'ports' => $portCounts,
                    'alerts' => $alertsData['counts'],
                    'availability_24h' => $this->getAvailability24h($user),
                    'traffic' => $trafficSnapshot,
                ],
                'device_status' => $deviceCounts,
                'alert_summary' => $alertsData['items'],
                'top_traffic' => $this->getTopTraffic($user, $portGroupId),
                'top_devices' => $this->getTopDevices($user),
                'event_timeline' => $this->getEventTimeline($user),
                'topology_preview' => $this->getTopologyPreview($user),
                'port_groups' => $this->getPortGroups($user),
            ];
        });
    }

    /**
     * @return array{total: int, up: int, down: int, ignored: int, disabled: int}
     */
    private function getDeviceCounts(User $user): array
    {
        $base = Device::hasAccess($user);

        return [
            'total' => (clone $base)->count(),
            'up' => (clone $base)->isUp()->count(),
            'down' => (clone $base)->isDown()->count(),
            'ignored' => (clone $base)->isIgnored()->count(),
            'disabled' => (clone $base)->isDisabled()->count(),
        ];
    }

    /**
     * @return array{total: int, up: int, down: int, errored: int, disabled: int}
     */
    private function getPortCounts(User $user): array
    {
        $base = Port::hasAccess($user)->isNotDeleted();

        return [
            'total' => (clone $base)->count(),
            'up' => (clone $base)->isUp()->count(),
            'down' => (clone $base)->isDown()->count(),
            'errored' => (clone $base)->hasErrors()->count(),
            'disabled' => (clone $base)->isDisabled()->count(),
        ];
    }

    /**
     * @return array{
     *     counts: array{total: int, active: int, acknowledged: int, critical: int, warning: int},
     *     items: list<array<string, mixed>>
     * }
     */
    private function getAlertData(User $user): array
    {
        $activeStates = [
            AlertState::ACTIVE,
            AlertState::ACKNOWLEDGED,
            AlertState::WORSE,
            AlertState::BETTER,
            AlertState::CHANGED,
        ];

        $rows = Alert::hasAccess($user)
            ->join('alert_rules', 'alerts.rule_id', '=', 'alert_rules.id')
            ->join('devices', 'alerts.device_id', '=', 'devices.device_id')
            ->whereIn('alerts.state', $activeStates)
            ->select([
                'alerts.id',
                'alerts.device_id',
                'alerts.state',
                'alerts.timestamp',
                'alert_rules.name as rule_name',
                'alert_rules.severity',
                'devices.hostname',
                'devices.sysName',
                'devices.display',
            ])
            ->orderByRaw("CASE alert_rules.severity WHEN 'critical' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END")
            ->orderByDesc('alerts.timestamp')
            ->get();

        $counts = [
            'total' => $rows->count(),
            'active' => $rows->where('state', '!=', AlertState::ACKNOWLEDGED)->count(),
            'acknowledged' => $rows->where('state', AlertState::ACKNOWLEDGED)->count(),
            'critical' => $rows->where('severity', 'critical')->count(),
            'warning' => $rows->where('severity', 'warning')->count(),
        ];

        $items = $rows->take(8)->map(function ($row): array {
            $deviceName = $row->display ?: ($row->sysName ?: $row->hostname);

            return [
                'id' => (int) $row->id,
                'device_id' => (int) $row->device_id,
                'device_name' => (string) $deviceName,
                'hostname' => (string) $row->hostname,
                'rule_name' => (string) $row->rule_name,
                'severity' => (string) $row->severity,
                'state' => (int) $row->state,
                'acknowledged' => (int) $row->state === AlertState::ACKNOWLEDGED,
                'timestamp' => $row->timestamp ? Carbon::parse((string) $row->timestamp)->toIso8601String() : null,
                'device_url' => route('device.overview', ['device' => $row->device_id]),
            ];
        })->values()->all();

        return [
            'counts' => $counts,
            'items' => $items,
        ];
    }

    private function getAvailability24h(User $user): ?float
    {
        $avg = Availability::query()
            ->where('duration', 86400)
            ->whereIn('device_id', Device::hasAccess($user)->select('device_id'))
            ->avg('availability_perc');

        return $avg !== null ? round((float) $avg, 2) : null;
    }

    /**
     * @return array{total_in_bps: float, total_out_bps: float, total_bps: float, active_ports: int}
     */
    private function getTrafficSnapshot(User $user, ?int $portGroupId): array
    {
        $since = Carbon::now()->subMinutes(15)->timestamp;

        $row = Port::hasAccess($user)
            ->isValid()
            ->isUp()
            ->where('poll_time', '>', $since)
            ->when($portGroupId, fn ($query) => $query->inPortGroup($portGroupId))
            ->select([
                DB::raw('COALESCE(SUM(LEAST(ifInOctets_rate, 9223372036854775807)), 0) as in_octets'),
                DB::raw('COALESCE(SUM(LEAST(ifOutOctets_rate, 9223372036854775807)), 0) as out_octets'),
                DB::raw('COUNT(*) as active_ports'),
            ])
            ->first();

        $inBps = ((float) ($row->in_octets ?? 0)) * 8;
        $outBps = ((float) ($row->out_octets ?? 0)) * 8;

        return [
            'total_in_bps' => round($inBps, 2),
            'total_out_bps' => round($outBps, 2),
            'total_bps' => round($inBps + $outBps, 2),
            'active_ports' => (int) ($row->active_ports ?? 0),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getTopTraffic(User $user, ?int $portGroupId): array
    {
        $since = Carbon::now()->subMinutes(15)->timestamp;

        return Port::hasAccess($user)
            ->with(['device:device_id,hostname,sysName,display,status,os'])
            ->isValid()
            ->isUp()
            ->where('poll_time', '>', $since)
            ->when($portGroupId, fn ($query) => $query->inPortGroup($portGroupId), fn ($query) => $query->has('device'))
            ->select([
                'port_id',
                'device_id',
                'ifName',
                'ifDescr',
                'ifAlias',
                'ifSpeed',
                'ifInOctets_rate',
                'ifOutOctets_rate',
            ])
            ->orderByRaw('(LEAST(ifInOctets_rate, 9223372036854775807) + LEAST(ifOutOctets_rate, 9223372036854775807)) DESC')
            ->limit(8)
            ->get()
            ->map(function (Port $port): array {
                $inBps = (float) ($port->ifInOctets_rate ?? 0) * 8;
                $outBps = (float) ($port->ifOutOctets_rate ?? 0) * 8;
                $speed = (float) ($port->ifSpeed ?? 0);
                $utilPct = $speed > 0 ? round((max($inBps, $outBps) / $speed) * 100, 1) : null;

                return [
                    'port_id' => $port->port_id,
                    'device_id' => $port->device_id,
                    'device_name' => $port->device ? $port->device->shortDisplayName() : ('#' . $port->device_id),
                    'if_name' => $port->getLabel(),
                    'if_alias' => (string) ($port->ifAlias ?? ''),
                    'in_bps' => round($inBps, 2),
                    'out_bps' => round($outBps, 2),
                    'total_bps' => round($inBps + $outBps, 2),
                    'utilization_pct' => $utilPct,
                    'port_url' => route('device.port', ['device' => $port->device_id, 'port' => $port->port_id]),
                    'device_url' => route('device.overview', ['device' => $port->device_id]),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getTopDevices(User $user): array
    {
        return Device::hasAccess($user)
            ->isUp()
            ->with(['stats:device_id,ping_rtt_last'])
            ->select([
                'device_id',
                'hostname',
                'sysName',
                'display',
                'os',
                'hardware',
                'status',
                'uptime',
            ])
            ->orderByDesc(
                DeviceStats::select('ping_rtt_last')->whereColumn('device_stats.device_id', 'devices.device_id')
            )
            ->limit(6)
            ->get()
            ->map(function (Device $device): array {
                $pingRtt = $device->stats?->ping_rtt_last;

                return [
                    'device_id' => $device->device_id,
                    'name' => $device->shortDisplayName(),
                    'os' => (string) ($device->os ?? ''),
                    'hardware' => (string) ($device->hardware ?? ''),
                    'ping_ms' => $pingRtt !== null ? round((float) $pingRtt, 2) : null,
                    'uptime' => (int) ($device->uptime ?? 0),
                    'status' => (bool) $device->status,
                    'url' => route('device.overview', ['device' => $device->device_id]),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getEventTimeline(User $user): array
    {
        return Eventlog::hasAccess($user)
            ->with(['device:device_id,hostname,sysName,display,status'])
            ->select(['event_id', 'device_id', 'datetime', 'message', 'type', 'severity'])
            ->orderByDesc('datetime')
            ->limit(10)
            ->get()
            ->map(function (Eventlog $event): array {
                return [
                    'event_id' => $event->event_id,
                    'device_id' => $event->device_id,
                    'device_name' => $event->device ? $event->device->shortDisplayName() : ('#' . $event->device_id),
                    'type' => (string) ($event->type ?? ''),
                    'message' => (string) ($event->message ?? ''),
                    'severity' => (int) ($event->severity ?? 0),
                    'datetime' => $event->datetime ? Carbon::parse((string) $event->datetime)->toIso8601String() : null,
                    'device_url' => $event->device_id ? route('device.overview', ['device' => $event->device_id]) : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{links_count: int, maps: list<array{id: int, name: string, url: string}>, links: list<array<string, mixed>>}
     */
    private function getTopologyPreview(User $user): array
    {
        $linksQuery = Link::hasAccess($user)->where('active', 1);
        $linksCount = (clone $linksQuery)->count();

        $links = $linksQuery
            ->with([
                'localDevice:device_id,hostname,sysName,display,status',
                'remoteDevice:device_id,hostname,sysName,display,status',
            ])
            ->limit(12)
            ->get()
            ->map(function (Link $link): array {
                return [
                    'local_device_id' => $link->local_device_id,
                    'local_name' => $link->localDevice ? $link->localDevice->shortDisplayName() : ('#' . $link->local_device_id),
                    'local_up' => $link->localDevice ? (bool) $link->localDevice->status : true,
                    'remote_device_id' => $link->remote_device_id,
                    'remote_name' => $link->remoteDevice ? $link->remoteDevice->shortDisplayName() : (string) ($link->remote_hostname ?: '#' . $link->remote_device_id),
                    'remote_up' => $link->remoteDevice ? (bool) $link->remoteDevice->status : true,
                    'protocol' => (string) ($link->protocol ?? ''),
                ];
            })
            ->values()
            ->all();

        $maps = CustomMap::hasAccess($user)
            ->select(['custom_map_id', 'name'])
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (CustomMap $map): array => [
                'id' => $map->custom_map_id,
                'name' => (string) $map->name,
                'url' => route('maps.custom.show', ['map' => $map->custom_map_id]),
            ])
            ->values()
            ->all();

        return [
            'links_count' => $linksCount,
            'maps' => $maps,
            'links' => $links,
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function getPortGroups(User $user): array
    {
        return PortGroup::hasAccess($user)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get()
            ->map(fn (PortGroup $group): array => [
                'id' => $group->id,
                'name' => (string) $group->name,
            ])
            ->values()
            ->all();
    }
}
