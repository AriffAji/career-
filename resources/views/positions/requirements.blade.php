@extends('layouts.app')
@section('title', 'Persyaratan Jabatan')
@section('content')
<x-page-header title="Persyaratan Kenaikan Jabatan" subtitle="Isi sesuai ketentuan yang berlaku." />
<a href="{{ route('positions.index') }}" class="inline-block mb-4 text-sm underline">&larr; Kembali</a>
@if ($errors->any()) <p class="mb-3 text-sm text-red-600">{{ $errors->first() }}</p> @endif
<form method="POST" action="{{ route('jabatan.requirements.store') }}" class="flex gap-2 mb-4">
    @csrf
    <input name="name" placeholder="Nama persyaratan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 text-sm">Tambah</button>
</form>
@foreach ($items as $item)
    <form method="POST" action="{{ route('jabatan.requirements.toggle', $item) }}" class="flex justify-between py-2 text-sm border-b">
        @csrf
        <span>{{ $item->name }} {{ $item->is_active ? '' : '(nonaktif)' }}</span>
        <button class="underline">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
    </form>
@endforeach
@endsection
