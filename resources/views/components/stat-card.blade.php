@props(['label', 'value', 'hint' => null])
<div class="rounded-xl border border-slate-200 bg-white p-4">
    <div class="text-xs text-slate-500">{{ $label }}</div>
    <div class="mt-1 text-lg font-semibold text-slate-800">{{ $value }}</div>
    @if ($hint)
        <div class="mt-0.5 text-xs text-slate-500">{{ $hint }}</div>
    @endif
</div>
