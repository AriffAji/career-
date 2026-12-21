@props(['event'])
@php
    $cat = \App\Models\EmployeeCareerEvent::CATEGORIES[$event->category]
        ?? ['label' => $event->category, 'dot' => 'bg-slate-400', 'badge' => 'bg-slate-100 text-slate-700 ring-slate-200'];
    $sourceUrl = $event->sourceUrl();
@endphp
<li class="relative ml-6 pb-5" x-data="{ open: false }">
    <span class="absolute -left-[30px] top-4 h-3 w-3 rounded-full ring-4 ring-slate-100 {{ $cat['dot'] }}"></span>

    <div class="rounded-xl border border-slate-200 bg-white">
        <button type="button" @click="open = !open" class="flex w-full items-start justify-between gap-3 px-4 py-3 text-left">
            <div class="min-w-0">
                <div class="text-xs text-slate-500">{{ $event->displayDate() }}</div>
                <div class="font-medium text-slate-800 break-words">{{ $event->title }}</div>
                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $cat['badge'] }}">{{ $cat['label'] }}</span>
            </div>
            <span class="shrink-0 text-sm text-slate-400" x-text="open ? 'Tutup' : 'Detail'">Detail</span>
        </button>

        <div x-show="open" x-cloak class="space-y-3 border-t border-slate-100 px-4 py-3 text-sm">
            @if (! empty($event->detail))
                <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2">
                    @foreach ($event->detail as $label => $value)
                        <div>
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="font-medium break-words">{{ is_scalar($value) ? $value : json_encode($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            @if ($event->description)
                <p class="text-slate-600">{{ $event->description }}</p>
            @endif
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('employees.timeline.event', [$event->employee_id, $event->id]) }}"
                   class="inline-block text-slate-700 underline">Halaman detail</a>
                @if ($sourceUrl)
                    <a href="{{ $sourceUrl }}" class="inline-block text-slate-700 underline">Lihat data asal</a>
                @endif
            </div>
        </div>
    </div>
</li>
