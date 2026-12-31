<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ChangeFlagController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\TimelineEventController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\TimelinePrintController;
use App\Http\Controllers\EmployeeKgbController;
use App\Http\Controllers\KgbIndexController;
use App\Http\Controllers\KgbDraftController;
use App\Http\Controllers\EmployeePromotionController;
use App\Http\Controllers\PromotionIndexController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/akun/password', [PasswordController::class, 'edit'])->name('account.password');
    Route::put('/akun/password', [PasswordController::class, 'update'])->name('account.password.update');

    // Pegawai (rute statis "tambah" harus sebelum rute {employee})
    Route::get('/pegawai', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/pegawai/tambah', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/pegawai', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/pegawai/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee')->name('employees.show');

    // Career timeline
    Route::get('/pegawai/{employee}/timeline', [TimelineController::class, 'show'])->whereNumber('employee')->name('employees.timeline');
    Route::get('/pegawai/{employee}/timeline/{event}', [TimelineEventController::class, 'show'])
        ->whereNumber(['employee', 'event'])->name('employees.timeline.event');

    // Impor Excel
    Route::get('/impor-pegawai', [ImportController::class, 'index'])->name('imports.index');
    Route::post('/impor-pegawai', [ImportController::class, 'store'])->name('imports.store');
    Route::get('/impor-pegawai/{batch}/mapping', [ImportController::class, 'mapping'])->whereNumber('batch')->name('imports.mapping');
    Route::post('/impor-pegawai/{batch}/mapping', [ImportController::class, 'saveMapping'])->whereNumber('batch')->name('imports.mapping.save');
    Route::get('/impor-pegawai/{batch}/preview', [ImportController::class, 'preview'])->whereNumber('batch')->name('imports.preview');
    Route::post('/impor-pegawai/{batch}/batal', [ImportController::class, 'cancel'])->whereNumber('batch')->name('imports.cancel');

    Route::post('/impor-pegawai/{batch}/validasi', [ImportController::class, 'validateBatch'])->whereNumber('batch')->name('imports.validate');
    Route::get('/impor-pegawai/{batch}/laporan', [ImportController::class, 'report'])->whereNumber('batch')->name('imports.report');
    Route::get('/impor-pegawai/{batch}/laporan-kesalahan', [ImportController::class, 'errorReport'])->whereNumber('batch')->name('imports.errors');

    Route::get('/impor-pegawai/{batch}/konfirmasi', [ImportController::class, 'confirm'])->whereNumber('batch')->name('imports.confirm');
    Route::post('/impor-pegawai/{batch}/sinkronisasi', [ImportController::class, 'sync'])->whereNumber('batch')->name('imports.sync');
    Route::get('/impor-pegawai/{batch}/hasil', [ImportController::class, 'result'])->whereNumber('batch')->name('imports.result');

    Route::get('/perubahan-data', [ChangeFlagController::class, 'index'])->name('flags.index');
    Route::post('/perubahan-data/{flag}/tinjau', [ChangeFlagController::class, 'review'])->whereNumber('flag')->name('flags.review');

    // Dokumen pegawai (disimpan privat, hanya lewat route ini)
    Route::get('/pegawai/{employee}/dokumen', [EmployeeDocumentController::class, 'index'])->whereNumber('employee')->name('employees.documents.index');
    Route::post('/pegawai/{employee}/dokumen', [EmployeeDocumentController::class, 'store'])->whereNumber('employee')->name('employees.documents.store');
    Route::post('/pegawai/{employee}/dokumen/{document}/ganti', [EmployeeDocumentController::class, 'replace'])
        ->whereNumber(['employee', 'document'])->name('employees.documents.replace');
    Route::get('/pegawai/{employee}/dokumen/{document}/unduh', [EmployeeDocumentController::class, 'download'])
        ->whereNumber(['employee', 'document'])->name('employees.documents.download');
    Route::get('/pegawai/{employee}/dokumen/{document}/lihat', [EmployeeDocumentController::class, 'preview'])
        ->whereNumber(['employee', 'document'])->name('employees.documents.preview');

    Route::get('/pegawai/{employee}/timeline/cetak', [TimelinePrintController::class, 'print'])
        ->whereNumber('employee')->name('employees.timeline.print');
    Route::get('/pegawai/{employee}/timeline/pdf', [TimelinePrintController::class, 'pdf'])
        ->whereNumber('employee')->name('employees.timeline.pdf');

     // KGB per pegawai
    Route::get('/pegawai/{employee}/kgb', [EmployeeKgbController::class, 'show'])->whereNumber('employee')->name('employees.kgb.show');
    Route::post('/pegawai/{employee}/kgb/jadwal', [EmployeeKgbController::class, 'ensure'])->whereNumber('employee')->name('employees.kgb.ensure');
    Route::post('/pegawai/{employee}/kgb/{record}/penundaan', [EmployeeKgbController::class, 'postpone'])
        ->whereNumber(['employee', 'record'])->name('employees.kgb.postpone');


    // Monitoring KGB
    Route::get('/kgb', KgbIndexController::class)->name('kgb.index');
    Route::post('/pegawai/{employee}/kgb/jadwal-manual', [EmployeeKgbController::class, 'storeSchedule'])
        ->whereNumber('employee')->name('employees.kgb.schedule.store');

    // Draft SK KGB
    Route::get('/pegawai/{employee}/kgb/{record}/draft', [KgbDraftController::class, 'show'])
        ->whereNumber(['employee', 'record'])->name('employees.kgb.draft');
    Route::post('/pegawai/{employee}/kgb/{record}/draft', [KgbDraftController::class, 'generate'])
        ->whereNumber(['employee', 'record'])->name('employees.kgb.draft.generate');
    Route::get('/pegawai/{employee}/kgb/{record}/draft/{generated}/unduh', [KgbDraftController::class, 'download'])
        ->whereNumber(['employee', 'record', 'generated'])->name('employees.kgb.draft.download');


    // Kenaikan pangkat
    Route::get('/kenaikan-pangkat', PromotionIndexController::class)->name('promotions.index');
    Route::get('/pegawai/{employee}/pangkat', [EmployeePromotionController::class, 'show'])
        ->whereNumber('employee')->name('employees.promotion.show');
    Route::post('/pegawai/{employee}/pangkat/rencana', [EmployeePromotionController::class, 'store'])
        ->whereNumber('employee')->name('employees.promotion.store');

    Route::controller(\App\Http\Controllers\PromotionRecordController::class)
        ->prefix('/pegawai/{employee}/pangkat/{record}')->name('employees.promotion.record.')
        ->whereNumber(['employee', 'record'])->group(function () {
            Route::get('/', 'show')->name('show');
            Route::put('/', 'update')->name('update');
            Route::post('/status', 'status')->name('status');
            Route::post('/checklist', 'checklist')->name('checklist');
            Route::post('/checklist/ambil', 'sync')->name('sync');
            Route::post('/selesai', \App\Http\Controllers\PromotionFinalizeController::class)->name('finalize');
        });

    Route::controller(\App\Http\Controllers\PromotionRequirementController::class)
        ->prefix('/kenaikan-pangkat/persyaratan')->name('promotions.requirements.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{requirement}/aktif', 'toggle')->whereNumber('requirement')->name('toggle');
        });

    Route::controller(\App\Http\Controllers\PositionController::class)->group(function () {
        Route::get('/kenaikan-jabatan', 'index')->name('positions.index');
        Route::get('/kenaikan-jabatan/formasi', 'needs')->name('positions.needs');
        Route::post('/kenaikan-jabatan/formasi', 'storeNeed')->name('positions.needs.store');
        Route::delete('/kenaikan-jabatan/formasi/{need}', 'destroyNeed')->name('positions.needs.destroy');
        Route::get('/pegawai/{employee}/jabatan', 'show')->whereNumber('employee')->name('employees.position.show');
    });

    Route::controller(\App\Http\Controllers\FunctionalPositionController::class)->group(function () {
    Route::get('/kenaikan-jabatan/persyaratan', 'requirements')->name('jabatan.requirements.index');
    Route::post('/kenaikan-jabatan/persyaratan', 'storeRequirement')->name('jabatan.requirements.store');
    Route::post('/kenaikan-jabatan/persyaratan/{requirement}', 'toggleRequirement')->name('jabatan.requirements.toggle');

    Route::prefix('/pegawai/{employee}/jabatan')->name('employees.jabatan.')->whereNumber(['employee', 'record'])->group(function () {
            Route::post('/', 'store')->name('store');
            Route::get('/{record}', 'show')->name('show');
            Route::put('/{record}', 'update')->name('update');
            Route::post('/{record}/status', 'status')->name('status');
            Route::post('/{record}/checklist', 'checklist')->name('checklist');
            Route::post('/{record}/selesai', 'finalize')->name('finalize');
        });
    });

    Route::controller(\App\Http\Controllers\RetirementController::class)->group(function () {
        Route::get('/pensiun', 'index')->name('retirement.index');
        Route::post('/pensiun/{employee}/terapkan', 'apply')->whereNumber('employee')->name('retirement.apply');
        Route::post('/pensiun/{employee}/kontrak', 'contract')->whereNumber('employee')->name('retirement.contract');
    });

    Route::controller(\App\Http\Controllers\RetirementRecordController::class)
    ->prefix('/pegawai/{employee}/pensiun')->name('employees.retirement.')->whereNumber('employee')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'start')->name('start');
        Route::put('/', 'update')->name('update');
        Route::post('/status', 'status')->name('status');
        Route::post('/checklist', 'checklist')->name('checklist');
        Route::post('/selesai', 'finalize')->name('finalize');
    });

    Route::controller(\App\Http\Controllers\ReportController::class)->prefix('/laporan')->name('reports.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/cetak', 'print')->name('print');
        Route::get('/pdf', 'pdf')->name('pdf');
        Route::get('/excel', 'excel')->name('excel');
    });
});
