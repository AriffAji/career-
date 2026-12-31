<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
\Illuminate\Support\Facades\Artisan::command('pangkat:terapkan', function (\App\Services\PromotionFinalizeService $service) {
    \App\Models\Employee::whereHas('rankHistories', fn ($q) => $q->whereNotNull('promotion_record_id'))
        ->get()->each(fn ($e) => $service->applyCurrentRank($e));
});

\Illuminate\Support\Facades\Schedule::command('pangkat:terapkan')->dailyAt('06:00');

\Illuminate\Support\Facades\Artisan::command('jabatan:terapkan', function (\App\Services\FunctionalPositionService $service) {
    \App\Models\FunctionalPositionRecord::where('status', 'selesai')->whereNull('applied_at')
        ->orderBy('effective_tmt')->get()->each(fn ($r) => $service->apply($r));
});

\Illuminate\Support\Facades\Schedule::command('jabatan:terapkan')->dailyAt('06:00');

\Illuminate\Support\Facades\Artisan::command('pensiun:terapkan', function (\App\Services\RetirementProcessService $service) {
    \App\Models\RetirementRecord::where('status', 'selesai')->whereNull('applied_at')
        ->get()->each(fn ($r) => $service->apply($r));
});

\Illuminate\Support\Facades\Schedule::command('pensiun:terapkan')->dailyAt('06:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
