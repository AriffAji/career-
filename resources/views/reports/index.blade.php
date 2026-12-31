@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
@php $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm'; @endphp
<style>.report{width:100%;border-collapse:collapse;font-size:13px}.report th,.report td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left}</style>
<x-page-header title="Laporan" :subtitle="$title" />
@if ($errors->any()) <p class="mb-3 text-sm text-red-600">{{ $errors->first() }}</p> @endif

<form method="GET" class="flex flex-wrap gap-2 mb-4">
    <select name="month" class="{{ $input }}">
        <option value="">Tahunan</option>
        @foreach (range(1, 12) as $m) <option value="{{ $m }}" @selected(($f['month'] ?? '') == $m)>Bulan {{ $m }}</option> @endforeach
    </select>
    <input type="number" name="year" value="{{ $f['year'] }}" class="{{ $input }} w-24">
    <select name="type" class="{{ $input }}">
        <option value="">Semua jenis</option>
        @foreach (\App\Services\ReportService::TYPES as $t) <option @selected(($f['type'] ?? '') === $t)>{{ $t }}</option> @endforeach
    </select>
    <select name="category" class="{{ $input }}">
        <option value="">Semua status</option>
        @foreach (\App\Services\ReportService::CATEGORIES as $k => $v) <option value="{{ $k }}" @selected(($f['category'] ?? '') === $k)>{{ $v }}</option> @endforeach
    </select>
    <select name="department" class="{{ $input }}">
        <option value="">Semua jurusan</option>
        @foreach ($departments as $d) <option value="{{ $d->id }}" @selected(($f['department'] ?? '') == $d->id)>{{ $d->name }}</option> @endforeach
    </select>
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 text-sm">Terapkan</button>
</form>

<div class="flex gap-4 mb-3 text-sm underline">
    <a href="{{ route('reports.print', $f) }}" target="_blank">Cetak</a>
    <a href="{{ route('reports.pdf', $f) }}">Unduh PDF</a>
    <a href="{{ route('reports.excel', $f) }}">Unduh Excel</a>
</div>
<div class="bg-white rounded-xl border border-slate-200 p-4 overflow-x-auto">
    @include('reports.table')
</div>
@endsection
