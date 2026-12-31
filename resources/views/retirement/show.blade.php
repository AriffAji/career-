@extends('layouts.app')
@section('title', 'Administrasi Pensiun')
@section('content')
@php
    $open = $record?->status->isOpen();
    $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $btn = 'bg-slate-800 text-white rounded-lg px-4 py-2 text-sm';
    $card = 'bg-white rounded-xl border border-slate-200 p-6 mb-4';
@endphp
<x-page-header title="Administrasi Pensiun" :subtitle="$employee->full_name.' · '.$employee->nip" />
<a href="{{ route('retirement.index') }}" class="inline-block mb-3 text-sm underline">&larr; Kembali</a>
<p class="text-sm mb-4">Perkiraan: {{ $estimate['date']?->format('d-m-Y') ?? '-' }} ({{ $estimate['basis'] }})</p>
@if (session('status')) <p class="mb-3 text-sm text-emerald-700">{{ session('status') }}</p> @endif
@if ($errors->any()) <p class="mb-3 text-sm text-red-600">{{ $errors->first() }}</p> @endif

@if (! $record)
    <form method="POST" action="{{ route('employees.retirement.start', $employee) }}">
        @csrf <button class="{{ $btn }}">Buat pengurusan pensiun</button>
    </form>
@else
    <form method="POST" action="{{ route('employees.retirement.update', $employee) }}" class="{{ $card }}">
        @csrf @method('PUT')
        <p class="text-sm mb-3">Status: <b>{{ $record->status->label() }}</b></p>
        <fieldset @disabled(! $open) class="flex flex-wrap gap-3 text-sm">
            <label>TMT pensiun <input type="date" name="effective_tmt" value="{{ $record->effective_tmt?->toDateString() }}" class="{{ $input }}"></label>
            <label>Nomor SK <input name="sk_number" value="{{ $record->sk_number }}" class="{{ $input }}"></label>
            <label>Tanggal SK <input type="date" name="sk_date" value="{{ $record->sk_date?->toDateString() }}" class="{{ $input }}"></label>
            <label>Catatan <input name="notes" value="{{ $record->notes }}" class="{{ $input }}"></label>
            @if ($open) <button class="{{ $btn }}">Simpan data</button> @endif
        </fieldset>
    </form>

    <form method="POST" action="{{ route('employees.retirement.checklist', $employee) }}" class="{{ $card }}">
        @csrf
        <h3 class="font-semibold mb-2">Checklist dokumen</h3>
        @foreach ($record->checklist as $i => $item)
            <label class="block text-sm py-1"><input type="checkbox" name="done[]" value="{{ $i }}" @checked($item['done_at']) @disabled(! $open)> {{ $item['name'] }}</label>
        @endforeach
        @if ($open)
            <input name="new_item" placeholder="Tambah dokumen" class="{{ $input }} mt-2">
            <button class="{{ $btn }}">Simpan checklist</button>
        @endif
    </form>

    <div class="{{ $card }}">
        @if ($open)
            <form method="POST" action="{{ route('employees.retirement.status', $employee) }}" class="flex gap-2 mb-4">
                @csrf
                <select name="status" class="{{ $input }}">
                    @foreach (\App\Enums\PromotionStatus::cases() as $s)
                        @continue($s === \App\Enums\PromotionStatus::Selesai)
                        <option value="{{ $s->value }}" @selected($s === $record->status)>{{ $s->label() }}</option>
                    @endforeach
                </select>
                <button class="{{ $btn }}">Ubah status</button>
            </form>
            <form method="POST" enctype="multipart/form-data" action="{{ route('employees.retirement.finalize', $employee) }}" onsubmit="return confirm('Selesaikan sekarang? Data akan terkunci.')">
                @csrf
                <input type="file" name="file" accept=".pdf,.docx,.jpg,.jpeg,.png" class="text-sm">
                <button class="{{ $btn }}">Unggah SK dan selesaikan</button>
            </form>
        @elseif ($record->sk_document_id)
            <a class="text-sm underline" href="{{ route('employees.documents.download', [$employee, $record->sk_document_id]) }}">Unduh SK</a>
        @endif
        <ul class="mt-3 text-sm text-slate-600">
            @foreach ($record->status_log as $log)
                <li>{{ $log['at'] }} · {{ \App\Enums\PromotionStatus::from($log['status'])->label() }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($cancelled->isNotEmpty())
    <p class="text-sm text-slate-500">Pengurusan dibatalkan sebelumnya: {{ $cancelled->count() }}</p>
@endif
@endsection
