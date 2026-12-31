<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
\Illuminate\Support\Facades\Artisan::command('pangkat:terapkan', function (\App\Services\PromotionFinalizeService $service) {
    \App\Models\Employee::whereHas('rankHistories', fn ($q) => $q->whereNotNull('promotion_record_id'))
        ->get()->each(fn ($e) => $service->applyCurrentRank($e));
});

\Illuminate\Support\Facades\Schedule::command('pangkat:terapkan')->dailyAt('06:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
