@extends('layouts.app')
@section('title', $employee->full_name)
@section('content')
<x-page-header :title="$employee->full_name" subtitle="Detail pegawai. Profil dan timeline karier lengkap menyusul di Hari 12 dan 13." />

<a href="{{ route('employees.index') }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke daftar</a>
@if ($pendingFlags > 0)
    <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
        Ada {{ $pendingFlags }} perubahan data dari impor yang memengaruhi perhitungan dan belum ditinjau.
        <a href="{{ route('flags.index', ['employee' => $employee->id]) }}" class="underline">Lihat</a>
    </div>
@endif

@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $rows = [
        'NIP' => $employee->nip,
        'Tempat, tanggal lahir' => trim(($employee->birth_place ?? '-').', '.$fmt($employee->birth_date)),
        'TMT CPNS' => $fmt($employee->cpns_tmt),
        'TMT PNS' => $fmt($employee->pns_tmt),
        'Pangkat' => $employee->rank_name ?? '-',
        'Golongan ruang' => $employee->grade ?? '-',
        'TMT pangkat' => $fmt($employee->rank_tmt),
        'Jabatan' => trim(($employee->position_name ?? '-').' '.($employee->position_level ?? '')),
        'Unit kerja' => $employee->organizationalUnit?->name ?? '-',
        'Jurusan' => $employee->department?->name ?? '-',
        'Tanggal pensiun' => $fmt($employee->retirement_date),
    ];
@endphp

<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold">Identitas</h3>
        <x-status-badge :status="$employee->employment_status" />
    </div>
    <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2 text-sm">
        @foreach ($rows as $label => $value)
            <div>
                <dt class="text-slate-500">{{ $label }}</dt>
                <dd class="font-medium">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <h3 class="font-semibold px-6 pt-5 pb-3">Riwayat pangkat</h3>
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
</div>
@endsection
