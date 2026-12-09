@extends('layouts.app')
@section('title', 'Impor Excel')
@section('content')
<x-page-header title="Impor Data Pegawai" subtitle="Langkah 1 dari 3: unggah file, petakan kolom, periksa preview." />

@if ($pendingFlags > 0)
    <a href="{{ route('flags.index') }}"
       class="mb-4 inline-block rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-2">
        {{ $pendingFlags }} perubahan data perlu ditinjau &rarr;
    </a>
@endif

<a href="{{ route('employees.index') }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke daftar pegawai</a>

<form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data"
      class="bg-white rounded-xl border border-slate-200 p-6 mb-6 space-y-4 max-w-2xl">
    @csrf
    <div>
        <label for="file" class="block text-sm font-medium mb-1">File Excel (.xlsx, .xls, .csv)</label>
        <input id="file" type="file" name="file" accept=".xlsx,.xls,.csv" required
               class="block w-full text-sm border border-slate-300 rounded-lg p-2">
        @error('file') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="header_row" class="block text-sm font-medium mb-1">Baris header (judul kolom)</label>
        <input id="header_row" type="number" name="header_row" min="1" max="50" value="{{ old('header_row', 1) }}"
               class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error('header_row') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        <p class="text-xs text-slate-500 mt-1">Isi lebih dari 1 jika di atas tabel ada judul atau keterangan.</p>
    </div>
    <p class="text-xs text-slate-500">
        Tahap ini hanya membaca file. Belum ada data pegawai yang disimpan atau diubah.
        Tips: jadikan kolom NIP berformat <strong>Text</strong> di Excel agar 18 digitnya tidak rusak.
    </p>
    <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Unggah dan lanjut</button>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <h3 class="font-semibold px-6 pt-5 pb-3">Riwayat impor terakhir</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-6 py-2 font-medium">Waktu</th>
                    <th class="px-6 py-2 font-medium">File</th>
                    <th class="px-6 py-2 font-medium">Baris data</th>
                    <th class="px-6 py-2 font-medium">Status</th>
                    <th class="px-6 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($batches as $item)
                    <tr>
                        <td class="px-6 py-2 whitespace-nowrap">{{ $item->created_at->format('d-m-Y H:i') }}</td>
                        <td class="px-6 py-2">{{ $item->file_name }}</td>
                        <td class="px-6 py-2">{{ $item->total_rows }}</td>
                        <td class="px-6 py-2">{{ $item->status }}</td>
                        <td class="px-6 py-2 text-right">
                            @if ($item->isOpen())
                                <a href="{{ route('imports.mapping', $item) }}" class="text-slate-700 hover:underline">Lanjutkan</a>
                            @elseif ($item->status === 'tersinkron')
                                <a href="{{ route('imports.result', $item) }}" class="text-slate-700 hover:underline">Lihat hasil</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada impor.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
