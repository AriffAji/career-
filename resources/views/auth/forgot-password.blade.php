@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <p class="text-sm text-slate-600">Masukkan email administrator untuk menerima tautan reset password.</p>
    <input type="email" name="email" value="{{ old('email') }}" required
           class="w-full rounded-lg border border-slate-300 px-3 py-2">
    @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    <button class="w-full bg-slate-800 text-white rounded-lg py-2.5 font-medium">Kirim Tautan</button>
    <a href="{{ route('login') }}" class="block text-center text-sm text-slate-600 hover:underline">Kembali ke login</a>
</form>
@endsection
