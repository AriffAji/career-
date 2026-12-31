@extends('layouts.app')
@section('title', 'Pengurusan Pangkat - '.$employee->full_name)
@section('content')
@php $open = $record->status->isOpen(); @endphp
<x-page-header title="Pengurusan Kenaikan Pangkat" :subtitle="$employee->full_name.' · '.$employee->nip" />
<a href="{{ route('employees.promotion.show', $employee) }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali</a>
@if (session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('employees.promotion.record.update', [$employee, $record]) }}" class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    @csrf @method('PUT')
    <p class="text-sm mb-4">Status: <strong>{{ $record->status->label() }}</strong><br>
        Pangkat lama: {{ $record->old_rank_name ?? '-' }} · Golongan ruang lama: {{ $record->old_grade ?? '-' }}</p>
    <fieldset @disabled(! $open) class="grid gap-4 sm:grid-cols-2">
        @foreach ([
            'planned_tmt' => ['TMT rencana', 'date'], 'effective_tmt' => ['TMT pangkat baru (sesuai SK)', 'date'],
            'new_rank_name' => ['Pangkat baru', 'text'], 'new_grade' => ['Golongan ruang baru', 'text'],
            'sk_number' => ['Nomor SK', 'text'], 'sk_date' => ['Tanggal SK', 'date'], 'notes' => ['Catatan', 'text'],
        ] as $name => [$label, $type])
            <label class="block text-sm font-medium">{{ $label }}
                <input type="{{ $type }}" name="{{ $name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm mt-1 font-normal"
                    value="{{ old($name, $type === 'date' ? $record->$name?->toDateString() : $record->$name) }}">
            </label>
        @endforeach
        @if ($open) <div class="sm:col-span-2"><button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">Simpan data</button></div> @endif
    </fieldset>
</form>

<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h3 class="font-semibold mb-3">Checklist persyaratan ({{ $record->requirements->where('is_done', true)->count() }}/{{ $record->requirements->count() }})</h3>
    <form method="POST" action="{{ route('employees.promotion.record.checklist', [$employee, $record]) }}">
        @csrf
        @forelse ($record->requirements as $item)
            <label class="flex items-center gap-2 py-1 text-sm">
                <input type="checkbox" name="done[]" value="{{ $item->id }}" @checked($item->is_done) @disabled(! $open)>
                {{ $item->name }} @if ($item->done_at) <span class="text-xs text-slate-500">({{ $item->done_at->format('d-m-Y') }})</span> @endif
            </label>
        @empty
            <p class="text-sm text-slate-500">Belum ada persyaratan.</p>
        @endforelse
        @if ($open && $record->requirements->isNotEmpty()) <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium mt-3">Simpan checklist</button> @endif
    </form>
    @if ($open)
        <form method="POST" action="{{ route('employees.promotion.record.sync', [$employee, $record]) }}" class="mt-3">
            @csrf <button class="text-sm underline">Ambil persyaratan terbaru</button>
            · <a href="{{ route('promotions.requirements.index') }}" class="text-sm underline">Atur daftar persyaratan</a>
        </form>
    @endif
</div>

<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    @include('employees.partials.promotion-finalize')
    <h3 class="font-semibold mb-3">Status proses</h3>
    @if ($open)
        <form method="POST" action="{{ route('employees.promotion.record.status', [$employee, $record]) }}" class="grid gap-3 sm:grid-cols-3 mb-4"
            onsubmit="return this.status.value !== 'dibatalkan' || confirm('Batalkan rencana ini?')">
            @csrf
            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($statuses as $s) <option value="{{ $s->value }}" @selected($s === $record->status)>{{ $s->label() }}</option> @endforeach
            </select>
            <input name="note" placeholder="Keterangan (opsional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">Ubah status</button>
        </form>
    @endif
    <ul class="text-sm text-slate-600 space-y-1">
        @foreach ($record->statusHistories as $h)
            <li>{{ $h->created_at->format('d-m-Y H:i') }} · {{ \App\Enums\PromotionStatus::from($h->to_status)->label() }} {{ $h->note ? '('.$h->note.')' : '' }}</li>
        @endforeach
    </ul>
</div>
@endsection
