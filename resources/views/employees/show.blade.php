@extends('layouts.app')
@section('title', $employee->full_name)
@section('content')
@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $initial = strtoupper(mb_substr($employee->full_name, 0, 1));
    $edu = $summary['highest_education'];
    $retirement = $summary['retirement'];
    $counts = $summary['counts'];
    $identity = [
        'NIP' => $employee->nip,
        'Jenis kelamin' => \App\Models\Employee::GENDERS[$employee->gender] ?? '-',
        'Tempat, tanggal lahir' => trim(($employee->birth_place ?? '-').', '.$fmt($employee->birth_date)),
        'Jenis pegawai' => $employee->employment_type ?? '-',
        'Unit kerja' => $employee->organizationalUnit?->name ?? '-',
        'Jurusan / penempatan' => $employee->department?->name ?? '-',
    ];
    $career = [
        'TMT CPNS' => $fmt($employee->cpns_tmt),
        'TMT PNS' => $fmt($employee->pns_tmt),
        'Pangkat' => $employee->rank_name ?? '-',
        'Golongan ruang' => $employee->grade ?? '-',
        'TMT pangkat' => $fmt($employee->rank_tmt),
        'Jabatan' => trim(($employee->position_name ?? '-').' '.($employee->position_level ?? '')),
        ($retirement['label'] ?? 'TMT pensiun / akhir kontrak') => $fmt($employee->retirement_date),
    ];
@endphp

<a href="{{ route('employees.index') }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke daftar</a>

