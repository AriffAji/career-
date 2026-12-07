@props(['title', 'subtitle' => null])
<div class="mb-6">
    <h2 class="text-xl font-semibold text-slate-800">{{ $title }}</h2>
    @if ($subtitle) <p class="text-sm text-slate-500">{{ $subtitle }}</p> @endif
</div>
