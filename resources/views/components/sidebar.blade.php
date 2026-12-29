@php
    // [label, route (null = modul belum ada), pola route aktif, keterangan]
    $menus = [
        ['Dashboard', 'dashboard', ['dashboard'], null],
        ['Data Pegawai', 'employees.index', ['employees.index', 'employees.create', 'employees.show', 'imports.*', 'flags.*'], null],
        ['Career Timeline', 'employees.index', ['employees.timeline*'], 'Pilih pegawai dulu'],
        ['KGB', 'kgb.index', ['kgb.*', 'employees.kgb.*'], null],
        ['Kenaikan Pangkat', null, [], 'Hari 24-25'],
        ['Kenaikan Jabatan', null, [], 'Hari 26-27'],
        ['Pensiun', null, [], 'Hari 28-29'],
        ['Dokumen', 'employees.index', ['employees.documents.*'], 'Pilih pegawai dulu'],
        ['Laporan', null, [], 'Hari 32-33'],
        ['Pengaturan', null, [], 'Menyusul'],
    ];
@endphp
<aside class="fixed inset-y-0 left-0 w-64 bg-slate-900 text-slate-200 z-40 transform transition-transform lg:translate-x-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
    <div class="h-16 flex items-center px-6 border-b border-slate-700">
        <span class="text-lg font-bold tracking-wide">SI-CAREER</span>
    </div>
    <nav class="p-3 space-y-1">
        @foreach ($menus as [$label, $route, $patterns, $hint])
            @php $active = $patterns !== [] && request()->routeIs(...$patterns); @endphp
            @if ($route)
                <a href="{{ route($route) }}"
                   class="block px-3 py-2 rounded-lg text-sm {{ $active ? 'bg-slate-700 text-white' : 'hover:bg-slate-800' }}">
                    {{ $label }}
                    @if ($hint)
                        <span class="block text-[10px] {{ $active ? 'text-slate-300' : 'text-slate-500' }}">{{ $hint }}</span>
                    @endif
                </a>
            @else
                <span class="block px-3 py-2 rounded-lg text-sm cursor-default text-slate-500" title="{{ $hint }}">
                    {{ $label }}
                    <span class="block text-[10px] text-slate-600">{{ $hint }}</span>
                </span>
            @endif
        @endforeach
    </nav>
</aside>
