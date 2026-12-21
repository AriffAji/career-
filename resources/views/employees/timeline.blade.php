@extends('layouts.app')
@section('title', 'Career Timeline - '.$employee->full_name)
@section('content')
@php
    $grouped = $events->groupBy(fn ($event) => $event->event_date->year);
    $filtered = ! empty($filters['category']) || ! empty($filters['year']);
@endphp

<x-page-header title="Career Timeline" :subtitle="$employee->full_name.' · '.$employee->nip" />

<div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
    <a href="{{ route('employees.show', $employee) }}" class="text-slate-600 hover:underline">&larr; Kembali ke profil</a>
    <a href="{{ route('employees.timeline.print', ['employee' => $employee] + request()->query()) }}" target="_blank"
       class="rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50">Cetak</a>
    <a href="{{ route('employees.timeline.pdf', ['employee' => $employee] + request()->query()) }}"
       class="rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50">Unduh PDF</a>
</div>

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('employees.timeline', $employee) }}"
      class="mb-4 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4">
    <select name="category" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <option value="">Semua kategori</option>
        @foreach ($categories as $key => $category)
            <option value="{{ $key }}" @selected(($filters['category'] ?? null) === $key)>{{ $category['label'] }}</option>
        @endforeach
    </select>
    <select name="year" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <option value="">Semua tahun</option>
        @foreach ($years as $year)
            <option value="{{ $year }}" @selected((string) ($filters['year'] ?? '') === (string) $year)>{{ $year }}</option>
        @endforeach
    </select>
    <select name="order" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <option value="desc" @selected(($filters['order'] ?? 'desc') === 'desc')>Terbaru dulu</option>
        <option value="asc" @selected(($filters['order'] ?? 'desc') === 'asc')>Terlama dulu</option>
    </select>
    <div class="flex gap-2">
        <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">Terapkan</button>
        <a href="{{ route('employees.timeline', $employee) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Reset</a>
    </div>
</form>

<p class="mb-4 text-sm text-slate-500">
    Menampilkan {{ $events->count() }} dari {{ $totalEvents }} peristiwa.
    Klik sebuah peristiwa untuk melihat detailnya.
</p>

@forelse ($grouped as $year => $yearEvents)
    <h3 class="mb-3 mt-6 text-sm font-semibold text-slate-600">{{ $year }}</h3>
    <ol class="relative ml-1.5 border-l border-slate-300">
        @foreach ($yearEvents as $event)
            <x-timeline-item :event="$event" />
        @endforeach
    </ol>
@empty
    <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-slate-500">
        @if ($filtered)
            Tidak ada peristiwa untuk filter ini.
        @else
            Belum ada peristiwa. Timeline terbentuk otomatis dari data kepegawaian, riwayat pangkat, jabatan, dan pendidikan.
        @endif
    </div>
@endforelse

<p class="mt-8 text-xs text-slate-500">
    Peristiwa KGB, penundaan KGB, dan pensiun akan muncul setelah modulnya dibangun (Hari 14 dan seterusnya).
</p>
@endsection
