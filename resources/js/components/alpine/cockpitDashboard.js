import uPlot from 'uplot';
import 'uplot/dist/uPlot.min.css';

export default function cockpitDashboard(config) {
    return {
        summaryUrl: config.summaryUrl,
        portGroupId: '',
        intervalSeconds: 30,
        paused: false,
        loading: false,
        error: null,
        data: null,
        generatedAt: null,
        isHidden: document.hidden,
        trafficHistory: [],
        maxHistoryPoints: 60,
        abortController: null,
        timerId: null,
        backoffMs: 0,
        chart: null,
        resizeObserver: null,

        init() {
            this.handleVisibilityChange = () => {
                this.isHidden = document.hidden;
                if (!this.isHidden && !this.paused) {
                    this.fetchSummary();
                } else {
                    this.scheduleNext();
                }
            };
            document.addEventListener('visibilitychange', this.handleVisibilityChange);

            this.fetchSummary();
        },

        destroy() {
            document.removeEventListener('visibilitychange', this.handleVisibilityChange);
            if (this.timerId) {
                clearTimeout(this.timerId);
            }
            if (this.abortController) {
                this.abortController.abort();
            }
            if (this.resizeObserver) {
                this.resizeObserver.disconnect();
            }
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }
        },

        async fetchSummary() {
            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();
            this.loading = true;
            this.error = null;

            const params = new URLSearchParams();
            if (this.portGroupId) {
                params.set('port_group_id', this.portGroupId);
            }

            const url = params.toString()
                ? `${this.summaryUrl}?${params.toString()}`
                : this.summaryUrl;

            try {
                const response = await fetch(url, {
                    signal: this.abortController.signal,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();
                this.data = payload;
                this.generatedAt = payload.generated_at;
                this.backoffMs = 0;

                this.appendTrafficPoint(payload.kpi?.traffic);
                this.$nextTick(() => this.renderTrafficChart());
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                this.error = err.message || '请求失败';
                this.backoffMs = Math.min(this.backoffMs ? this.backoffMs * 2 : 5000, 60000);
            } finally {
                this.loading = false;
                this.scheduleNext();
            }
        },

        scheduleNext() {
            if (this.timerId) {
                clearTimeout(this.timerId);
                this.timerId = null;
            }
            if (this.paused) {
                return;
            }
            let delay = this.intervalSeconds * 1000;
            if (this.isHidden) {
                delay = Math.max(delay, 60000);
            }
            if (this.backoffMs > 0) {
                delay = Math.max(delay, this.backoffMs);
            }
            this.timerId = setTimeout(() => this.fetchSummary(), delay);
        },

        togglePause() {
            this.paused = !this.paused;
            if (!this.paused) {
                this.fetchSummary();
            } else {
                this.scheduleNext();
            }
        },

        changeInterval(seconds) {
            this.intervalSeconds = Number(seconds);
            if (!this.paused) {
                this.scheduleNext();
            }
        },

        changePortGroup(id) {
            this.portGroupId = id;
            this.trafficHistory = [];
            this.fetchSummary();
        },

        appendTrafficPoint(traffic) {
            if (!traffic) {
                return;
            }
            const ts = Math.floor(Date.now() / 1000);
            this.trafficHistory.push({
                ts,
                inBps: Number(traffic.total_in_bps || 0),
                outBps: Number(traffic.total_out_bps || 0),
            });
            if (this.trafficHistory.length > this.maxHistoryPoints) {
                this.trafficHistory.shift();
            }
        },

        renderTrafficChart() {
            const container = this.$refs.trafficChart;
            if (!container || this.trafficHistory.length === 0) {
                return;
            }

            const xs = this.trafficHistory.map((p) => p.ts);
            const ins = this.trafficHistory.map((p) => p.inBps);
            const outs = this.trafficHistory.map((p) => p.outBps);

            // uPlot needs at least 2 points for a line; duplicate single point cleanly
            if (xs.length === 1) {
                xs.unshift(xs[0] - this.intervalSeconds);
                ins.unshift(ins[0]);
                outs.unshift(outs[0]);
            }

            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#94a3b8' : '#64748b';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(100, 116, 139, 0.12)';
            const width = container.clientWidth || 600;

            if (this.chart) {
                this.chart.setData([xs, ins, outs]);
                return;
            }

            const opts = {
                width,
                height: 220,
                scales: {
                    x: { time: true },
                    y: { auto: true },
                },
                axes: [
                    {
                        stroke: textColor,
                        grid: { stroke: gridColor },
                    },
                    {
                        stroke: textColor,
                        grid: { stroke: gridColor },
                        size: 68,
                        values: (_u, vals) => vals.map((v) => this.formatBpsShort(v)),
                    },
                ],
                series: [
                    {},
                    {
                        label: '入向流量',
                        stroke: '#3b82f6',
                        fill: 'rgba(59, 130, 246, 0.14)',
                        width: 2,
                        value: (_u, v) => this.formatBps(v),
                    },
                    {
                        label: '出向流量',
                        stroke: '#10b981',
                        fill: 'rgba(16, 185, 129, 0.12)',
                        width: 2,
                        value: (_u, v) => this.formatBps(v),
                    },
                ],
            };

            this.chart = new uPlot(opts, [xs, ins, outs], container);

            this.resizeObserver = new ResizeObserver((entries) => {
                for (const entry of entries) {
                    if (this.chart && entry.contentRect.width > 0) {
                        this.chart.setSize({ width: entry.contentRect.width, height: 220 });
                    }
                }
            });
            this.resizeObserver.observe(container);
        },

        formatBps(bps) {
            const val = Number(bps || 0);
            if (val >= 1e9) return `${(val / 1e9).toFixed(2)} Gbps`;
            if (val >= 1e6) return `${(val / 1e6).toFixed(2)} Mbps`;
            if (val >= 1e3) return `${(val / 1e3).toFixed(1)} Kbps`;
            return `${Math.round(val)} bps`;
        },

        formatBpsShort(bps) {
            const val = Number(bps || 0);
            if (val >= 1e9) return `${(val / 1e9).toFixed(1)}G`;
            if (val >= 1e6) return `${(val / 1e6).toFixed(1)}M`;
            if (val >= 1e3) return `${(val / 1e3).toFixed(0)}K`;
            return `${Math.round(val)}`;
        },

        formatTime(iso) {
            if (!iso) return '—';
            const d = new Date(iso);
            if (Number.isNaN(d.getTime())) return iso;
            return d.toLocaleTimeString('zh-CN', { hour12: false });
        },

        deviceOnlinePct() {
            const total = this.data?.kpi?.devices?.total || 0;
            const up = this.data?.kpi?.devices?.up || 0;
            if (!total) return 0;
            return Math.round((up / total) * 1000) / 10;
        },

        statusWidth(key) {
            const total = this.data?.device_status?.total || 0;
            const count = this.data?.device_status?.[key] || 0;
            if (!total || !count) return '0%';
            return `${Math.max(2, (count / total) * 100)}%`;
        },
    };
}
