@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<x-page-header title="Dashboard" subtitle="Ringkasan monitoring akan ditampilkan pada Hari 30." />

@include('retirement.alert')

<div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">
    Belum ada data. Modul akan ditambahkan bertahap.
</div>
@endsection
