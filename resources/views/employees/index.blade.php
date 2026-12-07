@extends('layouts.app')
@section('title', 'Data Pegawai')
@section('content')
<x-page-header title="Data Pegawai" subtitle="Daftar pegawai hasil impor dan input manual." />

<div class="mb-4 flex justify-end gap-2">
    <a href="{{ route('imports.index') }}"
       class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Impor Excel</a>
    <a href="{{ route('employees.create') }}"
       class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">+ Tambah Pegawai</a>
</div>

<form method="GET" action="{{ route('employees.index') }}"
      class="bg-white rounded-xl border border-slate-200 p-4 mb-4 space-y-3">
    <div class="grid gap-3 grid-cols-1 md:grid-cols-4">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari NIP atau nama"
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-1">

        <select name="unit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua unit kerja</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(($filters['unit'] ?? null) == $unit->id)>{{ $unit->name }}</option>
            @endforeach
        </select>

        <select name="department" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua jurusan</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected(($filters['department'] ?? null) == $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex gap-2">
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium">Terapkan</button>
        <a href="{{ route('employees.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Reset</a>
    </div>
    @if ($errors->any())
        <p class="text-sm text-red-600">{{ $errors->first() }}</p>
    @endif
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">NIP</th>
                    <th class="px-4 py-3 font-medium">Nama</th>
                    <th class="px-4 py-3 font-medium">Pangkat / Gol.</th>
                    <th class="px-4 py-3 font-medium">Jabatan</th>
                    <th class="px-4 py-3 font-medium">Unit / Jurusan</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($employees as $employee)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">{{ $employee->nip }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('employees.show', $employee) }}" class="font-medium text-slate-800 hover:underline">
                                {{ $employee->full_name }}
                            </a>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $employee->rank_name ?? '-' }} {{ $employee->grade ? '('.$employee->grade.')' : '' }}</td>
                        <td class="px-4 py-3">{{ $employee->position_name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            {{ $employee->organizationalUnit?->name ?? '-' }}
                            <div class="text-xs text-slate-500">{{ $employee->department?->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3"><x-status-badge :status="$employee->employment_status" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                            Tidak ada pegawai yang sesuai. Ubah kata kunci atau filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($employees->total() > 0)
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-600">
                Menampilkan {{ $employees->firstItem() }}–{{ $employees->lastItem() }} dari {{ $employees->total() }} pegawai
            </p>
            {{ $employees->links() }}
        </div>
    @endif
</div>
@endsection
