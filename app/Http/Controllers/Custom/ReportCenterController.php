<?php

declare(strict_types=1);

namespace App\Http\Controllers\Custom;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\Reports\ReportCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCenterController extends Controller
{
    public function index(Request $request, ReportCenterService $service): View
    {
        $this->authorize('viewAny', Device::class);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        return view('custom.reports.index', [
            'filterOptions' => $service->getFilterOptions($user),
        ]);
    }

    public function data(Request $request, ReportCenterService $service): JsonResponse
    {
        $this->authorize('viewAny', Device::class);

        $validated = $request->validate([
            'type' => ['required', 'in:devices,ports,alerts'],
            'device_group_id' => ['nullable', 'integer', 'min:1'],
            'port_group_id' => ['nullable', 'integer', 'min:1'],
            'os' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'in:all,up,down'],
            'errored_only' => ['nullable', 'boolean'],
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        return response()->json(
            $service->getReportData($user, $validated['type'], $validated)
        );
    }

    public function export(Request $request, ReportCenterService $service): StreamedResponse
    {
        $this->authorize('viewAny', Device::class);

        $validated = $request->validate([
            'type' => ['required', 'in:devices,ports,alerts'],
            'device_group_id' => ['nullable', 'integer', 'min:1'],
            'port_group_id' => ['nullable', 'integer', 'min:1'],
            'os' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'in:all,up,down'],
            'errored_only' => ['nullable', 'boolean'],
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $type = $validated['type'];
        $csv = $service->getCsvRows($user, $type, $validated);
        $filename = sprintf('librenms-report-%s-%s.csv', $type, date('Ymd-His'));

        return response()->streamDownload(function () use ($csv): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }
            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $csv['headers']);
            foreach ($csv['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