{{-- Kepala profil --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-4 flex flex-col gap-4 sm:flex-row sm:items-center">
    <div class="w-14 h-14 rounded-full bg-slate-800 text-white flex items-center justify-center text-xl font-semibold shrink-0">{{ $initial }}</div>
    <div class="min-w-0 flex-1">
        <h2 class="text-xl font-semibold text-slate-800 break-words">{{ $employee->full_name }}</h2>
        <p class="font-mono text-sm text-slate-500">{{ $employee->nip }}</p>
        <p class="text-sm text-slate-600 mt-1">
            {{ $employee->position_name ?? 'Jabatan belum diisi' }}
            @if ($employee->grade) · Gol. {{ $employee->grade }} @endif
        </p>
    </div>
    <div class="flex items-center gap-2">
        @if ($employee->employment_type)
            <span class="inline-flex rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-slate-200">{{ $employee->employment_type }}</span>
        @endif
        <x-status-badge :status="$employee->employment_status" />
    </div>
</div>

@if ($pendingFlags > 0)
    <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
        Ada {{ $pendingFlags }} perubahan data dari impor yang memengaruhi perhitungan dan belum ditinjau.
        <a href="{{ route('flags.index', ['employee' => $employee->id]) }}" class="underline">Lihat</a>
    </div>
@endif

@if (count($summary['missing']) > 0)
    <div class="mb-4 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 text-sm px-4 py-3">
        <div class="font-medium mb-1">
            Data yang perlu dilengkapi
            <span class="font-normal text-slate-500">({{ $summary['completeness']['filled'] }} dari {{ $summary['completeness']['total'] }} terisi)</span>
        </div>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($summary['missing'] as $label)
                <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 text-xs">{{ $label }}</span>
            @endforeach
        </div>
    </div>
@endif

{{-- Ringkasan karier --}}
<div class="grid gap-3 grid-cols-2 lg:grid-cols-4 mb-6">
    <x-stat-card label="Usia" :value="$summary['age'] ?? '-'" />
    <x-stat-card label="Masa kerja"
                 :value="$summary['service']['label'] ?? '-'"
                 :hint="isset($summary['service']) ? 'sejak '.$fmt($summary['service']['since']) : null" />
    <x-stat-card :label="$retirement['label'] ?? 'Pensiun / akhir kontrak'"
                 :value="$retirement ? $fmt($retirement['date']) : '-'"
                 :hint="$retirement ? ($retirement['passed'] ? 'Telah lewat' : 'sisa '.$retirement['remaining']) : null" />
    <x-stat-card label="Status pensiun" :value="$summary['retirement_status']" />
    <x-stat-card label="Pendidikan tertinggi"
                 :value="$edu?->level ?? '-'"
                 :hint="$edu ? trim(($edu->study_program ?? '').($edu->graduation_year ? ' ('.$edu->graduation_year.')' : '')) : null" />
    <x-stat-card label="Kenaikan pangkat" :value="$counts['rank_promotions']" :hint="'dari '.$counts['rank_histories'].' riwayat pangkat'" />
    <x-stat-card label="Kenaikan jabatan" :value="$counts['position_promotions']" :hint="'dari '.$counts['position_histories'].' riwayat jabatan'" />
    <x-stat-card label="Jumlah KGB" value="Belum tersedia" hint="Muncul setelah modul KGB (Hari 16-23)" />
</div>

{{-- Tab --}}
<div x-data="{ tab: '{{ in_array(request('tab'), ['identitas', 'riwayat'], true) ? request('tab') : 'identitas' }}' }">
    <div class="flex gap-1 border-b border-slate-200 mb-4 overflow-x-auto text-sm">
        <button type="button" @click="tab = 'identitas'"
                :class="tab === 'identitas' ? 'border-slate-800 text-slate-900' : 'border-transparent text-slate-500'"
                class="px-4 py-2 border-b-2 font-medium whitespace-nowrap">Identitas</button>
        <button type="button" @click="tab = 'riwayat'"
                :class="tab === 'riwayat' ? 'border-slate-800 text-slate-900' : 'border-transparent text-slate-500'"
                class="px-4 py-2 border-b-2 font-medium whitespace-nowrap">Riwayat</button>
        <a href="{{ route('employees.timeline', $employee) }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-900 font-medium whitespace-nowrap">Timeline karier</a>
        <a href="{{ route('employees.kgb.show', $employee) }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-900 font-medium whitespace-nowrap">KGB</a>
        <a href="{{ route('employees.promotion.show', $employee) }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-900 font-medium whitespace-nowrap">Pangkat</a>
        <a href="{{ route('employees.documents.index', $employee) }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-900 font-medium whitespace-nowrap">Dokumen</a>
    </div>

    {{-- Tab identitas --}}
    <div x-show="tab === 'identitas'" class="grid gap-6 lg:grid-cols-2">
        <x-section-card title="Identitas">
            <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2 text-sm px-6 pb-6">
                @foreach ($identity as $label => $value)
                    <div>
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="font-medium break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-section-card>

        <x-section-card title="Kepegawaian">
            <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2 text-sm px-6 pb-6">
                @foreach ($career as $label => $value)
                    <div>
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="font-medium break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-section-card>
    </div>

    {{-- Tab riwayat --}}
    <div x-show="tab === 'riwayat'" x-cloak class="space-y-6">
        <x-section-card title="Riwayat pangkat">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-6 py-2 font-medium">TMT</th>
                            <th class="px-6 py-2 font-medium">Pangkat</th>
                            <th class="px-6 py-2 font-medium">Golongan</th>
                            <th class="px-6 py-2 font-medium">Asal data</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($employee->rankHistories as $history)
                            <tr>
                                <td class="px-6 py-2">{{ $history->effective_tmt->format('d-m-Y') }}</td>
                                <td class="px-6 py-2">{{ $history->rank_name ?? '-' }}</td>
                                <td class="px-6 py-2">{{ $history->grade }}</td>
                                <td class="px-6 py-2">{{ $history->origin }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada riwayat pangkat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-section-card>

        <x-section-card title="Riwayat jabatan">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-6 py-2 font-medium">TMT</th>
                            <th class="px-6 py-2 font-medium">Jabatan</th>
                            <th class="px-6 py-2 font-medium">Jenjang</th>
                            <th class="px-6 py-2 font-medium">Asal data</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($employee->positionHistories as $history)
                            <tr>
                                <td class="px-6 py-2">{{ $history->effective_tmt->format('d-m-Y') }}</td>
                                <td class="px-6 py-2">{{ $history->position_name }}</td>
                                <td class="px-6 py-2">{{ $history->position_level ?? '-' }}</td>
                                <td class="px-6 py-2">{{ $history->origin }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada riwayat jabatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-section-card>

        <x-section-card title="Pendidikan">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-6 py-2 font-medium">Jenjang</th>
                            <th class="px-6 py-2 font-medium">Program studi / sekolah</th>
                            <th class="px-6 py-2 font-medium">Tahun lulus</th>
                            <th class="px-6 py-2 font-medium">Asal data</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($employee->educations as $education)
                            <tr>
                                <td class="px-6 py-2">{{ $education->level }}</td>
                                <td class="px-6 py-2">{{ $education->study_program ?? '-' }}</td>
                                <td class="px-6 py-2">{{ $education->graduation_year ?? '-' }}</td>
                                <td class="px-6 py-2">{{ $education->origin }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada data pendidikan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-section-card>
    </div>
</div>
@endsection
