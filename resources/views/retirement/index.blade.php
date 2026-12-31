@extends('layouts.app')
@section('title', 'Pensiun')
@section('content')
@php $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm'; @endphp
<x-page-header title="Monitoring Pensiun" subtitle="Perkiraan sistem. Penetapan resmi mengikuti SK." />
@if (session('status')) <p class="mb-3 text-sm text-emerald-700">{{ session('status') }}</p> @endif

<form method="GET" class="flex flex-wrap items-center gap-2 mb-4">
    <select name="month" class="{{ $input }}">
        <option value="">Semua bulan</option>
        @foreach (range(1, 12) as $m) <option value="{{ $m }}" @selected(($f['month'] ?? '') == $m)>Bulan {{ $m }}</option> @endforeach
    </select>
    <input type="number" name="year" value="{{ $f['year'] ?? '' }}" placeholder="Tahun" class="{{ $input }}">
    <label class="text-sm"><input type="checkbox" name="due" value="1" @checked($f['due'] ?? false)> Perlu perhatian</label>
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 text-sm">Terapkan</button>
    <a href="{{ route('retirement.index', ['month' => now()->month, 'year' => now()->year]) }}" class="text-sm underline">Bulan ini</a>
    <a href="{{ route('retirement.index', ['month' => now()->addMonthNoOverflow()->month, 'year' => now()->addMonthNoOverflow()->year]) }}" class="text-sm underline">Bulan depan</a>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left">
            <tr><th class="px-4 py-3">Pegawai</th><th class="px-4 py-3">Jabatan</th><th class="px-4 py-3">Perkiraan</th><th class="px-4 py-3">Tersimpan</th><th class="px-4 py-3">Tindakan</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $r)
                @php $e = $r['employee']; $date = $r['date']; $due = $service->isDue($date); @endphp
                <tr>
                    <td class="px-4 py-3"><a class="underline" href="{{ route('employees.show', $e) }}">{{ $e->full_name }}</a><div class="text-xs text-slate-500">{{ $e->nip }}</div></td>
                    <td class="px-4 py-3">{{ $e->position_name ?? '-' }}<div class="text-xs text-slate-500">{{ $r['basis'] }}</div></td>
                    <td class="px-4 py-3">
                        {{ $date?->format('d-m-Y') ?? 'Perlu verifikasi' }}
                        @if ($due) <div class="text-xs text-amber-700">{{ $date->lte(now()->addMonths(config('retirement.urgent_months'))) ? 'Segera' : 'Persiapan' }}</div> @endif
                    </td>
                    <td class="px-4 py-3">{{ $e->retirement_date?->format('d-m-Y') ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('employees.retirement.show', $e) }}" class="block underline mb-1">Urus pensiun</a>
                        @if ($e->employment_type === 'PPPK')
                            @if ($due && ! $r['ended'])
                                <form method="POST" action="{{ route('retirement.contract', $e) }}" onsubmit="return confirm('Keputusan ini tidak bisa diubah. Lanjutkan?')">
                                    @csrf
                                    <div class="mb-1">Apakah ada pembaharuan?</div>
                                    <button name="extend" value="1" class="underline mr-3">Ya</button>
                                    <button name="extend" value="0" class="underline text-red-600">Tidak</button>
                                </form>
                            @endif
                        @elseif ($date && ! $e->retirement_date?->isSameDay($date))
                            <form method="POST" action="{{ route('retirement.apply', $e) }}" onsubmit="return confirm('Ganti tanggal tersimpan dengan perkiraan?')">
                                @csrf <button class="underline">Pakai perkiraan</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="bg-white rounded-xl border border-slate-200 p-6 mt-4 text-sm">
    <h3 class="font-semibold mb-2">Riwayat pensiun</h3>
    @forelse (\App\Models\RetirementRecord::with('employee')->where('status', 'selesai')->orderByDesc('effective_tmt')->get() as $h)
        <a class="block underline py-1" href="{{ route('employees.retirement.show', $h->employee) }}">{{ $h->employee->full_name }} · TMT {{ $h->effective_tmt->format('d-m-Y') }}</a>
    @empty
        <p class="text-slate-500">Belum ada.</p>
    @endforelse
</div>
@endsection
