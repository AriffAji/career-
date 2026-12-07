@props(['status'])
@php
    $styles = [
        'aktif' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'pensiun' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'nonaktif' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $label = \App\Models\Employee::STATUSES[$status] ?? ucfirst($status);
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $styles[$status] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
    {{ $label }}
</span>
