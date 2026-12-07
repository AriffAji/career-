<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class EmployeeManagementService
{
    /**
     * Simpan pegawai manual beserta riwayat pangkat awal dalam satu transaksi.
     */
    public function create(array $data): Employee
    {
        $data['employment_status'] ??= Employee::STATUS_ACTIVE;
        $data['source'] = 'manual';

        return DB::transaction(function () use ($data) {
            $employee = Employee::create($data);

            if (filled($employee->grade) && $employee->rank_tmt) {
                $employee->rankHistories()->create([
                    'rank_name' => $employee->rank_name,
                    'grade' => $employee->grade,
                    'effective_tmt' => $employee->rank_tmt,
                    'origin' => 'awal',
                ]);
            }

            return $employee;
        });
    }
}
