<?php

namespace App\Http\Controllers;

use App\Enums\KgbStatus;
use App\Http\Requests\KgbIndexRequest;
use App\Models\Department;
use App\Services\KgbMonitoringService;
use Illuminate\Contracts\View\View;

class KgbIndexController extends Controller
{
    public function __invoke(KgbIndexRequest $request, KgbMonitoringService $monitoring): View
    {
        $filters = $request->validated();
        $tab = $filters['tab'] ?? 'jadwal';

        return view('kgb.index', [
            'tab' => $tab,
            'filters' => $filters,
            'summary' => $monitoring->summary(),
            'items' => $tab === 'perlu_data' ? $monitoring->queue($filters) : $monitoring->schedules($filters),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'statuses' => KgbStatus::cases(),
        ]);
    }
}
