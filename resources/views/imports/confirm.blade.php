@extends('layouts.app')
@section('title', 'Konfirmasi Sinkronisasi')
@section('content')
@php
    $cards = [
        ['Pegawai baru', $batch->new_rows, 'akan ditambahkan'],
        ['Pegawai berubah', $batch->changed_rows, 'data induk diperbarui'],
        ['Tidak berubah', $batch->unchanged_rows, 'dibiarkan'],
        ['Error', $batch->error_rows, 'dilewati'],
    ];
@endphp

<x-page-header title="Konfirmasi Sinkronisasi" subtitle="Langkah terakhir. Periksa ringkasan sebelum data pegawai diubah." />

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
        @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
    </div>
@endif

<p class="text-sm text-slate-600 mb-4">File: <strong>{{ $batch->file_name }}</strong></p>

<div class="grid gap-3 grid-cols-2 md:grid-cols-4 mb-4">
    @foreach ($cards as [$label, $count, $note])
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-2xl font-semibold">{{ $count }}</div>
            <div class="text-sm text-slate-700">{{ $label }}</div>
            <div class="text-xs text-slate-500">{{ $note }}</div>
        </div>
    @endforeach
</div>

@if ($affectsCalculation > 0)
    <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
        {{ $affectsCalculation }} pegawai punya perubahan yang memengaruhi perhitungan. Data induknya diperbarui,
        <strong>riwayat pangkat tidak diubah</strong>, dan perubahan dicatat di daftar "Perubahan data" untuk Anda tinjau.
    </div>
@endif

<form method="POST" action="{{ route('imports.sync', $batch) }}"
      onsubmit="return confirm('Sinkronkan sekarang? Data pegawai akan diubah dan tidak ada tombol urungkan.')"
      class="space-y-4">
    @csrf

    @if (count($pending['units']))
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold mb-1">Unit kerja baru</h3>
            <p class="text-xs text-slate-500 mb-3">Centang untuk dibuat. Yang tidak dicentang: pegawai tetap disimpan tanpa unit tersebut. Periksa salah ketik.</p>
            <div class="space-y-1">
                @foreach ($pending['units'] as $name)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="create_units[]" value="{{ $name }}"
                               @checked(in_array($name, old('create_units', $pending['units']), true))>
                        {{ $name }}
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    @if (count($pending['departments']))
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold mb-1">Jurusan baru</h3>
            <p class="text-xs text-slate-500 mb-3">Jurusan baru dikaitkan ke unit kerja pada baris pertama tempat ia muncul.</p>
            <div class="space-y-1">
                @foreach ($pending['departments'] as $name)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="create_departments[]" value="{{ $name }}"
                               @checked(in_array($name, old('create_departments', $pending['departments']), true))>
                        {{ $name }}
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-5 text-sm space-y-2">
        <p><strong>Yang tidak akan diubah:</strong> riwayat pangkat, riwayat jabatan, KGB, dokumen, dan timeline. Pegawai yang tidak ada di Excel tidak dihapus. Sel kosong tidak menghapus data lama. Baris error dilewati.</p>
        <label class="flex items-start gap-2">
            <input type="checkbox" name="confirm" value="1" class="mt-1" @checked(old('confirm'))>
            <span>Saya sudah memeriksa laporan validasi dan membuat cadangan database.</span>
        </label>
    </div>

    <div class="flex gap-2">
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Sinkronkan sekarang</button>
        <a href="{{ route('imports.report', $batch) }}" class="rounded-lg border border-slate-300 px-5 py-2 text-sm hover:bg-slate-50">Kembali ke laporan</a>
    </div>
</form>
@endsection
