@extends('layouts.app')
@section('title', 'Hasil Sinkronisasi')
@section('content')
<x-page-header title="Hasil Sinkronisasi" subtitle="Impor selesai pada {{ $batch->synced_at?->format('d-m-Y H:i') }}." />

<p class="text-sm text-slate-600 mb-4">File: <strong>{{ $batch->file_name }}</strong> (file Excel sudah dihapus dari server)</p>

<div class="grid gap-3 grid-cols-2 md:grid-cols-4 mb-4">
    @foreach ([['Pegawai baru', $batch->new_rows], ['Pegawai diperbarui', $batch->changed_rows], ['Tidak berubah', $batch->unchanged_rows], ['Dilewati (error)', $batch->error_rows]] as [$label, $count])
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-2xl font-semibold">{{ $count }}</div>
            <div class="text-sm text-slate-600">{{ $label }}</div>
        </div>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5 text-sm space-y-2 mb-4">
    @if (! empty($summary['units_created']))
        <p>Unit kerja dibuat: <strong>{{ implode(', ', $summary['units_created']) }}</strong></p>
    @endif
    @if (! empty($summary['departments_created']))
        <p>Jurusan dibuat: <strong>{{ implode(', ', $summary['departments_created']) }}</strong></p>
    @endif
    <p>Perubahan yang memengaruhi perhitungan dan perlu ditinjau: <strong>{{ $summary['flags_created'] ?? 0 }}</strong>
        @if ($pendingFlags > 0) · <a href="{{ route('flags.index') }}" class="underline">Tinjau sekarang</a> @endif
    </p>
</div>

<div class="flex flex-wrap gap-2">
    <a href="{{ route('employees.index') }}" class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">Lihat data pegawai</a>
    @if ($batch->error_rows > 0)
        <a href="{{ route('imports.errors', $batch) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Unduh laporan kesalahan (CSV)</a>
    @endif
    <a href="{{ route('imports.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Riwayat impor</a>
</div>
@endsection
