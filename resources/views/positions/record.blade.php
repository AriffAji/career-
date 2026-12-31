@extends('layouts.app')
@section('title', 'Pengurusan Jabatan')
@section('content')
@php
    $open = $record->status->isOpen();
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $btn = 'bg-slate-800 text-white rounded-lg px-4 py-2 text-sm';
    $card = 'bg-white rounded-xl border border-slate-200 p-6 mb-4';
    $args = [$employee, $record];
@endphp
<x-page-header title="Pengurusan Kenaikan Jabatan" :subtitle="$employee->full_name.' · '.$employee->nip" />
<a href="{{ route('employees.position.show', $employee) }}" class="inline-block mb-4 text-sm underline">&larr; Kembali</a>
@if (session('status')) <p class="mb-3 text-sm text-emerald-700">{{ session('status') }}</p> @endif
@if ($errors->any()) <p class="mb-3 text-sm text-red-600">{{ $errors->first() }}</p> @endif

<form method="POST" action="{{ route('employees.jabatan.update', $args) }}" class="{{ $card }}">
    @csrf @method('PUT')
    <p class="text-sm mb-3">Status: <b>{{ $record->status->label() }}</b><br>Jabatan lama: {{ $record->old_position_name ?? '-' }} {{ $record->old_position_level }}</p>
    <fieldset @disabled(! $open) class="grid gap-3 sm:grid-cols-2">
        @foreach (['new_position_name' => 'Jabatan baru', 'new_position_level' => 'Jenjang baru', 'effective_tmt' => 'TMT jabatan baru', 'sk_number' => 'Nomor SK', 'sk_date' => 'Tanggal SK', 'notes' => 'Catatan'] as $name => $label)
            @php $isDate = in_array($name, ['effective_tmt', 'sk_date']); @endphp
            <label class="text-sm">{{ $label }}
                <input type="{{ $isDate ? 'date' : 'text' }}" name="{{ $name }}" class="{{ $input }}" value="{{ old($name, $isDate ? $record->$name?->toDateString() : $record->$name) }}">
            </label>
        @endforeach
        @if ($open) <div class="sm:col-span-2"><button class="{{ $btn }}">Simpan data</button></div> @endif
    </fieldset>
</form>

<form method="POST" action="{{ route('employees.jabatan.checklist', $args) }}" class="{{ $card }}">
    @csrf
    <h3 class="font-semibold mb-2">Persyaratan</h3>
    @forelse ($record->checklist as $i => $item)
        <label class="block text-sm py-1"><input type="checkbox" name="done[]" value="{{ $i }}" @checked($item['done_at']) @disabled(! $open)> {{ $item['name'] }}</label>
    @empty
        <p class="text-sm text-slate-500">Belum ada persyaratan saat pengurusan ini dibuat.</p>
    @endforelse
    @if ($open && $record->checklist) <button class="{{ $btn }} mt-2">Simpan checklist</button> @endif
</form>

<div class="{{ $card }}">
    <h3 class="font-semibold mb-2">Status dan SK</h3>
    @if ($open)
        <form method="POST" action="{{ route('employees.jabatan.status', $args) }}" class="flex gap-2 mb-4">
            @csrf
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach (\App\Enums\PromotionStatus::cases() as $s)
                    @continue($s === \App\Enums\PromotionStatus::Selesai)
                    <option value="{{ $s->value }}" @selected($s === $record->status)>{{ $s->label() }}</option>
                @endforeach
            </select>
            <button class="{{ $btn }}">Ubah status</button>
        </form>
        <form method="POST" enctype="multipart/form-data" action="{{ route('employees.jabatan.finalize', $args) }}" onsubmit="return confirm('Selesaikan sekarang? Data akan terkunci.')">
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
@endsection
