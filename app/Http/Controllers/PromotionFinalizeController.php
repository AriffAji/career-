<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromotionFinalizeRequest;
use App\Models\Employee;
use App\Models\PromotionRecord;
use App\Services\PromotionFinalizeService;

class PromotionFinalizeController extends Controller
{
    public function __invoke(PromotionFinalizeRequest $request, Employee $employee, PromotionRecord $record, PromotionFinalizeService $service)
    {
        abort_unless((int) $record->employee_id === $employee->id, 404);

        $kgb = $service->finalize($record, $request->file('file'));
        $note = $kgb ? ' Periksa ulang gaji dan draft KGB: '.implode(', ', $kgb).'.' : '';

        return back()->with('status', 'Kenaikan pangkat selesai dicatat.'.$note);
    }
}
