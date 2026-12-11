@extends('layouts.app')
@section('title', 'Tambah Pegawai')
@section('content')
<x-page-header title="Tambah Pegawai" subtitle="Hanya NIP dan nama yang wajib. Lengkapi data lain jika tersedia." />

<a href="{{ route('employees.index') }}" class="inline-block mb-4 text-sm text-slate-600 hover:underline">&larr; Kembali ke daftar</a>

@php
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $sections = [
        'Identitas' => [
            ['nip', 'NIP *', 'text'],
            ['full_name', 'Nama lengkap *', 'text'],
            ['birth_place', 'Tempat lahir', 'text'],
            ['birth_date', 'Tanggal lahir', 'date'],
        ],
        'Kepegawaian' => [
            ['cpns_tmt', 'TMT CPNS', 'date'],
            ['pns_tmt', 'TMT PNS (kosongkan untuk PPPK)', 'date'],
            ['rank_name', 'Pangkat', 'text'],
            ['grade', 'Golongan ruang (contoh: III/a)', 'text'],
            ['rank_tmt', 'TMT pangkat', 'date'],
            ['service_years', 'Masa kerja golongan (tahun)', 'number'],
            ['service_months', 'Masa kerja golongan (bulan)', 'number'],
        ],
        'Jabatan dan pensiun' => [
            ['position_name', 'Jabatan', 'text'],
            ['position_level', 'Jenjang jabatan', 'text'],
            ['retirement_date', 'Tanggal pensiun / akhir kontrak (jika tersedia)', 'date'],
        ],
    ];
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
        Data belum bisa disimpan. Periksa kolom yang ditandai.
    </div>
@endif

<form method="POST" action="{{ route('employees.store') }}" class="space-y-6">
    @csrf

    @foreach ($sections as $title => $fields)
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="font-semibold mb-4">{{ $title }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($fields as [$name, $label, $type])
                    <div>
                        <label for="{{ $name }}" class="block text-sm font-medium mb-1">{{ $label }}</label>
                        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}"
                               @if ($name === 'nip') inputmode="numeric" maxlength="30" autofocus @endif
                               class="{{ $input }} @error($name) border-red-400 @enderror">
                        @error($name) <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="font-semibold mb-4">Unit, jenis, dan status</h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="organizational_unit_id" class="block text-sm font-medium mb-1">Unit kerja</label>
                <select id="organizational_unit_id" name="organizational_unit_id" class="{{ $input }}">
                    <option value="">-</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('organizational_unit_id') == $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
                @error('organizational_unit_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="department_id" class="block text-sm font-medium mb-1">Jurusan / penempatan</label>
                <select id="department_id" name="department_id" class="{{ $input }}">
                    <option value="">-</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                @error('department_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="gender" class="block text-sm font-medium mb-1">Jenis kelamin</label>
                <select id="gender" name="gender" class="{{ $input }}">
                    <option value="">-</option>
                    @foreach ($genders as $value => $label)
                        <option value="{{ $value }}" @selected(old('gender') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('gender') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="employment_type" class="block text-sm font-medium mb-1">Jenis pegawai</label>
                <select id="employment_type" name="employment_type" class="{{ $input }}">
                    <option value="">-</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('employment_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('employment_type') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="employment_status" class="block text-sm font-medium mb-1">Status (aktif/pensiun)</label>
                <select id="employment_status" name="employment_status" class="{{ $input }}">
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('employment_status', 'aktif') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('employment_status') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="flex gap-2">
        <button class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-5 py-2 text-sm font-medium">Simpan</button>
        <a href="{{ route('employees.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-sm hover:bg-slate-50">Batal</a>
    </div>
</form>
@endsection
