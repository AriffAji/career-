@inject('dashboard', \App\Services\DashboardSummaryService::class)
@php $data = $dashboard->summary(); @endphp

<div class="grid gap-3 grid-cols-2 lg:grid-cols-3 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Total pegawai</div>
        <div class="text-2xl font-semibold">{{ $data['total'] }}</div>
        <div class="text-xs text-slate-500">{{ $data['active'] }} aktif</div>
    </div>
    @foreach ($data['groups'] as $label => $rows)
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">{{ $label }} bulan ini</div>
            <div class="text-2xl font-semibold">{{ $rows->count() }}</div>
            <div class="text-xs text-slate-500">{{ $rows->where('done', true)->count() }} selesai</div>
        </div>
    @endforeach
</div>

<div class="grid gap-4 lg:grid-cols-2">
    @foreach ($data['groups'] as $label => $rows)
        <div class="bg-white rounded-xl border border-slate-200 p-4 text-sm">
            <h3 class="font-semibold mb-2">{{ $label }} bulan ini</h3>
            @forelse ($rows as $row)
                <a href="{{ $row['url'] }}" class="flex justify-between gap-3 py-1 hover:underline">
                    <span>{{ $row['name'] }}</span>
                    <span class="text-slate-500">{{ $row['date']->format('d-m-Y') }}{{ $row['done'] ? ' · selesai' : '' }}</span>
                </a>
            @empty
                <p class="text-slate-500">Tidak ada.</p>
            @endforelse
        </div>
    @endforeach
</div>
