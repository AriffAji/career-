@inject('dashboard', \App\Services\DashboardSummaryService::class)
@php
    $f = array_filter(request()->only('month', 'year', 'department', 'unit', 'type', 'status'), 'is_scalar');
    $data = $dashboard->summary($f);
    $input = 'rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $card = 'bg-white rounded-xl border border-slate-200 p-4';
    $period = $data['month'] === now()->month && $data['year'] === now()->year ? 'bulan ini' : sprintf('%02d-%d', $data['month'], $data['year']);
    $max = max(1, $data['chart']->max('plan'));
@endphp

<form method="GET" class="flex flex-wrap gap-2 mb-4">
    <select name="month" class="{{ $input }}">
        @foreach (range(1, 12) as $m) <option value="{{ $m }}" @selected($data['month'] === $m)>Bulan {{ $m }}</option> @endforeach
    </select>
    <input type="number" name="year" value="{{ $data['year'] }}" class="{{ $input }} w-24">
    @foreach (['department' => ['Semua jurusan', \App\Models\Department::orderBy('name')->pluck('name', 'id')],
               'unit' => ['Semua unit', \App\Models\OrganizationalUnit::orderBy('name')->pluck('name', 'id')],
               'type' => ['Semua kegiatan', collect($dashboard::TYPES)->combine($dashboard::TYPES)],
               'status' => ['Semua status', collect(['selesai' => 'Selesai', 'belum' => 'Belum selesai'])]] as $name => [$all, $options])
        <select name="{{ $name }}" class="{{ $input }}">
            <option value="">{{ $all }}</option>
            @foreach ($options as $value => $label) <option value="{{ $value }}" @selected(($f[$name] ?? '') == $value)>{{ $label }}</option> @endforeach
        </select>
    @endforeach
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 text-sm">Terapkan</button>
    <a href="{{ route('dashboard') }}" class="self-center text-sm underline">Reset</a>
</form>

<div class="grid gap-3 grid-cols-2 lg:grid-cols-5 mb-4">
    <div class="{{ $card }}">
        <div class="text-xs text-slate-500">Total pegawai</div>
        <div class="text-2xl font-semibold">{{ $data['total'] }}</div>
        <div class="text-xs text-slate-500">{{ $data['active'] }} aktif</div>
    </div>
    @foreach ($data['groups'] as $label => $rows)
        <div class="{{ $card }}">
            <div class="text-xs text-slate-500">{{ $label }} {{ $period }}</div>
            <div class="text-2xl font-semibold">{{ $rows->count() }}</div>
            <div class="text-xs text-slate-500">{{ $rows->where('done', true)->count() }} selesai</div>
        </div>
    @endforeach
</div>

<div class="{{ $card }} mb-4">
    <h3 class="font-semibold text-sm mb-3">Rencana dan selesai {{ $data['year'] }} <span class="font-normal text-slate-500">(abu: rencana, hijau: selesai)</span></h3>
    <div class="flex items-end gap-2 overflow-x-auto">
        @foreach ($data['chart'] as $c)
            <div class="flex-1 min-w-8 text-center text-xs">
                <div>{{ $c['done'] }}/{{ $c['plan'] }}</div>
                <div class="h-32 flex items-end justify-center gap-1">
                    <div class="w-3 bg-slate-300" style="height: {{ $c['plan'] / $max * 100 }}%"></div>
                    <div class="w-3 bg-emerald-500" style="height: {{ $c['done'] / $max * 100 }}%"></div>
                </div>
                <div class="text-slate-500">{{ $c['month'] }}</div>
            </div>
        @endforeach
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-2">
    @php
        $lists = ['Pengingat KGB (3 bulan ke depan)' => $data['kgbSoon'], 'Pekerjaan tertunda' => $data['pending']];
        foreach ($data['groups'] as $label => $rows) { $lists["$label $period"] = $rows; }
    @endphp
    @foreach ($lists as $title => $rows)
        <div class="{{ $card }} text-sm">
            <h3 class="font-semibold mb-2">{{ $title }} ({{ $rows->count() }})</h3>
            <div class="max-h-64 overflow-y-auto">
                @forelse ($rows as $row)
                    <a href="{{ $row['url'] }}" class="flex justify-between gap-3 py-1 hover:underline">
                        <span>{{ $row['name'] }} <span class="text-xs text-slate-400">{{ $row['type'] }}</span></span>
                        <span class="text-slate-500">{{ $row['date']?->format('d-m-Y') ?? 'belum ada TMT' }}{{ $row['done'] ? ' · selesai' : '' }}</span>
                    </a>
                @empty
                    <p class="text-slate-500">Tidak ada.</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
