@extends('layouts.app')
@section('title', 'KGB - '.$employee->full_name)
@section('content')
@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $basisLabels = [
        'tmt_pns' => 'dihitung dari TMT PNS',
        'kgb_sebelumnya' => 'dihitung dari TMT KGB terakhir',
        'penundaan' => 'mengikuti TMT hasil penundaan',
        'jadwal_berjalan' => 'jadwal yang sedang berjalan',
        'manual' => 'dicatat manual dari daftar',
    ];
@endphp

<x-page-header title="KGB Pegawai" :subtitle="$employee->full_name.' · '.$employee->nip" />

<a href="{{ route('employees.show', $employee) }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke profil</a>

@if (session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $message) <li>{{ $message }}</li> @endforeach
        </ul>
    </div>
@endif

{{-- Jadwal berikutnya --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h3 class="font-semibold mb-2">Jadwal KGB berikutnya</h3>
    @if ($result->needsVerification)
        <div class="rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
            <div class="font-medium">Perlu verifikasi manual</div>
            <div>{{ $result->reason }}</div>
            @if ($result->date)
                <div class="mt-1 text-amber-700">Hitungan mentah dari TMT PNS: {{ $fmt($result->date) }} (belum bisa dipercaya).</div>
            @endif
        </div>
    @else
        <div class="text-2xl font-semibold text-slate-800">{{ $fmt($result->date) }}</div>
        <p class="text-sm text-slate-500 mt-1">
            {{ ucfirst($basisLabels[$result->basis] ?? '') }} · siklus {{ $result->cycleYears }} tahun
            @if ($result->reason) · {{ $result->reason }} @endif
        </p>
        @if ($result->overdue)
            <p class="mt-2 text-sm text-amber-700">Tanggal ini sudah lewat dan belum terealisasi (keterlambatan administrasi).</p>
        @endif
        @if (! $result->openRecord)
            <form method="POST" action="{{ route('employees.kgb.ensure', $employee) }}" class="mt-3">
                @csrf
                <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Buat catatan jadwal</button>
            </form>
        @endif
    @endif
</div>

@if (! $result->openRecord && $employee->employment_type !== 'PPPK')
    <div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
        <h3 class="font-semibold mb-1">Catat jadwal KGB berikutnya</h3>
        <p class="text-sm text-slate-500 mb-4">Untuk jadwal yang sudah Anda ketahui. Dicatat sebagai jadwal manual dan belum dianggap terealisasi.</p>
        <form method="POST" action="{{ route('employees.kgb.schedule.store', $employee) }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            <div>
                <label for="planned_tmt" class="block text-sm font-medium mb-1">Tanggal jadwal KGB *</label>
                <input id="planned_tmt" type="date" name="planned_tmt" value="{{ old('planned_tmt') }}" class="{{ $input }}">
            </div>
            <div>
                <label for="note" class="block text-sm font-medium mb-1">Catatan</label>
                <input id="note" type="text" name="note" value="{{ old('note') }}" class="{{ $input }}">
            </div>
            <label class="sm:col-span-2 flex items-center gap-2 text-sm">
                <input type="checkbox" name="verified" value="1" @checked(old('verified'))>
                Sudah saya periksa (tandai terverifikasi)
            </label>
            <div class="sm:col-span-2">
                <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Simpan jadwal</button>
            </div>
        </form>
    </div>
@endif

{{-- Daftar catatan KGB --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-slate-100 font-semibold">Catatan KGB ({{ $records->count() }})</div>

    @forelse ($records as $record)
        <div class="px-6 py-4 border-b border-slate-100 last:border-b-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="font-medium">Jadwal {{ $fmt($record->planned_tmt) }}</div>
                    <div class="text-xs text-slate-500">
                        {{ $basisLabels[$record->basis_type] ?? $record->basis_type }} · TMT efektif: {{ $fmt($record->effective_tmt) }}
                    </div>
                </div>
                  <div class="flex items-center gap-2">
                    @if ($record->verified_at)
                        <span class="inline-flex rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-emerald-200">Terverifikasi</span>
                    @endif
                    <span class="inline-flex rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ring-slate-200">
                        {{ $record->status->label() }}
                    </span>
                </div>
            </div>

             @if ($record->notes)
                <p class="mt-2 text-xs text-slate-500">{{ $record->notes }}</p>
            @endif

            @if ($record->postponements->isNotEmpty())
                <div class="mt-3 text-sm">
                    <div class="font-medium text-slate-700">Riwayat penundaan</div>
                    <ul class="mt-1 space-y-2">
                        @foreach ($record->postponements as $p)
                            <li class="rounded-lg bg-slate-50 px-3 py-2">
                                <div>Ditunda ke <strong>{{ $fmt($p->postponed_tmt) }}</strong> ({{ $p->duration_months ?? '-' }} bulan dari {{ $fmt($p->original_tmt) }})</div>
                                <div class="text-xs text-slate-500">
                                    Keputusan {{ $p->decision_number ?? 'tanpa nomor' }} · tanggal keputusan {{ $fmt($p->decision_date) }}
                                    @if ($p->reason) · {{ $p->reason }} @endif
                                </div>
                                @if ($p->document)
                                    <a href="{{ route('employees.documents.download', [$employee, $p->document]) }}" class="text-xs underline">Unduh dokumen penundaan</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($record->statusHistories->isNotEmpty())
                <details class="mt-2 text-sm">
                    <summary class="cursor-pointer text-slate-600">Riwayat status</summary>
                    <ul class="mt-1 space-y-1 text-xs text-slate-600">
                        @foreach ($record->statusHistories as $h)
                            <li>{{ $h->changed_at->format('d-m-Y H:i') }} · {{ $h->from_status ?? 'baru' }} → {{ $h->to_status }} @if ($h->note) · {{ $h->note }} @endif</li>
                        @endforeach
                    </ul>
                </details>
            @endif

             @if ($record->status->value !== 'dibatalkan')
                <a href="{{ route('employees.kgb.draft', [$employee, $record]) }}" class="mt-3 inline-block text-sm underline">Draft SK KGB</a>
            @endif

            @if ($blocked[$record->id] === null)
                <details class="mt-3">
                    <summary class="cursor-pointer text-sm font-medium text-slate-700">Catat penundaan</summary>
                    <form method="POST" action="{{ route('employees.kgb.postpone', [$employee, $record]) }}" enctype="multipart/form-data"
                          class="mt-3 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium mb-1">TMT hasil penundaan *</label>
                            <input type="date" name="postponed_tmt" value="{{ old('postponed_tmt') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Tanggal keputusan penundaan *</label>
                            <input type="date" name="decision_date" value="{{ old('decision_date') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Nomor dokumen / keputusan</label>
                            <input type="text" name="decision_number" value="{{ old('decision_number') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Alasan</label>
                            <input type="text" name="reason" value="{{ old('reason') }}" class="{{ $input }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium mb-1">Catatan administrator</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" class="{{ $input }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium mb-1">Dokumen pendukung <span class="font-normal text-slate-500">(PDF, DOCX, JPG, PNG; maks. 10 MB)</span></label>
                            <input type="file" name="file" accept=".pdf,.docx,.jpg,.jpeg,.png" class="{{ $input }}">
                        </div>
                        <div class="sm:col-span-2">
                            <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Simpan penundaan</button>
                        </div>
                    </form>
                </details>
            @elseif (! in_array($record->status->value, ['selesai', 'dibatalkan'], true))
                <p class="mt-2 text-xs text-slate-500">{{ $blocked[$record->id] }}</p>
            @endif
        </div>
    @empty
        <div class="px-6 py-10 text-center text-slate-500">Belum ada catatan KGB untuk pegawai ini.</div>
    @endforelse
</div>
@endsection
