@extends('layouts.app')
@section('title', 'Ubah Password')
@section('content')
<x-page-header title="Ubah Password" />
<form method="POST" action="{{ route('account.password.update') }}"
      class="bg-white rounded-xl border border-slate-200 p-6 max-w-lg space-y-4">
    @csrf @method('PUT')
    @foreach ([['current_password','Password saat ini'],['password','Password baru'],['password_confirmation','Konfirmasi password baru']] as [$name,$label])
        <div>
            <label class="block text-sm font-medium mb-1">{{ $label }}</label>
            <input type="password" name="{{ $name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @error($name) <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
    @endforeach
    <button class="bg-slate-800 text-white rounded-lg px-5 py-2 font-medium">Simpan</button>
</form>
@endsection
