@extends('layouts.app')
@section('title', 'Riwayat Jabatan')
@section('content')
<x-page-header title="Riwayat Jabatan" :subtitle="$employee->full_name.' · '.$employee->nip" />
<a href="{{ route('positions.index') }}" class="inline-block mb-4 text-sm underline">&larr; Kembali</a>
<div class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100 text-sm">
    @forelse ($histories as $h)
        <div class="px-6 py-3">
            <div class="font-medium">{{ $h->position_name }} {{ $h->position_level ? '('.$h->position_level.')' : '' }}</div>
            <div class="text-slate-500">TMT {{ $h->effective_tmt->format('d-m-Y') }} · {{ $h->origin }}</div>
        </div>
    @empty
        <p class="px-6 py-8 text-center text-slate-500">Belum ada riwayat jabatan.</p>
    @endforelse
</div>
@endsection
