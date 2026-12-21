@php
    $fmt = fn ($d) => $d?->format('d-m-Y') ?? '-';
    $rows = [
        ['NIP', $employee->nip, 'Pangkat / golongan', trim(($employee->rank_name ?? '-').' '.($employee->grade ? '('.$employee->grade.')' : ''))],
        ['Nama', $employee->full_name, 'Jabatan', $employee->position_name ?? '-'],
        ['Tempat, tgl. lahir', trim(($employee->birth_place ?? '-').', '.$fmt($employee->birth_date)), 'Unit kerja', $employee->organizationalUnit?->name ?? '-'],
        ['TMT CPNS', $fmt($employee->cpns_tmt), 'Jurusan', $employee->department?->name ?? '-'],
        ['TMT PNS', $fmt($employee->pns_tmt), 'Jenis pegawai', $employee->employment_type ?? '-'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Riwayat Karier - {{ $employee->full_name }}</title>
    <style>
        @page { margin: 50px 40px 60px 40px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; margin: 0; }
        h1 { font-size: 15px; margin: 0 0 2px 0; text-transform: uppercase; }
        .sub { color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        .ident { margin-bottom: 10px; }
        .ident td { padding: 2px 4px; vertical-align: top; }
        .ident .lbl { width: 17%; color: #64748b; }
        .filters { margin: 8px 0; color: #475569; }
        .events th { background: #f1f5f9; text-align: left; padding: 5px 6px; border: 1px solid #cbd5e1; }
        .events td { padding: 5px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
        .events tr { page-break-inside: avoid; }
        .detail { color: #64748b; margin-top: 2px; }
        .empty { padding: 20px; text-align: center; color: #64748b; border: 1px solid #cbd5e1; }
        .footer { position: fixed; bottom: -35px; left: 0; right: 0; font-size: 9px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 4px; }
        .pagenum:before { content: counter(page); }
        .toolbar { margin: 0 0 14px 0; }
        .toolbar a, .toolbar button { font-size: 12px; padding: 6px 12px; border: 1px solid #94a3b8; background: #fff; border-radius: 6px; cursor: pointer; text-decoration: none; color: #1e293b; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    @unless ($pdf)
        <div class="toolbar no-print">
            <button type="button" onclick="window.print()">Cetak</button>
            <a href="{{ route('employees.timeline', ['employee' => $employee] + request()->query()) }}">Kembali</a>
            <a href="{{ route('employees.timeline.pdf', ['employee' => $employee] + request()->query()) }}">Unduh PDF</a>
        </div>
    @endunless

    <h1>Riwayat Karier Pegawai</h1>
    <div class="sub">SI-CAREER · Sistem Informasi Career dan Administrasi Pegawai</div>

    <table class="ident">
        @foreach ($rows as [$l1, $v1, $l2, $v2])
            <tr>
                <td class="lbl">{{ $l1 }}</td><td>: {{ $v1 }}</td>
                <td class="lbl">{{ $l2 }}</td><td>: {{ $v2 }}</td>
            </tr>
        @endforeach
    </table>

    <div class="filters">
        @foreach ($filterText as $label => $value)
            {{ $label }}: <strong>{{ $value }}</strong>@if (! $loop->last) &nbsp;·&nbsp; @endif
        @endforeach
        &nbsp;·&nbsp; Jumlah peristiwa: <strong>{{ $events->count() }}</strong>
    </div>

    @if ($events->isEmpty())
        <div class="empty">Tidak ada peristiwa untuk filter ini.</div>
    @else
        <table class="events">
            <thead>
                <tr>
                    <th style="width: 12%">Tanggal</th>
                    <th style="width: 20%">Kategori</th>
                    <th>Peristiwa</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($events as $event)
                    @php
                        $cat = \App\Models\EmployeeCareerEvent::CATEGORIES[$event->category]['label'] ?? $event->category;
                        $pairs = collect($event->detail ?? [])
                            ->filter(fn ($v) => is_scalar($v))
                            ->map(fn ($v, $k) => $k.': '.$v)
                            ->implode(' · ');
                    @endphp
                    <tr>
                        <td>{{ $event->displayDate() }}</td>
                        <td>{{ $cat }}</td>
                        <td>
                            <strong>{{ $event->title }}</strong>
                            @if ($pairs !== '')<div class="detail">{{ $pairs }}</div>@endif
                            @if ($event->description)<div class="detail">{{ $event->description }}</div>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        SI-CAREER · {{ $employee->full_name }} · Dicetak {{ now()->format('d-m-Y H:i') }}
        @if ($pdf) · Halaman <span class="pagenum"></span> @endif
    </div>
</body>
</html>
