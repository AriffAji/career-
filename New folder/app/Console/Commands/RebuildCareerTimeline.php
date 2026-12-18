<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Services\CareerTimelineService;
use Illuminate\Console\Command;

class RebuildCareerTimeline extends Command
{
    protected $signature = 'timeline:rebuild {--employee= : ID pegawai (kosongkan untuk semua pegawai)}';

    protected $description = 'Membentuk ulang peristiwa Career Timeline dari data pegawai dan riwayat (aman dijalankan berulang)';

    public function handle(CareerTimelineService $timeline): int
    {
        if ($id = $this->option('employee')) {
            $employee = Employee::findOrFail($id);
            $timeline->rebuildEmployee($employee);
            $this->info("Timeline pegawai #{$employee->id} dibentuk ulang.");

            return self::SUCCESS;
        }

        $count = $timeline->rebuildAll();
        $this->info("Timeline {$count} pegawai dibentuk ulang.");

        return self::SUCCESS;
    }
}
