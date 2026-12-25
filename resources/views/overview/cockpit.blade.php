<div
    x-data="cockpitDashboard({ summaryUrl: @js(route('cockpit.summary')) })"
    class="tw:space-y-4 tw:pb-8"
>
    {{-- 顶部运行栏 & 刷新控制 --}}
    <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3 tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:px-4 tw:py-3 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
        <div class="tw:flex tw:items-center tw:gap-3">
            <div class="tw:flex tw:h-9 tw:w-9 tw:items-center tw:justify-center tw:rounded-lg tw:bg-blue-50 tw:text-blue-600 tw:dark:bg-blue-950/50 tw:dark:text-blue-400">
                <i class="fa fa-tachometer fa-lg" aria-hidden="true"></i>
            </div>
            <div>
                <h1 class="tw:m-0 tw:text-lg tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">
                    网络运行驾驶舱
                </h1>
                <div class="tw:flex tw:items-center tw:gap-2 tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400">
                    <span class="tw:inline-block tw:h-2 tw:w-2 tw:rounded-full"
                          :class="error ? 'tw:bg-red-500' : (paused ? 'tw:bg-amber-500' : 'tw:bg-emerald-500')"></span>
                    <span x-show="!error && !paused">实时监控中</span>
                    <span x-show="paused" x-cloak>已暂停刷新</span>
                    <span x-show="error" x-cloak class="tw:text-red-500" x-text="'异常：' + error"></span>
                    <span>·</span>
                    <span>更新于 <strong x-text="formatTime(generatedAt)">—</strong></span>
                </div>
            </div>
        </div>

        <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
            {{-- 端口分组口径选择 --}}
            <select
                class="tw:h-8 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:text-slate-700 tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100"
                @change="changePortGroup($event.target.value)"
                aria-label="流量统计口径"
            >
                <option value="">全网端口汇总</option>
                <template x-for="pg in (data?.port_groups || [])" :key="pg.id">
                    <option :value="pg.id" x-text="pg.name"></option>
                </template>
            </select>

            {{-- 刷新周期 --}}
            <select
                class="tw:h-8 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:text-slate-700 tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100"
                :value="intervalSeconds"
                @change="changeInterval($event.target.value)"
                aria-label="刷新周期"
            >
                <option value="15">每 15 秒</option>
                <option value="30">每 30 秒</option>
                <option value="60">每 60 秒</option>
            </select>

            <button
                type="button"
                @click="togglePause()"
                class="tw:inline-flex tw:h-8 tw:items-center tw:gap-1.5 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-3 tw:text-xs tw:font-medium tw:text-slate-700 tw:hover:bg-slate-50 tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100 tw:dark:hover:bg-dark-gray-300"
            >
                <i class="fa" :class="paused ? 'fa-play' : 'fa-pause'" aria-hidden="true"></i>
                <span x-text="paused ? '恢复' : '暂停'"></span>
            </button>

            <button
                type="button"
                @click="fetchSummary()"
                :disabled="loading"
                class="tw:inline-flex tw:h-8 tw:items-center tw:gap-1.5 tw:rounded-lg tw:bg-blue-600 tw:px-3 tw:text-xs tw:font-medium tw:text-white tw:hover:bg-blue-700 tw:disabled:opacity-60"
            >
                <i class="fa fa-refresh" :class="loading ? 'fa-spin' : ''" aria-hidden="true"></i>
                <span>立即刷新</span>
            </button>

            <a
                href="{{ route('overview', ['classic' => 1]) }}"
                class="tw:inline-flex tw:h-8 tw:items-center tw:gap-1.5 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-3 tw:text-xs tw:font-medium tw:text-slate-600 tw:hover:bg-slate-50 tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-200 tw:dark:hover:bg-dark-gray-300"
            >
                <i class="fa fa-th-large" aria-hidden="true"></i>
                <span>经典组件</span>
            </a>
        </div>
    </div>

    {{-- Row 1: 核心 KPI 卡片 --}}
    <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:sm:grid-cols-2 tw:xl:grid-cols-4">
        {{-- 设备在线 --}}
        <a href="{{ route('devices') }}" class="tw:block tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:no-underline tw:shadow-xs tw:transition hover:tw:border-blue-400 tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:flex tw:items-center tw:justify-between">
                <span class="tw:text-xs tw:font-medium tw:text-slate-500 tw:dark:text-dark-white-400">设备在线状态</span>
                <span class="tw:rounded-full tw:bg-emerald-50 tw:px-2 tw:py-0.5 tw:text-xs tw:font-semibold tw:text-emerald-700 tw:dark:bg-emerald-950/50 tw:dark:text-emerald-400"
                      x-text="deviceOnlinePct() + '%'">0%</span>
            </div>
            <div class="tw:mt-2 tw:flex tw:items-baseline tw:gap-2">
                <span class="tw:text-2xl tw:font-bold tw:text-slate-900 tw:dark:text-dark-white-100" x-text="data?.kpi?.devices?.up ?? '—'">—</span>
                <span class="tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400">/ <span x-text="data?.kpi?.devices?.total ?? '—'">—</span> 台设备</span>
            </div>
            <div class="tw:mt-2 tw:flex tw:gap-3 tw:text-xs">
                <span class="tw:text-red-600 tw:dark:text-red-400">离线 <strong x-text="data?.kpi?.devices?.down ?? 0">0</strong></span>
                <span class="tw:text-slate-500 tw:dark:text-dark-white-400">停用 <strong x-text="data?.kpi?.devices?.disabled ?? 0">0</strong></span>
            </div>
        </a>

        {{-- 活动告警 --}}
        <a href="{{ url('alerts') }}" class="tw:block tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:no-underline tw:shadow-xs tw:transition hover:tw:border-red-400 tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:flex tw:items-center tw:justify-between">
                <span class="tw:text-xs tw:font-medium tw:text-slate-500 tw:dark:text-dark-white-400">活动告警</span>
                <span class="tw:rounded-full tw:bg-red-50 tw:px-2 tw:py-0.5 tw:text-xs tw:font-semibold tw:text-red-700 tw:dark:bg-red-950/50 tw:dark:text-red-400">
                    严重 <span x-text="data?.kpi?.alerts?.critical ?? 0">0</span>
                </span>
            </div>
            <div class="tw:mt-2 tw:flex tw:items-baseline tw:gap-2">
                <span class="tw:text-2xl tw:font-bold tw:text-slate-900 tw:dark:text-dark-white-100" x-text="data?.kpi?.alerts?.active ?? '—'">—</span>
                <span class="tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400">条未确认</span>
            </div>
            <div class="tw:mt-2 tw:flex tw:gap-3 tw:text-xs">
                <span class="tw:text-amber-600 tw:dark:text-amber-400">警告 <strong x-text="data?.kpi?.alerts?.warning ?? 0">0</strong></span>
                <span class="tw:text-slate-500 tw:dark:text-dark-white-400">已确认 <strong x-text="data?.kpi?.alerts?.acknowledged ?? 0">0</strong></span>
            </div>
        </a>

        {{-- 24 小时可用率 --}}
        <a href="{{ route('outages') }}" class="tw:block tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:no-underline tw:shadow-xs tw:transition hover:tw:border-blue-400 tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:flex tw:items-center tw:justify-between">
                <span class="tw:text-xs tw:font-medium tw:text-slate-500 tw:dark:text-dark-white-400">24 小时平均可用率</span>
                <i class="fa fa-shield tw:text-blue-500" aria-hidden="true"></i>
            </div>
            <div class="tw:mt-2 tw:flex tw:items-baseline tw:gap-1">
                <span class="tw:text-2xl tw:font-bold tw:text-slate-900 tw:dark:text-dark-white-100"
                      x-text="data?.kpi?.availability_24h !== null && data?.kpi?.availability_24h !== undefined ? data.kpi.availability_24h + '%' : '暂无记录'">—</span>
            </div>
            <div class="tw:mt-2 tw:flex tw:gap-3 tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400">
                <span>在线端口 <strong x-text="data?.kpi?.ports?.up ?? 0">0</strong></span>
                <span class="tw:text-amber-600 tw:dark:text-amber-400">错包端口 <strong x-text="data?.kpi?.ports?.errored ?? 0">0</strong></span>
            </div>
        </a>

        {{-- 全网实时总流量 --}}
        <a href="{{ route('ports') }}" class="tw:block tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:no-underline tw:shadow-xs tw:transition hover:tw:border-blue-400 tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:flex tw:items-center tw:justify-between">
                <span class="tw:text-xs tw:font-medium tw:text-slate-500 tw:dark:text-dark-white-400">实时总吞吐量</span>
                <span class="tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400"><span x-text="data?.kpi?.traffic?.active_ports ?? 0">0</span> 活跃端口</span>
            </div>
            <div class="tw:mt-2 tw:text-2xl tw:font-bold tw:text-slate-900 tw:dark:text-dark-white-100"
                 x-text="formatBps(data?.kpi?.traffic?.total_bps)">—</div>
            <div class="tw:mt-2 tw:flex tw:gap-3 tw:text-xs">
                <span class="tw:text-blue-600 tw:dark:text-blue-400">入向 <strong x-text="formatBps(data?.kpi?.traffic?.total_in_bps)">—</strong></span>
                <span class="tw:text-emerald-600 tw:dark:text-emerald-400">出向 <strong x-text="formatBps(data?.kpi?.traffic?.total_out_bps)">—</strong></span>
            </div>
        </a>
    </div>

    {{-- Row 2: 全网流量趋势 + 设备状态分布 --}}
    <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:lg:grid-cols-3">
        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400 tw:lg:col-span-2">
            <div class="tw:mb-3 tw:flex tw:items-center tw:justify-between">
                <div>
                    <h2 class="tw:m-0 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">全网流量趋势（实时采样序列）</h2>
                    <p class="tw:m-0 tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400">基于轮询周期端口速率快照累加，随刷新周期自动累积</p>
                </div>
                <div class="tw:flex tw:items-center tw:gap-3 tw:text-xs">
                    <span class="tw:flex tw:items-center tw:gap-1 tw:text-blue-600 tw:dark:text-blue-400"><span class="tw:inline-block tw:h-2 tw:w-2 tw:rounded-full tw:bg-blue-500"></span>入向</span>
                    <span class="tw:flex tw:items-center tw:gap-1 tw:text-emerald-600 tw:dark:text-emerald-400"><span class="tw:inline-block tw:h-2 tw:w-2 tw:rounded-full tw:bg-emerald-500"></span>出向</span>
                </div>
            </div>
            <div x-ref="trafficChart" class="tw:min-h-[220px] tw:w-full"></div>
        </div>

        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <h2 class="tw:m-0 tw:mb-3 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">设备状态分布</h2>
            <div class="tw:flex tw:h-3 tw:w-full tw:overflow-hidden tw:rounded-full tw:bg-slate-100 tw:dark:bg-dark-gray-500">
                <div class="tw:bg-emerald-500" :style="{ width: statusWidth('up') }"></div>
                <div class="tw:bg-red-500" :style="{ width: statusWidth('down') }"></div>
                <div class="tw:bg-amber-400" :style="{ width: statusWidth('ignored') }"></div>
                <div class="tw:bg-slate-400" :style="{ width: statusWidth('disabled') }"></div>
            </div>
            <div class="tw:mt-4 tw:space-y-2.5 tw:text-xs">
                <a href="{{ route('devices', ['filter' => ['status' => ['eq' => 1]]]) }}" class="tw:flex tw:items-center tw:justify-between tw:rounded-lg tw:px-2 tw:py-1.5 tw:text-slate-700 tw:no-underline hover:tw:bg-slate-50 tw:dark:text-dark-white-200 dark:hover:tw:bg-dark-gray-300">
                    <span class="tw:flex tw:items-center tw:gap-2"><span class="tw:h-2.5 tw:w-2.5 tw:rounded-full tw:bg-emerald-500"></span>在线设备</span>
                    <strong x-text="data?.device_status?.up ?? 0">0</strong>
                </a>
                <a href="{{ route('devices', ['filter' => ['status' => ['eq' => 0]]]) }}" class="tw:flex tw:items-center tw:justify-between tw:rounded-lg tw:px-2 tw:py-1.5 tw:text-slate-700 tw:no-underline hover:tw:bg-slate-50 tw:dark:text-dark-white-200 dark:hover:tw:bg-dark-gray-300">
                    <span class="tw:flex tw:items-center tw:gap-2"><span class="tw:h-2.5 tw:w-2.5 tw:rounded-full tw:bg-red-500"></span>离线设备</span>
                    <strong class="tw:text-red-600 tw:dark:text-red-400" x-text="data?.device_status?.down ?? 0">0</strong>
                </a>
                <div class="tw:flex tw:items-center tw:justify-between tw:px-2 tw:py-1.5 tw:text-slate-600 tw:dark:text-dark-white-400">
                    <span class="tw:flex tw:items-center tw:gap-2"><span class="tw:h-2.5 tw:w-2.5 tw:rounded-full tw:bg-amber-400"></span>已忽略设备</span>
                    <strong x-text="data?.device_status?.ignored ?? 0">0</strong>
                </div>
                <div class="tw:flex tw:items-center tw:justify-between tw:px-2 tw:py-1.5 tw:text-slate-600 tw:dark:text-dark-white-400">
                    <span class="tw:flex tw:items-center tw:gap-2"><span class="tw:h-2.5 tw:w-2.5 tw:rounded-full tw:bg-slate-400"></span>已停用设备</span>
                    <strong x-text="data?.device_status?.disabled ?? 0">0</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3: 活动告警列表 + Top 流量端口 --}}
    <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:lg:grid-cols-2">
        {{-- 活动告警 --}}
        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:mb-3 tw:flex tw:items-center tw:justify-between">
                <h2 class="tw:m-0 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">实时活动告警</h2>
                <a href="{{ url('alerts') }}" class="tw:text-xs tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400">查看全部 →</a>
            </div>
            <div class="tw:overflow-x-auto">
                <table class="tw:w-full tw:text-left tw:text-xs">
                    <thead>
                        <tr class="tw:border-b tw:border-slate-200 tw:text-slate-500 tw:dark:border-dark-gray-200 tw:dark:text-dark-white-400">
                            <th class="tw:py-2 tw:pr-2">级别</th>
                            <th class="tw:py-2 tw:pr-2">设备</th>
                            <th class="tw:py-2 tw:pr-2">告警规则</th>
                            <th class="tw:py-2 tw:text-right">状态</th>
                        </tr>
                    </thead>
                    <tbody class="tw:divide-y tw:divide-slate-100 tw:dark:divide-dark-gray-300">
                        <template x-for="alert in (data?.alert_summary || [])" :key="alert.id">
                            <tr>
                                <td class="tw:py-2 tw:pr-2">
                                    <span class="tw:inline-block tw:rounded tw:px-1.5 tw:py-0.5 tw:text-[11px] tw:font-semibold"
                                          :class="alert.severity === 'critical' ? 'tw:bg-red-100 tw:text-red-700 tw:dark:bg-red-950 tw:dark:text-red-300' : 'tw:bg-amber-100 tw:text-amber-700 tw:dark:bg-amber-950 tw:dark:text-amber-300'"
                                          x-text="alert.severity === 'critical' ? '严重' : '警告'"></span>
                                </td>
                                <td class="tw:py-2 tw:pr-2 tw:font-medium">
                                    <a :href="alert.device_url" class="tw:text-slate-900 hover:tw:text-blue-600 tw:dark:text-dark-white-100" x-text="alert.device_name"></a>
                                </td>
                                <td class="tw:py-2 tw:pr-2 tw:text-slate-600 tw:dark:text-dark-white-300" x-text="alert.rule_name"></td>
                                <td class="tw:py-2 tw:text-right">
                                    <span class="tw:text-[11px]" :class="alert.acknowledged ? 'tw:text-slate-400' : 'tw:font-semibold tw:text-red-600 tw:dark:text-red-400'"
                                          x-text="alert.acknowledged ? '已确认' : '告警中'"></span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="data && (!data.alert_summary || data.alert_summary.length === 0)">
                            <td colspan="4" class="tw:py-6 tw:text-center tw:text-slate-400">当前无活动告警</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Top 流量端口 --}}
        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:mb-3 tw:flex tw:items-center tw:justify-between">
                <h2 class="tw:m-0 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">Top 流量端口排行</h2>
                <a href="{{ route('ports') }}" class="tw:text-xs tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400">全部端口 →</a>
            </div>
            <div class="tw:overflow-x-auto">
                <table class="tw:w-full tw:text-left tw:text-xs">
                    <thead>
                        <tr class="tw:border-b tw:border-slate-200 tw:text-slate-500 tw:dark:border-dark-gray-200 tw:dark:text-dark-white-400">
                            <th class="tw:py-2 tw:pr-2">设备 / 端口</th>
                            <th class="tw:py-2 tw:pr-2 tw:text-right">入向</th>
                            <th class="tw:py-2 tw:pr-2 tw:text-right">出向</th>
                            <th class="tw:py-2 tw:text-right">利用率</th>
                        </tr>
                    </thead>
                    <tbody class="tw:divide-y tw:divide-slate-100 tw:dark:divide-dark-gray-300">
                        <template x-for="port in (data?.top_traffic || [])" :key="port.port_id">
                            <tr>
                                <td class="tw:py-2 tw:pr-2">
                                    <a :href="port.port_url" class="tw:font-medium tw:text-slate-900 hover:tw:text-blue-600 tw:dark:text-dark-white-100" x-text="port.device_name + ' · ' + port.if_name"></a>
                                    <div class="tw:truncate tw:text-[11px] tw:text-slate-400" x-show="port.if_alias" x-text="port.if_alias"></div>
                                </td>
                                <td class="tw:py-2 tw:pr-2 tw:text-right tw:text-blue-600 tw:dark:text-blue-400" x-text="formatBps(port.in_bps)"></td>
                                <td class="tw:py-2 tw:pr-2 tw:text-right tw:text-emerald-600 tw:dark:text-emerald-400" x-text="formatBps(port.out_bps)"></td>
                                <td class="tw:py-2 tw:text-right">
                                    <span x-text="port.utilization_pct !== null ? port.utilization_pct + '%' : '—'"></span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="data && (!data.top_traffic || data.top_traffic.length === 0)">
                            <td colspan="4" class="tw:py-6 tw:text-center tw:text-slate-400">暂无近期轮询流量数据</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Row 4: 拓扑预览 + 设备响应延迟 + 最新事件时间线 --}}
    <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:lg:grid-cols-3">
        {{-- 拓扑预览 --}}
        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:mb-3 tw:flex tw:items-center tw:justify-between">
                <h2 class="tw:m-0 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">核心拓扑预览</h2>
                <a href="{{ route('maps.network') }}" class="tw:text-xs tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400">打开全网拓扑 →</a>
            </div>
            <div class="tw:mb-3 tw:flex tw:flex-wrap tw:gap-1.5" x-show="(data?.topology_preview?.maps || []).length > 0">
                <template x-for="m in (data?.topology_preview?.maps || [])" :key="m.id">
                    <a :href="m.url" class="tw:rounded-md tw:bg-slate-100 tw:px-2 tw:py-1 tw:text-xs tw:text-slate-700 hover:tw:bg-blue-50 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-200" x-text="m.name"></a>
                </template>
            </div>
            <div class="tw:space-y-1.5 tw:text-xs">
                <template x-for="(link, idx) in (data?.topology_preview?.links || [])" :key="idx">
                    <div class="tw:flex tw:items-center tw:justify-between tw:rounded-md tw:bg-slate-50 tw:px-2.5 tw:py-1.5 tw:dark:bg-dark-gray-500">
                        <span class="tw:truncate tw:font-medium" :class="link.local_up ? 'tw:text-slate-800 tw:dark:text-dark-white-100' : 'tw:text-red-500'" x-text="link.local_name"></span>
                        <span class="tw:mx-2 tw:text-[10px] tw:uppercase tw:text-slate-400" x-text="link.protocol || 'LINK'"></span>
                        <span class="tw:truncate tw:font-medium" :class="link.remote_up ? 'tw:text-slate-800 tw:dark:text-dark-white-100' : 'tw:text-red-500'" x-text="link.remote_name"></span>
                    </div>
                </template>
                <div x-show="data && (!data.topology_preview?.links || data.topology_preview.links.length === 0)" class="tw:py-6 tw:text-center tw:text-slate-400">
                    暂无自动发现链路数据
                </div>
            </div>
        </div>

        {{-- 设备响应延迟 Top --}}
        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:mb-3 tw:flex tw:items-center tw:justify-between">
                <h2 class="tw:m-0 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">设备响应延迟排行</h2>
                <a href="{{ route('devices') }}" class="tw:text-xs tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400">设备列表 →</a>
            </div>
            <div class="tw:space-y-2 tw:text-xs">
                <template x-for="dev in (data?.top_devices || [])" :key="dev.device_id">
                    <div class="tw:flex tw:items-center tw:justify-between tw:border-b tw:border-slate-100 tw:pb-1.5 tw:dark:border-dark-gray-300">
                        <div class="tw:min-w-0 tw:pr-2">
                            <a :href="dev.url" class="tw:block tw:truncate tw:font-medium tw:text-slate-900 hover:tw:text-blue-600 tw:dark:text-dark-white-100" x-text="dev.name"></a>
                            <span class="tw:text-[11px] tw:text-slate-400" x-text="dev.os || dev.hardware || '—'"></span>
                        </div>
                        <span class="tw:shrink-0 tw:font-mono tw:font-semibold"
                              :class="(dev.ping_ms || 0) > 100 ? 'tw:text-amber-600 tw:dark:text-amber-400' : 'tw:text-slate-700 tw:dark:text-dark-white-200'"
                              x-text="dev.ping_ms !== null ? dev.ping_ms + ' ms' : '—'"></span>
                    </div>
                </template>
                <div x-show="data && (!data.top_devices || data.top_devices.length === 0)" class="tw:py-6 tw:text-center tw:text-slate-400">
                    暂无在线设备指标
                </div>
            </div>
        </div>

        {{-- 最新事件时间线 --}}
        <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:mb-3 tw:flex tw:items-center tw:justify-between">
                <h2 class="tw:m-0 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">最新事件时间线</h2>
                <a href="{{ route('eventlog') }}" class="tw:text-xs tw:text-blue-600 hover:tw:underline tw:dark:text-blue-400">全部事件 →</a>
            </div>
            <div class="tw:space-y-2.5 tw:text-xs">
                <template x-for="ev in (data?.event_timeline || [])" :key="ev.event_id">
                    <div class="tw:border-l-2 tw:border-blue-400 tw:pl-2.5">
                        <div class="tw:flex tw:items-center tw:justify-between tw:gap-2">
                            <a x-show="ev.device_url" :href="ev.device_url" class="tw:truncate tw:font-medium tw:text-slate-900 hover:tw:text-blue-600 tw:dark:text-dark-white-100" x-text="ev.device_name"></a>
                            <span class="tw:shrink-0 tw:text-[11px] tw:text-slate-400" x-text="formatTime(ev.datetime)"></span>
                        </div>
                        <p class="tw:m-0 tw:mt-0.5 tw:line-clamp-2 tw:text-slate-600 tw:dark:text-dark-white-300" x-text="ev.message"></p>
                    </div>
                </template>
                <div x-show="data && (!data.event_timeline || data.event_timeline.length === 0)" class="tw:py-6 tw:text-center tw:text-slate-400">
                    暂无事件记录
                </div>
            </div>
        </div>
    </div>
</div>
