<?php

namespace App\Http\Controllers;

use App\Enums\PromotionStatus;
use App\Http\Requests\PromotionIndexRequest;
use App\Models\Department;
use App\Services\PromotionMonitoringService;
use Illuminate\Contracts\View\View;

class PromotionIndexController extends Controller
{
    public function __invoke(PromotionIndexRequest $request, PromotionMonitoringService $monitoring): View
    {
        $filters = $request->validated();

        return view('promotions.index', [
            'filters' => $filters,
            'items' => $monitoring->overview($filters),
            'summary' => $monitoring->summary(),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'statuses' => PromotionStatus::cases(),
        ]);
    }
}
