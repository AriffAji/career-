@extends('layouts.app')
@section('title', 'Pangkat - '.$employee->full_name)
@section('content')
@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
@endphp

<x-page-header title="Pangkat Pegawai" :subtitle="$employee->full_name.' · '.$employee->nip" />

<a href="{{ route('employees.show', $employee) }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke profil</a>

@if (session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
        <ul class="list-disc pl-5">@foreach ($errors->all() as $message) <li>{{ $message }}</li> @endforeach</ul>
    </div>
@endif

<div class="grid gap-3 grid-cols-2 lg:grid-cols-4 mb-6">
    <x-stat-card label="Pangkat / golongan ruang" :value="trim(($facts['rank_name'] ?? '-').' '.($facts['grade'] ? '('.$facts['grade'].')' : ''))" />
    <x-stat-card label="TMT pangkat terakhir" :value="$fmt($facts['last_tmt'])" />
    <x-stat-card label="Lama di pangkat" :value="$facts['in_rank'] ?? '-'" />
    <x-stat-card label="Masa kerja" :value="$facts['service'] ?? '-'" :hint="$facts['service_since'] ? 'sejak '.$fmt($facts['service_since']) : null" />
</div>

@if ($isPppk)
    <div class="mb-6 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
        PPPK tidak dicatat di modul kenaikan pangkat (aturannya belum dikonfirmasi).
    </div>
@elseif (! $hasOpenPlan)
    <div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
        <h3 class="font-semibold mb-1">Catat rencana kenaikan pangkat</h3>
        <p class="text-sm text-slate-500 mb-4">Untuk rencana yang Anda tetapkan sendiri. Belum mengubah pangkat atau riwayat pangkat; itu terjadi saat SK dicatat.</p>
        <form method="POST" action="{{ route('employees.promotion.store', $employee) }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            <div>
                <label for="planned_tmt" class="block text-sm font-medium mb-1">TMT rencana *</label>
                <input id="planned_tmt" type="date" name="planned_tmt" value="{{ old('planned_tmt') }}" class="{{ $input }}">
            </div>
            <div>
                <label for="target_grade" class="block text-sm font-medium mb-1">Golongan ruang tujuan (opsional)</label>
                <input id="target_grade" type="text" name="target_grade" value="{{ old('target_grade') }}" placeholder="mis. III/b" class="{{ $input }}">
            </div>
            <div>
                <label for="target_rank_name" class="block text-sm font-medium mb-1">Pangkat tujuan (opsional)</label>
                <input id="target_rank_name" type="text" name="target_rank_name" value="{{ old('target_rank_name') }}" class="{{ $input }}">
            </div>
            <div>
                <label for="notes" class="block text-sm font-medium mb-1">Catatan</label>
                <input id="notes" type="text" name="notes" value="{{ old('notes') }}" class="{{ $input }}">
            </div>
            <div class="sm:col-span-2">
                <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Simpan rencana</button>
            </div>
        </form>
    </div>
@else
    <div class="mb-6 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 text-sm px-4 py-3">
        Sudah ada rencana yang masih berjalan. Rencana baru dapat dicatat setelah rencana itu selesai atau dibatalkan.
    </div>
@endif

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-slate-100 font-semibold">Rencana kenaikan pangkat ({{ $records->count() }})</div>
    <ul class="divide-y divide-slate-100 text-sm">
        @forelse ($records as $r)
            <li class="px-6 py-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <a href="{{ route('employees.promotion.record.show', [$employee, $r]) }}" class="font-medium underline">TMT rencana {{ $fmt($r->planned_tmt) }}</a>
                    <div class="text-xs text-slate-500">
                        dari {{ $r->old_rank_name ?? '-' }} {{ $r->old_grade ? '('.$r->old_grade.')' : '' }}
                        @if ($r->new_grade || $r->new_rank_name) → {{ $r->new_rank_name ?? '' }} {{ $r->new_grade ? '('.$r->new_grade.')' : '' }} @endif
                        @if ($r->notes) · {{ $r->notes }} @endif
                    </div>
                </div>
                <span class="inline-flex rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-slate-200">{{ $r->status->label() }}</span>
            </li>
        @empty
            <li class="px-6 py-8 text-center text-slate-500">Belum ada rencana.</li>
        @endforelse
    </ul>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 font-semibold">Riwayat pangkat</div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-6 py-2 font-medium">TMT</th>
                    <th class="px-6 py-2 font-medium">Pangkat</th>
                    <th class="px-6 py-2 font-medium">Golongan ruang</th>
                    <th class="px-6 py-2 font-medium">Asal data</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($histories as $h)
                    <tr>
                        <td class="px-6 py-2">{{ $fmt($h->effective_tmt) }}</td>
                        <td class="px-6 py-2">{{ $h->rank_name ?? '-' }}</td>
                        <td class="px-6 py-2">{{ $h->grade }}</td>
                        <td class="px-6 py-2">{{ $h->origin }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada riwayat pangkat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
