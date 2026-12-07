@php
    $menus = [
        ['Dashboard', 'dashboard', 'dashboard*'],
        ['Data Pegawai', 'employees.index', 'pegawai*'],
        ['Career Timeline', null, 'timeline*'],
        ['KGB', null, 'kgb*'],
        ['Kenaikan Pangkat', null, 'pangkat*'],
        ['Kenaikan Jabatan', null, 'jabatan*'],
        ['Pensiun', null, 'pensiun*'],
        ['Dokumen', null, 'dokumen*'],
        ['Laporan', null, 'laporan*'],
        ['Pengaturan', null, 'pengaturan*'],
    ];
@endphp
<aside class="fixed inset-y-0 left-0 w-64 bg-slate-900 text-slate-200 z-40 transform transition-transform lg:translate-x-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
    <div class="h-16 flex items-center px-6 border-b border-slate-700">
        <span class="text-lg font-bold tracking-wide">SI-CAREER</span>
    </div>
    <nav class="p-3 space-y-1">
        @foreach ($menus as [$label, $route, $pattern])
            @if ($route)
                <a href="{{ route($route) }}"
                   class="block px-3 py-2 rounded-lg text-sm {{ request()->is($pattern) ? 'bg-slate-700 text-white' : 'hover:bg-slate-800' }}">
                    {{ $label }}
                </a>
            @else
                <span class="block px-3 py-2 rounded-lg text-sm text-slate-500 cursor-not-allowed" title="Segera hadir">
                    {{ $label }}
                </span>
            @endif
        @endforeach
    </nav>
</aside>
