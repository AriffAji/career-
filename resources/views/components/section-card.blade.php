@props(['title'])
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <h3 class="font-semibold px-6 pt-5 pb-3">{{ $title }}</h3>
    {{ $slot }}
</div>
