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

<div class="bg-white rounded-xl border border-slate-200 p-6 mt-4 text-sm">
    <h3 class="font-semibold mb-2">Pengurusan kenaikan jabatan</h3>
    @if ($errors->any()) <p class="mb-2 text-red-600">{{ $errors->first() }}</p> @endif
    @foreach (\App\Models\FunctionalPositionRecord::where('employee_id', $employee->id)->latest('id')->get() as $r)
        <a class="block underline py-1" href="{{ route('employees.jabatan.show', [$employee, $r]) }}">{{ $r->new_position_name }} · {{ $r->status->label() }}</a>
    @endforeach
    <form method="POST" action="{{ route('employees.jabatan.store', $employee) }}" class="flex flex-wrap gap-2 mt-3">
        @csrf
        <input name="new_position_name" placeholder="Jabatan baru" class="rounded-lg border border-slate-300 px-3 py-2">
        <input name="new_position_level" placeholder="Jenjang baru" class="rounded-lg border border-slate-300 px-3 py-2">
        <button class="bg-slate-800 text-white rounded-lg px-4 py-2">Buat pengurusan</button>
    </form>
    <a class="inline-block mt-3 underline" href="{{ route('jabatan.requirements.index') }}">Atur persyaratan</a>
</div>
@endsection
