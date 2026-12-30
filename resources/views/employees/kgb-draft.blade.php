@extends('layouts.app')
@section('title', 'Draft SK KGB - '.$employee->full_name)
@section('content')
@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm';
@endphp

<x-page-header title="Draft SK KGB" :subtitle="$employee->full_name.' · jadwal '.$fmt($record->planned_tmt)" />

<a href="{{ route('employees.kgb.show', $employee) }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke KGB pegawai</a>

@if (session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
        <ul class="list-disc pl-5">@foreach ($errors->all() as $message) <li>{{ $message }}</li> @endforeach</ul>
    </div>
@endif

@if ($templates->isEmpty())
    <div class="bg-white rounded-xl border border-slate-200 p-8 max-w-2xl">
        <h3 class="font-semibold mb-2">Belum ada template</h3>
        <p class="text-sm text-slate-600">Siapkan dokumen Word, tulis penanda seperti <code>${nama_pegawai}</code> di tempat data harus muncul, lalu daftarkan dengan perintah:</p>
        <pre class="mt-3 rounded-lg bg-slate-100 p-3 text-xs overflow-x-auto">php artisan kgb:template-add "C:\data\template_kgb.docx"</pre>
    </div>
@else
    <form method="GET" action="{{ route('employees.kgb.draft', [$employee, $record]) }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-4 flex flex-wrap items-center gap-3">
        <label class="text-sm font-medium" for="template">Template</label>
        <select id="template" name="template" class="{{ $input }}" onchange="this.form.submit()">
            @foreach ($templates as $t)
                <option value="{{ $t->id }}" @selected($selected && $selected->id === $t->id)>{{ $t->label() }}</option>
            @endforeach
        </select>
        <noscript><button class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Pilih</button></noscript>
    </form>

    @if ($previewError)
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $previewError }}</div>
    @elseif ($preview)
        @if ($preview['warnings'])
            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
                <div class="font-medium mb-1">Periksa sebelum membuat draft</div>
                <ul class="list-disc pl-5">@foreach ($preview['warnings'] as $w) <li>{{ $w }}</li> @endforeach</ul>
            </div>
        @endif
        @if ($preview['unknown'])
            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
                Penanda di template yang tidak dikenal (tidak diisi, tampil apa adanya di dokumen):
                @foreach ($preview['unknown'] as $u) <code class="mx-1">{{ '${'.$u.'}' }}</code> @endforeach
            </div>
        @endif
        @if ($preview['missing'])
            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
                Dipakai template tetapi datanya kosong (akan kosong di dokumen):
                @foreach ($preview['missing'] as $m) <code class="mx-1">{{ '${'.$m.'}' }}</code> @endforeach
            </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-4">
            <div class="px-6 py-4 border-b border-slate-100 font-semibold">Pratinjau nilai</div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">Penanda</th>
                            <th class="px-4 py-2 font-medium">Keterangan</th>
                            <th class="px-4 py-2 font-medium">Nilai</th>
                            <th class="px-4 py-2 font-medium">Di template</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($preview['labels'] as $key => $label)
                            @php
                                $value = $preview['values'][$key] ?? null;
                                $used = in_array($key, $preview['used'], true);
                            @endphp
                            <tr class="{{ $used ? '' : 'text-slate-400' }}">
                                <td class="px-4 py-2 font-mono text-xs">{{ '${'.$key.'}' }}</td>
                                <td class="px-4 py-2">{{ $label }}</td>
                                <td class="px-4 py-2 break-words">
                                    @if ($value === null || $value === '')
                                        <span class="text-amber-600">kosong</span>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                                <td class="px-4 py-2">{{ $used ? 'dipakai' : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('employees.kgb.draft.generate', [$employee, $record]) }}" class="mb-6">
            @csrf
            <input type="hidden" name="template_id" value="{{ $selected->id }}">
            <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Buat draft DOCX</button>
            <p class="mt-2 text-xs text-slate-500">Draft harus diperiksa dan diperbaiki dulu sebelum dipakai. Setiap pembuatan menghasilkan file baru, draft lama tidak ditimpa.</p>
        </form>
    @endif
@endif

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 font-semibold">Riwayat draft ({{ $history->count() }})</div>
    <ul class="divide-y divide-slate-100 text-sm">
        @forelse ($history as $g)
            <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3">
                <div>
                    <div class="font-medium">{{ $g->generated_at->format('d-m-Y H:i') }}</div>
                    <div class="text-xs text-slate-500">
                        {{ $g->template?->label() ?? '-' }} · {{ number_format($g->size / 1024, 0, ',', '.') }} KB
                        @if ($g->missing) · kosong: {{ implode(', ', $g->missing) }} @endif
                    </div>
                </div>
                <a href="{{ route('employees.kgb.draft.download', [$employee, $record, $g]) }}" class="underline">Unduh</a>
            </li>
        @empty
            <li class="px-6 py-8 text-center text-slate-500">Belum ada draft untuk jadwal ini.</li>
        @endforelse
    </ul>
</div>
@endsection
