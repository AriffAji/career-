@extends('layouts.app')
@section('title', $event->title)
@section('content')
@php
    $badge = $category['badge'] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
    $sourceUrl = $event->sourceUrl();
@endphp

<x-page-header title="Detail Peristiwa" :subtitle="$employee->full_name.' · '.$employee->nip" />

<a href="{{ route('employees.timeline', $employee) }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke timeline</a>

<div class="bg-white rounded-xl border border-slate-200 p-6 max-w-3xl">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $badge }}">
            {{ $category['label'] ?? $event->category }}
        </span>
        <span class="text-sm text-slate-500">{{ $event->displayDate() }}</span>
    </div>

    <h2 class="text-lg font-semibold text-slate-800 break-words">{{ $event->title }}</h2>

    @if ($event->description)
        <p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ $event->description }}</p>
    @endif

    @if (! empty($event->detail))
        <dl class="mt-5 grid gap-x-8 gap-y-3 sm:grid-cols-2 text-sm">
            @foreach ($event->detail as $label => $value)
                <div>
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="font-medium break-words">{{ is_scalar($value) ? $value : json_encode($value) }}</dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
        @if ($sourceUrl)
            <a href="{{ $sourceUrl }}" class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">
                Buka {{ strtolower($event->sourceLabel() ?? 'transaksi sumber') }}
            </a>
        @else
            <span class="text-sm text-slate-500">Peristiwa ini berasal dari data induk pegawai.</span>
        @endif
        <a href="{{ route('employees.timeline', $employee) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Kembali</a>
    </div>
</div>
@endsection
