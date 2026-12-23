<?php

declare(strict_types=1);

namespace App\Http\Controllers\Custom;

use App\Http\Controllers\Controller;
use App\Models\Dashboard;
use App\Services\Dashboard\CockpitSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CockpitController extends Controller
{
    public function summary(Request $request, CockpitSummaryService $service): JsonResponse
    {
        $this->authorize('viewAny', Dashboard::class);

        $validated = $request->validate([
            'port_group_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $portGroupId = isset($validated['port_group_id']) ? (int) $validated['port_group_id'] : null;

        return response()->json($service->getSummary($user, $portGroupId));
    }
}
