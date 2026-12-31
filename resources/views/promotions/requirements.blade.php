@extends('layouts.app')
@section('title', 'Persyaratan Kenaikan Pangkat')
@section('content')
<x-page-header title="Persyaratan Kenaikan Pangkat" subtitle="Isi sesuai ketentuan yang berlaku." />
<a href="{{ route('promotions.index') }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali</a>
@if (session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
@endif

<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <form method="POST" action="{{ route('promotions.requirements.store') }}" class="flex gap-2 mb-4">
        @csrf
        <input name="name" placeholder="Nama persyaratan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">Tambah</button>
    </form>
    <ul class="divide-y divide-slate-100 text-sm">
        @forelse ($items as $item)
            <li class="py-2 flex justify-between gap-3">
                <span class="{{ $item->is_active ? '' : 'text-slate-400' }}">{{ $item->name }} {{ $item->is_active ? '' : '(nonaktif)' }}</span>
                <form method="POST" action="{{ route('promotions.requirements.toggle', $item) }}">@csrf
                    <button class="underline">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
            </li>
        @empty
            <li class="py-6 text-center text-slate-500">Belum ada persyaratan.</li>
        @endforelse
    </ul>
</div>
@endsection
