@extends('layouts.app')
@section('title', 'Kenaikan Jabatan')
@section('content')
<x-page-header title="Monitoring Jabatan" subtitle="Data jabatan saat ini, tanpa kesimpulan kelayakan." />
<a href="{{ route('positions.needs') }}" class="inline-block mb-4 text-sm underline">Atur kebutuhan formasi</a>

<form method="GET" class="flex flex-wrap gap-2 mb-4">
    <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, NIP, atau jabatan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <select name="department" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <option value="">Semua jurusan</option>
        @foreach ($departments as $d)
            <option value="{{ $d->id }}" @selected(($filters['department'] ?? '') == $d->id)>{{ $d->name }}</option>
        @endforeach
    </select>
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 text-sm">Terapkan</button>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left">
            <tr><th class="px-4 py-3">Pegawai</th><th class="px-4 py-3">Jurusan</th><th class="px-4 py-3">Jabatan</th><th class="px-4 py-3">Jenjang</th><th class="px-4 py-3">TMT jabatan</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($employees as $e)
                @php $last = $e->positionHistories->filter(fn ($h) => $h->effective_tmt->lte(now()))->sortByDesc('effective_tmt')->first(); @endphp
                <tr>
                    <td class="px-4 py-3"><a class="underline" href="{{ route('employees.position.show', $e) }}">{{ $e->full_name }}</a><div class="text-xs text-slate-500">{{ $e->nip }}</div></td>
                    <td class="px-4 py-3">{{ $e->department?->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $e->position_name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $e->position_level ?: '-' }}</td>
                    <td class="px-4 py-3">{{ $last?->effective_tmt->format('d-m-Y') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $employees->links() }}</div>
@endsection
