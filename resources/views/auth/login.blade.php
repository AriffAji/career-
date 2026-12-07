@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<form method="POST" action="{{ route('login.store') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus
               class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-slate-500 focus:outline-none">
        @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
        <input type="password" name="password" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-slate-500 focus:outline-none">
        @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="flex items-center justify-between text-sm">
        <label class="flex items-center gap-2 text-slate-600">
            <input type="checkbox" name="remember" class="rounded"> Ingat saya
        </label>
        <a href="{{ route('password.request') }}" class="text-slate-700 hover:underline">Lupa password?</a>
    </div>
    <button class="w-full bg-slate-800 hover:bg-slate-900 text-white rounded-lg py-2.5 font-medium">Masuk</button>
</form>
@endsection
