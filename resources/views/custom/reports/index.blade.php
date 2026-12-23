@extends('layouts.librenmsv1')

@section('title', '报表中心')

@section('content')
<div class="container-fluid">
    <div
        x-data="{
            type: 'devices',
            deviceGroupId: '',
            portGroupId: '',
            os: '',
            status: 'all',
            erroredOnly: false,
            days: 7,
            loading: false,
            error: null,
            result: null,
            dataUrl: @js(route('reports.data')),
            exportUrl: @js(route('reports.export')),
            init() {
                this.load();
            },
            buildParams() {
                const p = new URLSearchParams();
                p.set('type', this.type);
                if (this.deviceGroupId) p.set('device_group_id', this.deviceGroupId);
                if (this.portGroupId) p.set('port_group_id', this.portGroupId);
                if (this.os) p.set('os', this.os);
                if (this.status) p.set('status', this.status);
                if (this.erroredOnly) p.set('errored_only', '1');
                if (this.days) p.set('days', String(this.days));
                return p;
            },
            async load() {
                this.loading = true;
                this.error = null;
                try {
                    const res = await fetch(`${this.dataUrl}?${this.buildParams().toString()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    this.result = await res.json();
                } catch (e) {
                    this.error = e.message || '加载报表失败';
                } finally {
                    this.loading = false;
                }
            },
            switchTab(newType) {
                this.type = newType;
                this.load();
            },
            downloadCsv() {
                window.location.href = `${this.exportUrl}?${this.buildParams().toString()}`;
            },
            formatBps(bps) {
                const val = Number(bps || 0);
                if (val >= 1e9) return `${(val / 1e9).toFixed(2)} Gbps`;
                if (val >= 1e6) return `${(val / 1e6).toFixed(2)} Mbps`;
                if (val >= 1e3) return `${(val / 1e3).toFixed(1)} Kbps`;
                return `${Math.round(val)} bps`;
            }
        }"
        class="tw:space-y-4 tw:pb-8"
    >
        {{-- 页头 --}}
        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3 tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:px-4 tw:py-3 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div>
                <h1 class="tw:m-0 tw:text-lg tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">运维报表中心</h1>
                <p class="tw:m-0 tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400">统一汇总设备可用率、端口流量与错包、告警与故障中断记录，支持 UTF-8 CSV 导出</p>
            </div>
            <div class="tw:flex tw:items-center tw:gap-2">
                <button type="button" @click="load()" :disabled="loading"
                        class="tw:inline-flex tw:h-8 tw:items-center tw:gap-1.5 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-3 tw:text-xs tw:font-medium tw:text-slate-700 hover:tw:bg-slate-50 tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                    <i class="fa fa-refresh" :class="loading ? 'fa-spin' : ''"></i>
                    <span>刷新数据</span>
                </button>
                <button type="button" @click="downloadCsv()"
                        class="tw:inline-flex tw:h-8 tw:items-center tw:gap-1.5 tw:rounded-lg tw:bg-emerald-600 tw:px-3 tw:text-xs tw:font-medium tw:text-white hover:tw:bg-emerald-700">
                    <i class="fa fa-download"></i>
                    <span>导出 CSV</span>
                </button>
            </div>
        </div>

        {{-- 报表类型切换 & 筛选条件 --}}
        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3 tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:flex tw:gap-2">
                <button type="button" @click="switchTab('devices')"
                        class="tw:rounded-lg tw:px-3 tw:py-1.5 tw:text-xs tw:font-medium tw:transition"
                        :class="type === 'devices' ? 'tw:bg-blue-600 tw:text-white' : 'tw:bg-slate-100 tw:text-slate-700 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-200'">
                    设备与可用率报表
                </button>
                <button type="button" @click="switchTab('ports')"
                        class="tw:rounded-lg tw:px-3 tw:py-1.5 tw:text-xs tw:font-medium tw:transition"
                        :class="type === 'ports' ? 'tw:bg-blue-600 tw:text-white' : 'tw:bg-slate-100 tw:text-slate-700 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-200'">
                    端口流量与错包报表
                </button>
                <button type="button" @click="switchTab('alerts')"
                        class="tw:rounded-lg tw:px-3 tw:py-1.5 tw:text-xs tw:font-medium tw:transition"
                        :class="type === 'alerts' ? 'tw:bg-blue-600 tw:text-white' : 'tw:bg-slate-100 tw:text-slate-700 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-200'">
                    告警与故障中断报表
                </button>
            </div>

            <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
                <select x-model="deviceGroupId" @change="load()"
                        class="tw:h-8 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                    <option value="">全部设备分组</option>
                    @foreach($filterOptions['device_groups'] as $group)
                        <option value="{{ $group['id'] }}">{{ $group['name'] }}</option>
                    @endforeach
                </select>

                <template x-if="type === 'devices'">
                    <div class="tw:flex tw:gap-2">
                        <select x-model="os" @change="load()"
                                class="tw:h-8 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                            <option value="">全部操作系统</option>
                            @foreach($filterOptions['os_list'] as $osName)
                                <option value="{{ $osName }}">{{ $osName }}</option>
                            @endforeach
                        </select>
                        <select x-model="status" @change="load()"
                                class="tw:h-8 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                            <option value="all">全部状态</option>
                            <option value="up">仅在线</option>
                            <option value="down">仅离线</option>
                        </select>
                    </div>
                </template>

                <template x-if="type === 'ports'">
                    <div class="tw:flex tw:items-center tw:gap-2">
                        <select x-model="portGroupId" @change="load()"
                                class="tw:h-8 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                            <option value="">全部端口分组</option>
                            @foreach($filterOptions['port_groups'] as $pg)
                                <option value="{{ $pg['id'] }}">{{ $pg['name'] }}</option>
                            @endforeach
                        </select>
                        <label class="tw:inline-flex tw:items-center tw:gap-1.5 tw:text-xs tw:text-slate-700 tw:dark:text-dark-white-200">
                            <input type="checkbox" x-model="erroredOnly" @change="load()">
                            <span>仅错包端口</span>
                        </label>
                    </div>
                </template>

                <template x-if="type === 'alerts'">
                    <select x-model="days" @change="load()"
                            class="tw:h-8 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                        <option value="1">最近 24 小时</option>
                        <option value="7">最近 7 天</option>
                        <option value="30">最近 30 天</option>
                        <option value="90">最近 90 天</option>
                    </select>
                </template>
            </div>
        </div>

        {{-- 错误提示 --}}
        <div x-show="error" x-cloak class="tw:rounded-lg tw:bg-red-50 tw:p-3 tw:text-xs tw:text-red-700 tw:dark:bg-red-950/50 tw:dark:text-red-300" x-text="error"></div>

        {{-- 报表数据表格 --}}
        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:mb-3 tw:flex tw:flex-wrap tw:gap-4 tw:text-xs tw:text-slate-600 tw:dark:text-dark-white-300" x-show="result?.summary">
                <template x-if="type === 'devices'">
                    <div class="tw:flex tw:gap-4">
                        <span>匹配设备：<strong x-text="result?.summary?.total ?? 0">0</strong></span>
                        <span class="tw:text-emerald-600">在线：<strong x-text="result?.summary?.up ?? 0">0</strong></span>
                        <span class="tw:text-red-600">离线：<strong x-text="result?.summary?.down ?? 0">0</strong></span>
                        <span>24h 平均可用率：<strong x-text="result?.summary?.avg_availability_24h !== null && result?.summary?.avg_availability_24h !== undefined ? result.summary.avg_availability_24h + '%' : '—'">—</strong></span>
                    </div>
                </template>
                <template x-if="type === 'ports'">
                    <div class="tw:flex tw:gap-4">
                        <span>匹配端口：<strong x-text="result?.summary?.total ?? 0">0</strong></span>
                        <span class="tw:text-amber-600">错包端口：<strong x-text="result?.summary?.errored ?? 0">0</strong></span>
                        <span>当前预览：<strong x-text="result?.summary?.showing ?? 0">0</strong> 条</span>
                    </div>
                </template>
                <template x-if="type === 'alerts'">
                    <div class="tw:flex tw:gap-4">
                        <span>统计周期：最近 <strong x-text="result?.summary?.days ?? 7">7</strong> 天</span>
                        <span>告警日志事件：<strong x-text="result?.summary?.total_events ?? 0">0</strong></span>
                        <span class="tw:text-red-600">设备中断次数：<strong x-text="result?.summary?.outage_count ?? 0">0</strong></span>
                    </div>
                </template>
            </div>

            <div class="tw:overflow-x-auto">
                {{-- 设备报表 --}}
                <table x-show="type === 'devices'" class="tw:w-full tw:text-left tw:text-xs">
                    <thead>
                        <tr class="tw:border-b tw:border-slate-200 tw:text-slate-500 tw:dark:border-dark-gray-200 tw:dark:text-dark-white-400">
                            <th class="tw:py-2 tw:pr-3">设备名称</th>
                            <th class="tw:py-2 tw:pr-3">主机名 / IP</th>
                            <th class="tw:py-2 tw:pr-3">操作系统</th>
                            <th class="tw:py-2 tw:pr-3">硬件型号</th>
                            <th class="tw:py-2 tw:pr-3">状态</th>
                            <th class="tw:py-2 tw:pr-3 tw:text-right">24h 可用率</th>
                            <th class="tw:py-2 tw:text-right">Ping 延迟</th>
                        </tr>
                    </thead>
                    <tbody class="tw:divide-y tw:divide-slate-100 tw:dark:divide-dark-gray-300">
                        <template x-for="row in (result?.rows || [])" :key="row.device_id">
                            <tr>
                                <td class="tw:py-2 tw:pr-3 tw:font-medium"><a :href="row.url" class="tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400" x-text="row.name"></a></td>
                                <td class="tw:py-2 tw:pr-3 tw:text-slate-600 tw:dark:text-dark-white-300" x-text="row.hostname"></td>
                                <td class="tw:py-2 tw:pr-3" x-text="row.os || '—'"></td>
                                <td class="tw:py-2 tw:pr-3" x-text="row.hardware || '—'"></td>
                                <td class="tw:py-2 tw:pr-3">
                                    <span class="tw:rounded tw:px-1.5 tw:py-0.5 tw:text-[11px]"
                                          :class="row.status ? 'tw:bg-emerald-100 tw:text-emerald-700 tw:dark:bg-emerald-950 tw:dark:text-emerald-300' : 'tw:bg-red-100 tw:text-red-700 tw:dark:bg-red-950 tw:dark:text-red-300'"
                                          x-text="row.status_label"></span>
                                </td>
                                <td class="tw:py-2 tw:pr-3 tw:text-right" x-text="row.availability_24h !== null ? row.availability_24h + '%' : '—'"></td>
                                <td class="tw:py-2 tw:text-right" x-text="row.ping_ms !== null ? row.ping_ms + ' ms' : '—'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                {{-- 端口报表 --}}
                <table x-show="type === 'ports'" x-cloak class="tw:w-full tw:text-left tw:text-xs">
                    <thead>
                        <tr class="tw:border-b tw:border-slate-200 tw:text-slate-500 tw:dark:border-dark-gray-200 tw:dark:text-dark-white-400">
                            <th class="tw:py-2 tw:pr-3">设备</th>
                            <th class="tw:py-2 tw:pr-3">端口</th>
                            <th class="tw:py-2 tw:pr-3">描述</th>
                            <th class="tw:py-2 tw:pr-3">状态</th>
                            <th class="tw:py-2 tw:pr-3 tw:text-right">入向速率</th>
                            <th class="tw:py-2 tw:pr-3 tw:text-right">出向速率</th>
                            <th class="tw:py-2 tw:text-right">入/出错包率</th>
                        </tr>
                    </thead>
                    <tbody class="tw:divide-y tw:divide-slate-100 tw:dark:divide-dark-gray-300">
                        <template x-for="row in (result?.rows || [])" :key="row.port_id">
                            <tr>
                                <td class="tw:py-2 tw:pr-3 tw:font-medium" x-text="row.device_name"></td>
                                <td class="tw:py-2 tw:pr-3"><a :href="row.port_url" class="tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400" x-text="row.if_name"></a></td>
                                <td class="tw:py-2 tw:pr-3 tw:text-slate-500" x-text="row.if_alias || '—'"></td>
                                <td class="tw:py-2 tw:pr-3" x-text="row.status_label"></td>
                                <td class="tw:py-2 tw:pr-3 tw:text-right tw:text-blue-600" x-text="formatBps(row.in_bps)"></td>
                                <td class="tw:py-2 tw:pr-3 tw:text-right tw:text-emerald-600" x-text="formatBps(row.out_bps)"></td>
                                <td class="tw:py-2 tw:text-right" x-text="row.in_errors_rate + ' / ' + row.out_errors_rate"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                {{-- 告警报表 --}}
                <table x-show="type === 'alerts'" x-cloak class="tw:w-full tw:text-left tw:text-xs">
                    <thead>
                        <tr class="tw:border-b tw:border-slate-200 tw:text-slate-500 tw:dark:border-dark-gray-200 tw:dark:text-dark-white-400">
                            <th class="tw:py-2 tw:pr-3">时间</th>
                            <th class="tw:py-2 tw:pr-3">设备</th>
                            <th class="tw:py-2 tw:pr-3">告警规则</th>
                            <th class="tw:py-2 tw:pr-3">级别</th>
                            <th class="tw:py-2">状态</th>
                        </tr>
                    </thead>
                    <tbody class="tw:divide-y tw:divide-slate-100 tw:dark:divide-dark-gray-300">
                        <template x-for="row in (result?.rows || [])" :key="row.id">
                            <tr>
                                <td class="tw:py-2 tw:pr-3 tw:text-slate-500" x-text="row.time_logged"></td>
                                <td class="tw:py-2 tw:pr-3 tw:font-medium"><a :href="row.device_url" class="tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400" x-text="row.device_name"></a></td>
                                <td class="tw:py-2 tw:pr-3" x-text="row.rule_name"></td>
                                <td class="tw:py-2 tw:pr-3" x-text="row.severity"></td>
                                <td class="tw:py-2" x-text="row.state_label"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
