@extends('layouts.app')
@section('title', 'Mapping Kolom')
@section('content')
<x-page-header title="Mapping Kolom" subtitle="Langkah 2 dari 3: pasangkan kolom Excel dengan kolom database." />

<p class="text-sm text-slate-600 mb-4">
    File: <strong>{{ $batch->file_name }}</strong> · baris header: {{ $batch->header_row }} · sekitar {{ $total }} baris data
</p>

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
        @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
    </div>
@endif

<form method="POST" action="{{ route('imports.mapping.save', $batch) }}">
    @csrf
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-4">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-6 py-2 font-medium w-1/3">Kolom database</th>
                    <th class="px-6 py-2 font-medium">Kolom Excel</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($fields as $key => $field)
                    <tr>
                        <td class="px-6 py-2">
                            {{ $field['label'] }}
                            @if ($field['required']) <span class="text-red-600">*</span> @endif
                        </td>
                        <td class="px-6 py-2">
                            <select name="mapping[{{ $key }}]" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— tidak dipetakan —</option>
                                @foreach ($options as $index => $label)
                                    <option value="{{ $index }}"
                                        @selected((string) old("mapping.$key", $mapping[$key] ?? '') === (string) $index)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="text-xs text-slate-500 mb-4">
        Pilihan terisi otomatis jika nama kolom Excel dikenali. Periksa semuanya dan ubah bila perlu.
        Satu kolom Excel hanya boleh dipakai sekali.
    </p>

    <div class="flex gap-2">
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Simpan mapping dan lihat preview</button>
        <a href="{{ route('imports.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-sm hover:bg-slate-50">Kembali</a>
    </div>
</form>

<form method="POST" action="{{ route('imports.cancel', $batch) }}" class="mt-4"
      onsubmit="return confirm('Batalkan impor ini? File yang diunggah akan dihapus.')">
    @csrf
    <button class="text-sm text-red-600 hover:underline">Batalkan impor</button>
</form>
@endsection
