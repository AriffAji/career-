<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #000; }
        header { text-align: center; border-bottom: 2px solid #000; margin-bottom: 10px; }
        footer { position: fixed; bottom: -6mm; right: 0; font-size: 8px; }
        .report { width: 100%; border-collapse: collapse; }
        .report th, .report td { border: 1px solid #000; padding: 3px 4px; text-align: left; }
        tr { page-break-inside: avoid; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    @unless ($pdf) <button class="no-print" onclick="window.print()">Cetak</button> @endunless
    <header><h2>{{ config('report.instansi') }}</h2><p>{{ $title }}</p></header>
    <footer>Dicetak {{ now()->format('d-m-Y H:i') }} · SI-CAREER</footer>
    @include('reports.table')
</body>
</html>
