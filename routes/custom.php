<?php

declare(strict_types=1);

use App\Http\Controllers\Custom\CockpitController;
use App\Http\Controllers\Custom\DeviceImportController;
use App\Http\Controllers\Custom\ReportCenterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function (): void {
    // 首页运行驾驶舱聚合接口
    Route::get('/ajax/cockpit/summary', [CockpitController::class, 'summary'])->name('cockpit.summary');

    // 运维报表中心
    Route::get('/reports', [ReportCenterController::class, 'index'])->name('reports.index');
    Route::get('/reports/data', [ReportCenterController::class, 'data'])->name('reports.data');
    Route::get('/reports/export', [ReportCenterController::class, 'export'])->name('reports.export');

    // 批量设备导入
    Route::get('/devices/import', [DeviceImportController::class, 'index'])->name('devices.import.index');
    Route::get('/devices/import/template', [DeviceImportController::class, 'template'])->name('devices.import.template');
    Route::post('/devices/import/preview', [DeviceImportController::class, 'preview'])->name('devices.import.preview');
    Route::post('/devices/import', [DeviceImportController::class, 'store'])->name('devices.import.store');
    Route::get('/devices/import/tasks/{task}', [DeviceImportController::class, 'show'])->name('devices.import.show');
});
