@extends('layouts.app')
@section('title', 'Dokumen - '.$employee->full_name)
@section('content')
@php $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm'; @endphp

<x-page-header title="Dokumen Pegawai" :subtitle="$employee->full_name.' · '.$employee->nip" />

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

<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h3 class="font-semibold mb-4">Unggah dokumen</h3>
    <form method="POST" action="{{ route('employees.documents.store', $employee) }}" enctype="multipart/form-data"
          class="grid gap-4 sm:grid-cols-2">
        @csrf
        <div>
            <label for="category" class="block text-sm font-medium mb-1">Kategori *</label>
            <select id="category" name="category" class="{{ $input }}">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $key => $label)
                    <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="title" class="block text-sm font-medium mb-1">Judul *</label>
            <input id="title" name="title" type="text" value="{{ old('title') }}" class="{{ $input }}">
        </div>
        <div>
            <label for="document_number" class="block text-sm font-medium mb-1">Nomor dokumen</label>
            <input id="document_number" name="document_number" type="text" value="{{ old('document_number') }}" class="{{ $input }}">
        </div>
        <div>
            <label for="document_date" class="block text-sm font-medium mb-1">Tanggal dokumen</label>
            <input id="document_date" name="document_date" type="date" value="{{ old('document_date') }}" class="{{ $input }}">
        </div>
        <div class="sm:col-span-2">
            <label for="description" class="block text-sm font-medium mb-1">Catatan</label>
            <input id="description" name="description" type="text" value="{{ old('description') }}" class="{{ $input }}">
        </div>
        <div class="sm:col-span-2">
            <label for="file" class="block text-sm font-medium mb-1">File * <span class="font-normal text-slate-500">(PDF, DOCX, JPG, PNG; maks. 10 MB)</span></label>
            <input id="file" name="file" type="file" accept=".pdf,.docx,.jpg,.jpeg,.png" class="{{ $input }}">
        </div>
        <div class="sm:col-span-2">
            <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Unggah</button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-slate-100 font-semibold">Dokumen aktif ({{ $active->count() }})</div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-2 font-medium">Kategori</th>
                    <th class="px-4 py-2 font-medium">Judul</th>
                    <th class="px-4 py-2 font-medium">Nomor / tanggal</th>
                    <th class="px-4 py-2 font-medium">File</th>
                    <th class="px-4 py-2 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($active as $doc)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $doc->categoryLabel() }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium break-words">{{ $doc->title }}</div>
                            @if ($doc->description)<div class="text-xs text-slate-500">{{ $doc->description }}</div>@endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ $doc->document_number ?? '-' }}
                            <div class="text-xs text-slate-500">{{ $doc->document_date?->format('d-m-Y') ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="break-all">{{ $doc->original_name }}</div>
                            <div class="text-xs text-slate-500">{{ $doc->humanSize() }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-x-4 gap-y-1">
                                @if ($doc->previewable())
                                    <a href="{{ route('employees.documents.preview', [$employee, $doc]) }}" target="_blank" class="underline">Lihat</a>
                                @endif
                                <a href="{{ route('employees.documents.download', [$employee, $doc]) }}" class="underline">Unduh</a>
                            </div>
                            <details class="mt-1">
                                <summary class="cursor-pointer text-slate-600">Ganti file</summary>
                                <form method="POST" action="{{ route('employees.documents.replace', [$employee, $doc]) }}"
                                      enctype="multipart/form-data" class="mt-2 space-y-2">
                                    @csrf
                                    <input name="file" type="file" accept=".pdf,.docx,.jpg,.jpeg,.png" class="{{ $input }}">
                                    <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs hover:bg-slate-50">Simpan pengganti</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada dokumen. Unggah dokumen pertama di atas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($history->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 font-semibold">Riwayat file yang sudah diganti ({{ $history->count() }})</div>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($history as $doc)
                <li class="px-6 py-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-medium break-words">{{ $doc->title }} · {{ $doc->categoryLabel() }}</div>
                        <div class="text-xs text-slate-500 break-all">{{ $doc->original_name }} · diganti {{ $doc->replaced_at?->format('d-m-Y H:i') }}</div>
                    </div>
                    <a href="{{ route('employees.documents.download', [$employee, $doc]) }}" class="underline">Unduh</a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
@endsection
