@extends('layouts.guest')
@section('title', 'Reset Password')
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="email" name="email" value="{{ old('email', $email) }}" required
           class="w-full rounded-lg border border-slate-300 px-3 py-2">
    <input type="password" name="password" placeholder="Password baru" required
           class="w-full rounded-lg border border-slate-300 px-3 py-2">
    <input type="password" name="password_confirmation" placeholder="Konfirmasi password" required
           class="w-full rounded-lg border border-slate-300 px-3 py-2">
    @foreach ($errors->all() as $error) <p class="text-sm text-red-600">{{ $error }}</p> @endforeach
    <button class="w-full bg-slate-800 text-white rounded-lg py-2.5 font-medium">Reset Password</button>
</form>
@endsection
