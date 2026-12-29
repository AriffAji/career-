@extends('layouts.app')
@section('title', 'KGB')
@section('content')
@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $query = array_filter($filters, fn ($v) => $v !== null && $v !== '');
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
               7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $tabClass = fn ($t) => $tab === $t ? 'border-slate-800 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-900';
@endphp

<x-page-header title="Monitoring KGB" subtitle="Jadwal Kenaikan Gaji Berkala seluruh pegawai." />

<div class="grid gap-3 grid-cols-2 lg:grid-cols-4 mb-6">
    <x-stat-card label="Jadwal berjalan" :value="$summary['open']" hint="belum selesai, ditunda, atau dibatalkan" />
    <x-stat-card label="Sudah diverifikasi" :value="$summary['verified']" hint="sudah dicek administrator" />
    <x-stat-card label="Jadwal terlambat" :value="$summary['overdue']" hint="tanggal lewat, belum terealisasi" />
    <x-stat-card label="Perlu data" :value="$summary['queue']" hint="pegawai belum punya catatan KGB" />
</div>

<div class="flex gap-1 border-b border-slate-200 mb-4 text-sm">
    <a href="{{ route('kgb.index', array_merge($query, ['tab' => 'jadwal'])) }}" class="px-4 py-2 border-b-2 font-medium {{ $tabClass('jadwal') }}">Jadwal</a>
    <a href="{{ route('kgb.index', array_merge($query, ['tab' => 'perlu_data'])) }}" class="px-4 py-2 border-b-2 font-medium {{ $tabClass('perlu_data') }}">Perlu data</a>
</div>

<form method="GET" action="{{ route('kgb.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-4 space-y-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="grid gap-3 grid-cols-1 md:grid-cols-5">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari NIP atau nama" class="{{ $input }}">
        <select name="month" class="{{ $input }}">
            <option value="">Semua bulan</option>
            @foreach ($months as $n => $name)
                <option value="{{ $n }}" @selected((string) ($filters['month'] ?? '') === (string) $n)>{{ $name }}</option>
            @endforeach
        </select>
        <input type="number" name="year" value="{{ $filters['year'] ?? '' }}" placeholder="Tahun" min="2000" max="2100" class="{{ $input }}">
        <select name="department" class="{{ $input }}">
            <option value="">Semua jurusan</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) ($filters['department'] ?? '') === (string) $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
        @if ($tab === 'jadwal')
            <select name="status" class="{{ $input }}">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        @endif
    </div>
    <div class="flex gap-2">
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">Terapkan</button>
        <a href="{{ route('kgb.index', ['tab' => $tab]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Reset</a>
    </div>
    @if ($errors->any()) <p class="text-sm text-red-600">{{ $errors->first() }}</p> @endif
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        @if ($tab === 'jadwal')
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Jadwal (rencana)</th>
                        <th class="px-4 py-3 font-medium">Pegawai</th>
                        <th class="px-4 py-3 font-medium">Pangkat / Gol.</th>
                        <th class="px-4 py-3 font-medium">Jurusan</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">TMT efektif</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $record)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 whitespace-nowrap font-medium">{{ $fmt($record->planned_tmt) }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('employees.kgb.show', $record->employee) }}" class="font-medium hover:underline">{{ $record->employee->full_name }}</a>
                                <div class="font-mono text-xs text-slate-500">{{ $record->employee->nip }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $record->employee->rank_name ?? '-' }} {{ $record->employee->grade ? '('.$record->employee->grade.')' : '' }}</td>
                            <td class="px-4 py-3">{{ $record->employee->department?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span class="inline-flex rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-slate-200">{{ $record->status->label() }}</span>
                                    @if ($record->verified_at)
                                        <span class="inline-flex rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-emerald-200">Terverifikasi</span>
                                    @endif
                                    @if ($record->isOverdue())
                                        <span class="inline-flex rounded-full bg-amber-50 text-amber-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-amber-200">Terlambat administrasi</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $fmt($record->effective_tmt) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">Belum ada jadwal KGB yang sesuai. Impor daftar jadwal, atau catat dari tab KGB di profil pegawai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Perkiraan jadwal</th>
                        <th class="px-4 py-3 font-medium">Pegawai</th>
                        <th class="px-4 py-3 font-medium">TMT PNS</th>
                        <th class="px-4 py-3 font-medium">Pangkat / Gol.</th>
                        <th class="px-4 py-3 font-medium">Jurusan</th>
                        <th class="px-4 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $row)
                        @php $employee = $row['employee']; @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($row['estimate'])
                                    <span class="font-medium">{{ $fmt($row['estimate']) }}</span>
                                    <div class="text-xs text-slate-500">perkiraan, belum terverifikasi</div>
                                @else
                                    <span class="text-slate-500">TMT PNS belum diisi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('employees.kgb.show', $employee) }}" class="font-medium hover:underline">{{ $employee->full_name }}</a>
                                <div class="font-mono text-xs text-slate-500">{{ $employee->nip }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $fmt($employee->pns_tmt) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $employee->rank_name ?? '-' }} {{ $employee->grade ? '('.$employee->grade.')' : '' }}</td>
                            <td class="px-4 py-3">{{ $employee->department?->name ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route('employees.kgb.show', $employee) }}" class="underline">Catat jadwal</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">Tidak ada pegawai yang perlu dilengkapi data KGB-nya.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>

    @if ($items->total() > 0)
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-600">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }}</p>
            {{ $items->links() }}
        </div>
    @endif
</div>

@if ($tab === 'perlu_data')
    <p class="mt-4 text-xs text-slate-500">
        Perkiraan dihitung dari TMT PNS tanpa memperhitungkan penundaan atau riwayat, hanya untuk menentukan urutan, dan tidak disimpan sebagai jadwal.
        PPPK tidak masuk antrean (aturan KGB PPPK belum dikonfirmasi).
    </p>
@endif
@endsection
