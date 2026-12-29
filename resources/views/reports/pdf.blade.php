<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjadwalan Layanan Kebersihan</title>
    <style>
        @page { margin: 91pt 36pt 49pt; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #233b37; }
        header { position: fixed; top: -72pt; left: 0; right: 0; border-bottom: 2pt solid #bc8673; padding-bottom: 6pt; }
        header td { border: 0; padding: 0; vertical-align: middle; }
        header .logo { width: 50pt; }
        header img { width: 43pt; height: 43pt; }
        header .org { font-size: 13px; font-weight: bold; color: #20534d; }
        header .sys { font-size: 9px; color: #596762; margin-top: 3pt; }
        footer { position: fixed; bottom: -33pt; left: 0; right: 0; font-size: 8px; color: #596762; border-top: 1px solid #dfdbd0; padding-top: 5pt; }
        footer .page { float: right; color: #20534d; }
        footer .page::after { content: "Halaman " counter(page); }
        .document-title { background: #e7f0ea; border-left: 4pt solid #20534d; padding: 10pt 12pt; margin: 0 0 8pt; }
        h1 { font-size: 21px; color: #173e39; margin: 0 0 3pt; line-height: 1.2; }
        .subtitle { font-size: 10px; color: #365950; }
        h2 { font-size: 12px; margin: 14pt 0 5pt; color: #20534d; background: #f2eee6; border-left: 3pt solid #bc8673; padding: 5pt 8pt; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #dfdbd0; padding: 5px 6px; vertical-align: top; }
        th { background: #20534d; color: #fff; text-align: left; font-size: 9px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .data tbody tr:nth-child(even) { background: #f7f4ee; }
        td.num, th.num { text-align: right; }
        td.c, th.c { text-align: center; }
        td.nowrap { white-space: nowrap; }
        table.meta td { width: 50%; border: 1px solid #dfdbd0; background: #fffdf9; padding: 4pt 8pt; }
        .meta-label { display: block; color: #596762; font-size: 8px; margin-bottom: 2pt; }
        table.kpi { border-collapse: separate; border-spacing: 4pt 0; table-layout: fixed; }
        table.kpi td { width: 25%; text-align: left; padding: 6pt 8pt; border-top: 2pt solid #bc8673; background: #fffdf9; }
        table.kpi .v { color: #20534d; font-size: 19px; font-weight: bold; margin-bottom: 2pt; }
        .status { display: inline-block; padding: 2pt 4pt; background: #f2eee6; }
        .status.published { background: #e7f0ea; color: #20534d; }
        .status.draft { background: #fff1d8; color: #795016; }
        .note { margin-top: 10px; font-size: 8px; color: #596762; }
        .warn { border-left: 3pt solid #bc8673; background: #fff1d8; padding: 5pt 7pt; margin: 8pt 0; color: #795016; }
        .sign { margin-top: 16pt; width: 100%; page-break-inside: avoid; }
        .sign td { border: 0; text-align: center; width: 50%; }
        .sign-line { border-top: 1px solid #b5b2a6; margin: 32pt auto 4pt; width: 130pt; }
    </style>
</head>
<body>
<header>
    <table>
        <tr>
            <td class="logo"><img src="{{ $documentLogo }}" alt=""></td>
            <td>
                <div class="org">PT ARTHA KEMBAR UTAMA</div>
                <div class="sys">AKU StaffOps · Penjadwalan Operasional Layanan Kebersihan</div>
            </td>
        </tr>
    </table>
</header>
<footer>
    <span class="page"></span>
    AKU StaffOps · Dicetak {{ now('Asia/Jakarta')->format('d-m-Y H:i') }} WIB
</footer>

<div class="document-title">
    <h1>Laporan Penjadwalan Layanan Kebersihan</h1>
    <div class="subtitle">Periode {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s.d. {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</div>
</div>

<table class="meta">
    <tr>
        <td><span class="meta-label">Lokasi</span>{{ $selectedLocation?->name ?? 'Semua Lokasi' }}</td>
        <td><span class="meta-label">Status jadwal</span>{{ $status === 'all' ? __('status.all') : __('status.'.$status) }}</td>
    </tr>
    <tr>
        <td @if($q === '') colspan="2" @endif><span class="meta-label">Dicetak oleh</span>{{ auth()->user()->name }}</td>
        @if($q !== '')
            <td><span class="meta-label">Pencarian staf</span>{{ $q }}</td>
        @endif
    </tr>
</table>

@if($status !== 'published')
    <div class="warn">Laporan ini dapat memuat jadwal draf yang belum menjadi penugasan resmi staf.</div>
@endif

<h2>A. Ringkasan</h2>
<table class="kpi">
    <tr>
        <td><div class="v">{{ $totalShifts }}</div>Total penugasan</td>
        <td><div class="v">{{ number_format($totalHours, 2, ',', '.') }}</div>Total jam terjadwal</td>
        <td><div class="v">{{ $locationSummary->count() }}</div>Lokasi tercakup</td>
        <td><div class="v">{{ $staffSummary->count() }}</div>Personel terjadwal</td>
    </tr>
</table>

<h2>B. Rekapitulasi per Lokasi Kerja</h2>
<table class="data">
    <thead><tr><th class="c" style="width:25px">No</th><th>Lokasi Kerja</th><th class="num">Total Shift</th><th class="num">Total Jam</th><th class="num">Personel Unik</th></tr></thead>
    <tbody>
    @forelse($locationSummary as $row)
        <tr>
            <td class="c">{{ $loop->iteration }}</td>
            <td>{{ $row['location']?->name ?? '-' }}</td>
            <td class="num">{{ $row['shift_count'] }}</td>
            <td class="num">{{ number_format($row['total_hours'], 2, ',', '.') }}</td>
            <td class="num">{{ $row['unique_staff'] }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="c">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table>

<h2>C. Rekapitulasi Jam Terjadwal per Personel</h2>
<table class="data">
    <thead><tr><th class="c" style="width:25px">No</th><th>Kode</th><th>Nama</th><th class="num">Shift</th><th class="num">Total Jam</th><th>Lokasi Penempatan</th></tr></thead>
    <tbody>
    @forelse($staffSummary as $row)
        <tr>
            <td class="c">{{ $loop->iteration }}</td>
            <td>{{ $row['staff']?->code ?? '-' }}</td>
            <td>{{ $row['staff']?->name ?? '-' }}</td>
            <td class="num">{{ $row['shift_count'] }}</td>
            <td class="num">{{ number_format($row['total_hours'], 2, ',', '.') }}</td>
            <td>{{ $row['locations'] ?: '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="c">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table>

<h2>D. Rincian Penugasan</h2>
<table class="data">
    <thead><tr><th class="c" style="width:25px">No</th><th>Tanggal</th><th>Lokasi</th><th>Shift</th><th>Jam</th><th>Personel</th><th class="num">Durasi</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($assignments as $item)
        <tr>
            <td class="c">{{ $loop->iteration }}</td>
            <td class="nowrap">{{ $item->schedule_date->format('d-m-Y') }}</td>
            <td>{{ $item->location?->name ?? '-' }}</td>
            <td>{{ $item->shift?->name ?? '-' }}</td>
            <td class="nowrap">{{ $item->shift ? substr($item->shift->start_time, 0, 5).'-'.substr($item->shift->end_time, 0, 5) : '-' }}</td>
            <td>{{ $item->staff?->code }} {{ $item->staff?->name }}</td>
            <td class="num">{{ number_format($durationHours[$item->id] ?? 0, 2, ',', '.') }} jam</td>
            <td><span class="status {{ $item->status }}">{{ __('status.'.$item->status) }}</span></td>
        </tr>
    @empty
        <tr><td colspan="8" class="c">Tidak ada penugasan.</td></tr>
    @endforelse
    </tbody>
</table>

<p class="note">Catatan: total jam merupakan akumulasi durasi penugasan terjadwal, bukan data kehadiran aktual.</p>

<table class="sign">
    <tr>
        <td></td>
        <td>
            Jakarta, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}<br>Mengetahui,
            <div class="sign-line">Manajemen Operasional</div>
        </td>
    </tr>
</table>
</body>
</html>
