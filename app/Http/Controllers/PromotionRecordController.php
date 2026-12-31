<?php

namespace App\Http\Controllers;

use App\Enums\PromotionStatus;
use App\Http\Requests\PromotionRecordRequest;
use App\Models\Employee;
use App\Models\PromotionRecord;
use App\Services\PromotionProcessService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromotionRecordController extends Controller
{
    public function __construct(private PromotionProcessService $process) {}

    public function show(Employee $employee, PromotionRecord $record)
    {
        $this->owned($employee, $record);

        return view('employees.promotion-record', [
            'employee' => $employee,
            'record' => $record->load('requirements', 'statusHistories'),
            'statuses' => array_filter(PromotionStatus::cases(), fn ($s) => $s !== PromotionStatus::Selesai),
        ]);
    }

    public function update(PromotionRecordRequest $request, Employee $employee, PromotionRecord $record)
    {
        $this->owned($employee, $record);
        $this->process->update($record, $request->validated());

        return back()->with('status', 'Data pengurusan disimpan. Pangkat pegawai belum berubah.');
    }

    public function status(Request $request, Employee $employee, PromotionRecord $record)
    {
        $this->owned($employee, $record);
        $data = $request->validate([
            'status' => ['required', Rule::enum(PromotionStatus::class)],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $this->process->changeStatus($record, PromotionStatus::from($data['status']), $data['note'] ?? null);

        return back()->with('status', 'Status diperbarui.');
    }

    public function checklist(Request $request, Employee $employee, PromotionRecord $record)
    {
        $this->owned($employee, $record);
        $data = $request->validate(['done' => ['array'], 'done.*' => ['integer']]);
        $this->process->saveChecklist($record, $data['done'] ?? []);

        return back()->with('status', 'Checklist disimpan.');
    }

    public function sync(Employee $employee, PromotionRecord $record)
    {
        $this->owned($employee, $record);
        $this->process->assertOpen($record);
        $record->copyActiveRequirements();

        return back()->with('status', 'Persyaratan aktif sudah ditambahkan.');
    }

    private function owned(Employee $employee, PromotionRecord $record): void
    {
        abort_unless((int) $record->employee_id === $employee->id, 404);
    }
}
