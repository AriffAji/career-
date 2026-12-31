@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<x-page-header title="Dashboard" subtitle="Ringkasan bulan berjalan." />

@include('retirement.alert')
@include('dashboard.summary')
@endsection
