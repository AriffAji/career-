@extends('layouts.app')
@section('title', 'Kebutuhan Formasi')
@section('content')
@php $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm'; @endphp
<x-page-header title="Kebutuhan Formasi" subtitle="Isi sesuai formasi resmi instansi. Simpan jurusan, jabatan, dan jenjang yang sama untuk memperbarui." />
<a href="{{ route('positions.index') }}" class="inline-block mb-4 text-sm underline">&larr; Kembali</a>
@if (session('status')) <p class="mb-3 text-sm text-emerald-700">{{ session('status') }}</p> @endif
@if ($errors->any()) <p class="mb-3 text-sm text-red-600">{{ $errors->first() }}</p> @endif

<form method="POST" action="{{ route('positions.needs.store') }}" class="flex flex-wrap gap-2 mb-4">
    @csrf
    <select name="department_id" class="{{ $input }}">
        <option value="">Jurusan</option>
        @foreach ($departments as $d) <option value="{{ $d->id }}">{{ $d->name }}</option> @endforeach
    </select>
    <input name="position_name" placeholder="Nama jabatan" class="{{ $input }}">
    <input name="position_level" placeholder="Jenjang (opsional)" class="{{ $input }}">
    <input name="required_count" type="number" min="0" placeholder="Kebutuhan" class="{{ $input }}">
    <input name="notes" placeholder="Catatan" class="{{ $input }}">
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 text-sm">Simpan</button>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left">
            <tr><th class="px-4 py-3">Jurusan</th><th class="px-4 py-3">Jabatan</th><th class="px-4 py-3">Kebutuhan</th><th class="px-4 py-3">Terisi</th><th class="px-4 py-3">Selisih</th><th></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($needs as $n)
                @php $filled = $n->filledCount(); @endphp
                <tr>
                    <td class="px-4 py-3">{{ $n->department->name }}</td>
                    <td class="px-4 py-3">{{ $n->position_name }} {{ $n->position_level }}<div class="text-xs text-slate-500">{{ $n->notes }}</div></td>
                    <td class="px-4 py-3">{{ $n->required_count }}</td>
                    <td class="px-4 py-3">{{ $filled }}</td>
                    <td class="px-4 py-3">{{ $n->required_count - $filled }}</td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('positions.needs.destroy', $n) }}" onsubmit="return confirm('Hapus data formasi ini?')">
                            @csrf @method('DELETE') <button class="underline text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data formasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
