@extends('layouts.app')
@section('title', 'Laporan Validasi Impor')
@section('content')
@php
    $fmt = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)
        ? date('d-m-Y', strtotime($v)) : (($v === null || $v === '') ? '—' : $v);
    $tabs = [
        '' => ['Semua', $batch->total_rows],
        'error' => ['Error', $batch->error_rows],
        'baru' => ['Baru', $batch->new_rows],
        'berubah' => ['Berubah', $batch->changed_rows],
        'sama' => ['Sama', $batch->unchanged_rows],
    ];
    $badge = [
        'error' => 'bg-red-50 text-red-700 ring-red-200',
        'baru' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'berubah' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'sama' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
@endphp

<x-page-header title="Laporan Validasi" subtitle="Hasil pemeriksaan file. Belum ada data pegawai yang diubah." />

<p class="text-sm text-slate-600 mb-4">File: <strong>{{ $batch->file_name }}</strong></p>

@if ($sameFile)
    <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
        File ini identik dengan impor yang sudah disinkronkan pada {{ $sameFile->synced_at?->format('d-m-Y H:i') }}.
    </div>
@endif

<div class="grid gap-3 grid-cols-2 md:grid-cols-5 mb-4">
    @foreach ($tabs as $key => [$label, $count])
        <a href="{{ route('imports.report', ['batch' => $batch, 'result' => $key ?: null]) }}"
           class="rounded-xl border p-4 bg-white hover:bg-slate-50 {{ ($filter ?? '') === $key ? 'border-slate-800' : 'border-slate-200' }}">
            <div class="text-2xl font-semibold">{{ $count }}</div>
            <div class="text-sm text-slate-600">{{ $label }}</div>
        </a>
    @endforeach
</div>

@if ($affectsCalculation > 0)
    <div class="mb-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
        {{ $affectsCalculation }} pegawai mengalami perubahan yang memengaruhi perhitungan (ditandai ⚠). Riwayat lama tidak akan ditimpa; perubahan itu perlu Anda tinjau.
    </div>
@endif
@if (count($newUnits) || count($newDepartments))
    <div class="mb-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 text-sm px-4 py-3">
        Belum ada di master:
        @if (count($newUnits)) unit kerja <strong>{{ implode(', ', $newUnits) }}</strong>. @endif
        @if (count($newDepartments)) jurusan <strong>{{ implode(', ', $newDepartments) }}</strong>. @endif
        Keputusan membuatnya diambil di tahap sinkronisasi.
    </div>
@endif

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-4">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-2 font-medium">Baris</th>
                    <th class="px-4 py-2 font-medium">NIP</th>
                    <th class="px-4 py-2 font-medium">Nama</th>
                    <th class="px-4 py-2 font-medium">Hasil</th>
                    <th class="px-4 py-2 font-medium">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 align-top">
                @forelse ($rows as $row)
                    <tr>
                        <td class="px-4 py-2 text-slate-500">{{ $row->row_number }}</td>
                        <td class="px-4 py-2 font-mono text-xs whitespace-nowrap">{{ $row->raw_data['nip'] ?? '' }}</td>
                        <td class="px-4 py-2">{{ $row->raw_data['full_name'] ?? '' }}</td>
                        <td class="px-4 py-2">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $badge[$row->result] ?? '' }}">
                                {{ ucfirst($row->result) }}
                            </span>
                        </td>
                        <td class="px-4 py-2 space-y-1">
                            @foreach ($row->errors ?? [] as $message)
                                <div class="text-red-700">{{ $message }}</div>
                            @endforeach
                            @foreach ($row->changes ?? [] as $field => $change)
                                <div>
                                    @if (in_array($field, $calc, true)) <span title="Memengaruhi perhitungan">⚠</span> @endif
                                    {{ $fields[$field]['label'] ?? $field }}:
                                    <span class="text-slate-500">{{ $fmt($change['old']) }}</span>
                                    &rarr; <strong>{{ $fmt($change['new']) }}</strong>
                                </div>
                            @endforeach
                            @foreach ($row->warnings ?? [] as $message)
                                <div class="text-amber-700">{{ $message }}</div>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada baris untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages())
        <div class="border-t border-slate-200 px-4 py-3">{{ $rows->links() }}</div>
    @endif
</div>

<div class="flex flex-wrap gap-2 items-center">
    <a href="{{ route('imports.mapping', $batch) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Ubah mapping</a>
    <form method="POST" action="{{ route('imports.validate', $batch) }}">
        @csrf
        <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Validasi ulang</button>
    </form>
    @if ($batch->error_rows > 0)
        <a href="{{ route('imports.errors', $batch) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Unduh laporan kesalahan (CSV)</a>
    @endif
    <button disabled class="rounded-lg bg-slate-300 text-white px-4 py-2 text-sm cursor-not-allowed"
            title="Tersedia di Hari 11">Lanjut ke sinkronisasi (Hari 11)</button>
    <form method="POST" action="{{ route('imports.cancel', $batch) }}"
          onsubmit="return confirm('Batalkan impor ini? File yang diunggah akan dihapus.')">
        @csrf
        <button class="text-sm text-red-600 hover:underline px-2">Batalkan impor</button>
    </form>
</div>
<p class="text-xs text-slate-500 mt-3">Baris berstatus Error tidak akan disinkronkan. Sel kosong di Excel tidak menghapus data pegawai yang sudah ada.</p>
@endsection
