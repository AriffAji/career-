@extends('layouts.app')
@section('title', 'Kenaikan Pangkat')
@section('content')
@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
               7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp

<x-page-header title="Monitoring Kenaikan Pangkat" subtitle="Fakta pangkat pegawai dan rencana yang Anda catat." />

<a href="{{ route('promotions.requirements.index') }}" class="inline-block mb-4 text-sm text-slate-600 underline">Atur persyaratan (checklist)</a>

<div class="grid gap-3 grid-cols-2 lg:grid-cols-3 mb-6">
    <x-stat-card label="Pegawai (PNS aktif)" :value="$summary['total']" hint="PPPK tidak termasuk" />
    <x-stat-card label="Punya rencana berjalan" :value="$summary['with_plan']" hint="rencana yang Anda catat" />
    <x-stat-card label="Belum ada rencana" :value="$summary['without_plan']" hint="bukan berarti belum memenuhi syarat" />
</div>

<form method="GET" action="{{ route('promotions.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-4 space-y-3">
    <div class="grid gap-3 grid-cols-1 md:grid-cols-3 lg:grid-cols-6">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari NIP atau nama" class="{{ $input }}">
        <select name="department" class="{{ $input }}">
            <option value="">Semua jurusan</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) ($filters['department'] ?? '') === (string) $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
        <input type="text" name="grade" value="{{ $filters['grade'] ?? '' }}" placeholder="Golongan ruang (mis. III/b)" class="{{ $input }}">
        <select name="plan" class="{{ $input }}">
            <option value="">Semua rencana</option>
            <option value="belum_ada" @selected(($filters['plan'] ?? null) === 'belum_ada')>Belum ada rencana berjalan</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['plan'] ?? null) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="month" class="{{ $input }}">
            <option value="">Bulan rencana</option>
            @foreach ($months as $n => $name)
                <option value="{{ $n }}" @selected((string) ($filters['month'] ?? '') === (string) $n)>{{ $name }}</option>
            @endforeach
        </select>
        <input type="number" name="year" value="{{ $filters['year'] ?? '' }}" placeholder="Tahun rencana" min="2000" max="2100" class="{{ $input }}">
    </div>
    <div class="flex gap-2">
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">Terapkan</button>
        <a href="{{ route('promotions.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Reset</a>
    </div>
    @if ($errors->any()) <p class="text-sm text-red-600">{{ $errors->first() }}</p> @endif
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Pegawai</th>
                    <th class="px-4 py-3 font-medium">Pangkat / golongan ruang</th>
                    <th class="px-4 py-3 font-medium">TMT pangkat terakhir</th>
                    <th class="px-4 py-3 font-medium">Lama di pangkat</th>
                    <th class="px-4 py-3 font-medium">Masa kerja</th>
                    <th class="px-4 py-3 font-medium">Jabatan</th>
                    <th class="px-4 py-3 font-medium">Rencana</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $row)
                    @php $e = $row['employee']; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('employees.promotion.show', $e) }}" class="font-medium hover:underline">{{ $e->full_name }}</a>
                            <div class="font-mono text-xs text-slate-500">{{ $e->nip }}</div>
                            <div class="text-xs text-slate-500">{{ $e->department?->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $e->rank_name ?? '-' }} {{ $e->grade ? '('.$e->grade.')' : '' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $fmt($row['last_tmt']) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $row['in_rank'] ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $row['service'] ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $e->position_name ?? '-' }}<div class="text-xs text-slate-500">{{ $e->position_level }}</div></td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($row['plan'])
                                <div class="font-medium">{{ $fmt($row['plan']->planned_tmt) }}</div>
                                <span class="inline-flex rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-slate-200">{{ $row['plan']->status->label() }}</span>
                            @else
                                <span class="text-slate-400">belum ada</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">Tidak ada pegawai yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->total() > 0)
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-600">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }}</p>
            {{ $items->links() }}
        </div>
    @endif
</div>

<p class="mt-4 text-xs text-slate-500">
    Urutan: pangkat yang paling lama dipegang lebih dulu. Daftar ini hanya menampilkan data dan tidak menyimpulkan kelayakan.
    Syarat dan jadwal kenaikan pangkat Anda catat sendiri sebagai rencana, sesuai ketentuan yang berlaku.
</p>
@endsection
