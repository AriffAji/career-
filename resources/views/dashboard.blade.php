@extends('layouts.app')
@section('title', 'Dashboard')
@include('retirement.alert')
@section('content')
<x-page-header title="Dashboard" subtitle="Ringkasan monitoring akan ditampilkan pada Hari 30." />
<div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">
    Belum ada data. Modul akan ditambahkan bertahap.
</div>
@endsection
