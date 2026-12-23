@extends('layouts.librenmsv1')

@section('title', '批量设备导入')

@section('content')
<div class="container-fluid">
    <div
        x-data="{
            previewUrl: @js(route('devices.import.preview')),
            storeUrl: @js(route('devices.import.store')),
            taskBaseUrl: @js(url('/devices/import/tasks')),
            csrf: @js(csrf_token()),
            secretId: '',
            filename: '',
            previewRows: [],
            validCount: 0,
            invalidCount: 0,
            uploading: false,
            submitting: false,
            error: null,
            activeTask: null,
            pollTimer: null,

            async uploadCsv(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.uploading = true;
                this.error = null;
                const form = new FormData();
                form.append('file', file);
                try {
                    const res = await fetch(this.previewUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                        body: form
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'CSV 解析失败');
                    this.filename = data.filename;
                    this.previewRows = data.rows || [];
                    this.validCount = data.valid_count || 0;
                    this.invalidCount = data.invalid_count || 0;
                } catch (e) {
                    this.error = e.message;
                } finally {
                    this.uploading = false;
                }
            },

            async submitImport() {
                const validRows = this.previewRows.filter(r => r.valid);
                if (validRows.length === 0) return;
                this.submitting = true;
                this.error = null;
                try {
                    const res = await fetch(this.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrf,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            filename: this.filename,
                            secret_id: this.secretId ? Number(this.secretId) : null,
                            rows: validRows
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || '提交导入任务失败');
                    this.previewRows = [];
                    this.loadTask(data.task_id);
                } catch (e) {
                    this.error = e.message;
                } finally {
                    this.submitting = false;
                }
            },

            async loadTask(taskId) {
                if (this.pollTimer) clearTimeout(this.pollTimer);
                try {
                    const res = await fetch(`${this.taskBaseUrl}/${taskId}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) return;
                    this.activeTask = await res.json();
                    if (this.activeTask.status !== 'completed' && this.activeTask.status !== 'failed') {
                        this.pollTimer = setTimeout(() => this.loadTask(taskId), 2000);
                    }
                } catch (_) {}
            }
        }"
        class="tw:space-y-4 tw:pb-8"
    >
        {{-- 页头 --}}
        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3 tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:px-4 tw:py-3 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div>
                <h1 class="tw:m-0 tw:text-lg tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">批量设备导入</h1>
                <p class="tw:m-0 tw:text-xs tw:text-slate-500 tw:dark:text-dark-white-400">上传 CSV 批量校验并异步入库设备（单次最多 500 行；日志与数据库均不保存明文 SNMP 凭据）</p>
            </div>
            <a href="{{ route('devices.import.template') }}"
               class="tw:inline-flex tw:h-8 tw:items-center tw:gap-1.5 tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-3 tw:text-xs tw:font-medium tw:text-slate-700 tw:no-underline hover:tw:bg-slate-50 tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                <i class="fa fa-download"></i>
                <span>下载 CSV 模板</span>
            </a>
        </div>

        {{-- 上传与凭据选择 --}}
        <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:lg:grid-cols-3">
            <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400 tw:lg:col-span-2">
                <h2 class="tw:m-0 tw:mb-3 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">1. 上传 CSV 并配置默认凭据</h2>
                <div class="tw:grid tw:grid-cols-1 tw:gap-3 tw:sm:grid-cols-2">
                    <div>
                        <label class="tw:mb-1 tw:block tw:text-xs tw:font-medium tw:text-slate-600 tw:dark:text-dark-white-300">选择 CSV 文件</label>
                        <input type="file" accept=".csv,.txt" @change="uploadCsv($event)"
                               class="tw:block tw:w-full tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:p-1.5 tw:text-xs tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100" />
                    </div>
                    <div>
                        <label class="tw:mb-1 tw:block tw:text-xs tw:font-medium tw:text-slate-600 tw:dark:text-dark-white-300">关联 SNMP 凭据（可选）</label>
                        <select x-model="secretId"
                                class="tw:h-9 tw:w-full tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-2.5 tw:text-xs tw:dark:border-dark-gray-100 tw:dark:bg-dark-gray-500 tw:dark:text-dark-white-100">
                            <option value="">使用系统默认凭据链</option>
                            @foreach($secrets as $secret)
                                <option value="{{ $secret->id }}">{{ $secret->description ?: ('Secret #' . $secret->id) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="error" x-cloak class="tw:mt-3 tw:rounded-lg tw:bg-red-50 tw:p-2.5 tw:text-xs tw:text-red-700 tw:dark:bg-red-950/50 tw:dark:text-red-300" x-text="error"></div>

                {{-- 预览表格 --}}
                <div x-show="previewRows.length > 0" x-cloak class="tw:mt-4 tw:space-y-3">
                    <div class="tw:flex tw:items-center tw:justify-between tw:text-xs">
                        <div>
                            已解析 <strong x-text="previewRows.length">0</strong> 行：
                            <span class="tw:text-emerald-600">有效 <strong x-text="validCount">0</strong></span>，
                            <span class="tw:text-red-600">无效 <strong x-text="invalidCount">0</strong></span>
                        </div>
                        <button type="button" @click="submitImport()" :disabled="submitting || validCount === 0"
                                class="tw:inline-flex tw:h-8 tw:items-center tw:gap-1.5 tw:rounded-lg tw:bg-blue-600 tw:px-3 tw:text-xs tw:font-medium tw:text-white hover:tw:bg-blue-700 tw:disabled:opacity-50">
                            <i class="fa fa-upload"></i>
                            <span x-text="submitting ? '提交中...' : '提交有效设备入队'"></span>
                        </button>
                    </div>
                    <div class="tw:max-h-72 tw:overflow-auto tw:rounded-lg tw:border tw:border-slate-200 tw:dark:border-dark-gray-200">
                        <table class="tw:w-full tw:text-left tw:text-xs">
                            <thead class="tw:bg-slate-50 tw:dark:bg-dark-gray-500">
                                <tr>
                                    <th class="tw:px-2.5 tw:py-1.5">行号</th>
                                    <th class="tw:px-2.5 tw:py-1.5">主机名 / IP</th>
                                    <th class="tw:px-2.5 tw:py-1.5">显示名称</th>
                                    <th class="tw:px-2.5 tw:py-1.5">模式</th>
                                    <th class="tw:px-2.5 tw:py-1.5">校验结果</th>
                                </tr>
                            </thead>
                            <tbody class="tw:divide-y tw:divide-slate-100 tw:dark:divide-dark-gray-300">
                                <template x-for="r in previewRows" :key="r.row_number">
                                    <tr>
                                        <td class="tw:px-2.5 tw:py-1.5" x-text="r.row_number"></td>
                                        <td class="tw:px-2.5 tw:py-1.5 tw:font-mono" x-text="r.hostname"></td>
                                        <td class="tw:px-2.5 tw:py-1.5" x-text="r.display || '—'"></td>
                                        <td class="tw:px-2.5 tw:py-1.5" x-text="r.snmp_version"></td>
                                        <td class="tw:px-2.5 tw:py-1.5">
                                            <span x-show="r.valid" class="tw:text-emerald-600">通过</span>
                                            <span x-show="!r.valid" class="tw:text-red-600" x-text="r.error"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- 最近导入任务 --}}
            <div class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
                <h2 class="tw:m-0 tw:mb-3 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">最近导入任务</h2>
                <div class="tw:space-y-2 tw:text-xs">
                    @forelse($tasks as $task)
                        <button type="button" @click="loadTask({{ $task->id }})"
                                class="tw:flex tw:w-full tw:items-center tw:justify-between tw:rounded-lg tw:border tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-left hover:tw:border-blue-400 tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-500">
                            <div class="tw:min-w-0 tw:pr-2">
                                <div class="tw:truncate tw:font-medium tw:text-slate-800 tw:dark:text-dark-white-100">{{ $task->filename }}</div>
                                <div class="tw:text-[11px] tw:text-slate-400">总 {{ $task->total_rows }} · 成功 {{ $task->success_count }} · 失败 {{ $task->failed_count }}</div>
                            </div>
                            <span class="tw:shrink-0 tw:rounded tw:px-1.5 tw:py-0.5 tw:text-[11px] tw:bg-slate-200 tw:text-slate-700 tw:dark:bg-dark-gray-300 tw:dark:text-dark-white-200">{{ $task->status }}</span>
                        </button>
                    @empty
                        <div class="tw:py-6 tw:text-center tw:text-slate-400">暂无导入记录</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 任务实时进度与明细 --}}
        <div x-show="activeTask" x-cloak class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-xs tw:dark:border-dark-gray-200 tw:dark:bg-dark-gray-400">
            <div class="tw:mb-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                <h2 class="tw:m-0 tw:text-sm tw:font-semibold tw:text-slate-900 tw:dark:text-dark-white-100">
                    任务详情：<span x-text="activeTask?.filename"></span>
                </h2>
                <div class="tw:flex tw:gap-3 tw:text-xs">
                    <span>进度：<strong x-text="(activeTask?.processed_rows ?? 0) + ' / ' + (activeTask?.total_rows ?? 0)"></strong></span>
                    <span class="tw:text-emerald-600">成功：<strong x-text="activeTask?.success_count ?? 0">0</strong></span>
                    <span class="tw:text-amber-600">跳过：<strong x-text="activeTask?.skipped_count ?? 0">0</strong></span>
                    <span class="tw:text-red-600">失败：<strong x-text="activeTask?.failed_count ?? 0">0</strong></span>
                </div>
            </div>
            <div class="tw:max-h-80 tw:overflow-auto">
                <table class="tw:w-full tw:text-left tw:text-xs">
                    <thead>
                        <tr class="tw:border-b tw:border-slate-200 tw:text-slate-500 tw:dark:border-dark-gray-200">
                            <th class="tw:py-2 tw:pr-2">行号</th>
                            <th class="tw:py-2 tw:pr-2">主机名 / IP</th>
                            <th class="tw:py-2 tw:pr-2">状态</th>
                            <th class="tw:py-2">处理说明</th>
                        </tr>
                    </thead>
                    <tbody class="tw:divide-y tw:divide-slate-100 tw:dark:divide-dark-gray-300">
                        <template x-for="row in (activeTask?.rows || [])" :key="row.id">
                            <tr>
                                <td class="tw:py-1.5 tw:pr-2" x-text="row.row_number"></td>
                                <td class="tw:py-1.5 tw:pr-2 tw:font-mono" x-text="row.hostname"></td>
                                <td class="tw:py-1.5 tw:pr-2" x-text="row.status"></td>
                                <td class="tw:py-1.5 tw:text-slate-600 tw:dark:text-dark-white-300" x-text="row.message || '等待队列执行'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
