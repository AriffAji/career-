@extends('layouts.app')
@section('title', 'Preview Impor')
@section('content')
<x-page-header title="Preview Impor" subtitle="Langkah 3 dari 3: periksa isi file sebelum divalidasi." />
@error('file')
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $message }}</div>
@enderror

<p class="text-sm text-slate-600 mb-1">
    File: <strong>{{ $batch->file_name }}</strong> · sekitar {{ $total }} baris data · menampilkan {{ count($rows) }} baris pertama
</p>
<p class="text-xs text-slate-500 mb-4">
    Sel <span class="bg-red-100 text-red-700 px-1 rounded">merah</span> berarti NIP bukan 18 digit atau tanggal tidak terbaca.
    Kolom yang tidak dipetakan tidak ditampilkan.
</p>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-4">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-2 font-medium">Baris</th>
                    @foreach ($columns as $key)
                        <th class="px-4 py-2 font-medium whitespace-nowrap">{{ $fields[$key]['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr>
                        <td class="px-4 py-2 text-slate-500">{{ $row['row_number'] }}</td>
                        @foreach ($columns as $key)
                            @php $cell = $row['cells'][$key] ?? ['value' => '', 'ok' => true]; @endphp
                            <td class="px-4 py-2 whitespace-nowrap {{ $cell['ok'] ? '' : 'bg-red-100 text-red-700' }}"
                                @unless ($cell['ok']) title="Format tidak valid" @endunless>
                                {{ $cell['value'] !== '' ? $cell['value'] : '-' }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 1 }}" class="px-4 py-10 text-center text-slate-500">
                        Tidak ada baris data di bawah baris header.
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="flex flex-wrap gap-2 items-center">
    <a href="{{ route('imports.mapping', $batch) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Ubah mapping</a>
    <form method="POST" action="{{ route('imports.validate', $batch) }}">
        @csrf
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">
            Validasi seluruh file
        </button>
    </form>
    <form method="POST" action="{{ route('imports.cancel', $batch) }}"
          onsubmit="return confirm('Batalkan impor ini? File yang diunggah akan dihapus.')">
        @csrf
        <button class="text-sm text-red-600 hover:underline px-2">Batalkan impor</button>
    </form>
</div>
@endsection
