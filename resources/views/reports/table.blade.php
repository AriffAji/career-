<table class="report">
    <thead>
        <tr><th>No</th>@foreach (\App\Services\ReportService::HEADINGS as $h)<th>{{ $h }}</th>@endforeach</tr>
    </thead>
    <tbody>
        @forelse ($rows as $r)
            <tr><td>{{ $loop->iteration }}</td>@foreach (\App\Services\ReportService::cells($r) as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="9">Tidak ada data.</td></tr>
        @endforelse
    </tbody>
</table>

<p><b>Rekap</b></p>
<table class="report">
    <tr><th>Jenis</th><th>Jumlah</th><th>Selesai</th><th>Belum selesai</th></tr>
    @foreach ($recap as $type => $c)
        <tr><td>{{ $type }}</td><td>{{ $c['plan'] }}</td><td>{{ $c['done'] }}</td><td>{{ $c['open'] }}</td></tr>
    @endforeach
</table>
