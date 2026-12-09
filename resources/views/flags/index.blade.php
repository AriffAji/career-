@extends('layouts.app')
@section('title', 'Perubahan Data')
@section('content')
@php
    $fmt = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)
        ? date('d-m-Y', strtotime($v)) : (($v === null || $v === '') ? '—' : $v);
@endphp

<x-page-header title="Perubahan Data dari Impor" subtitle="Perubahan yang memengaruhi perhitungan. Riwayat pangkat tidak ditimpa otomatis." />

<div class="flex gap-2 mb-4 text-sm">
    <a href="{{ route('flags.index') }}"
       class="rounded-lg px-3 py-1.5 border {{ $status === 'menunggu' ? 'border-slate-800 bg-white' : 'border-slate-200' }}">
        Menunggu ({{ $pendingCount }})
    </a>
    <a href="{{ route('flags.index', ['status' => 'ditinjau']) }}"
       class="rounded-lg px-3 py-1.5 border {{ $status === 'ditinjau' ? 'border-slate-800 bg-white' : 'border-slate-200' }}">
        Sudah ditinjau
    </a>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-2 font-medium">Pegawai</th>
                    <th class="px-4 py-2 font-medium">Kolom</th>
                    <th class="px-4 py-2 font-medium">Perubahan</th>
                    <th class="px-4 py-2 font-medium">Sumber impor</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($flags as $flag)
                    <tr>
                        <td class="px-4 py-2">
                            <a href="{{ route('employees.show', $flag->employee) }}" class="font-medium hover:underline">{{ $flag->employee->full_name }}</a>
                            <div class="text-xs text-slate-500 font-mono">{{ $flag->employee->nip }}</div>
                        </td>
                        <td class="px-4 py-2">{{ $fields[$flag->field_name]['label'] ?? $flag->field_name }}</td>
                        <td class="px-4 py-2">
                            <span class="text-slate-500">{{ $fmt($flag->old_value) }}</span> &rarr; <strong>{{ $fmt($flag->new_value) }}</strong>
                        </td>
                        <td class="px-4 py-2 text-xs text-slate-500">{{ $flag->batch->file_name }}<br>{{ $flag->created_at->format('d-m-Y H:i') }}</td>
                        <td class="px-4 py-2 text-right">
                            @if ($flag->status === 'menunggu')
                                <form method="POST" action="{{ route('flags.review', $flag) }}">
                                    @csrf
                                    <button class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Tandai ditinjau</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada perubahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($flags->hasPages())
        <div class="border-t border-slate-200 px-4 py-3">{{ $flags->links() }}</div>
    @endif
</div>
@endsection
