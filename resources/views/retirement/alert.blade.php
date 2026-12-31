@inject('retirement', \App\Services\RetirementService::class)
@php $due = $retirement->all()->filter(fn ($r) => ! $r['ended'] && $retirement->isDue($r['date']))->count(); @endphp
@if ($due)
    <a href="{{ route('retirement.index', ['due' => 1]) }}" class="block mb-4 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
        {{ $due }} pegawai mendekati pensiun atau akhir kontrak.
    </a>
@endif
