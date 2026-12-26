<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjadwalan Cleaning Service</title>
    <style>
        @page { margin: 90px 40px 60px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        header { position: fixed; top: -70px; left: 0; right: 0; border-bottom: 2px solid #153253; padding-bottom: 6px; }
        header .org { font-size: 13px; font-weight: bold; color: #153253; }
        header .sys { font-size: 8px; color: #555; }
        footer { position: fixed; bottom: -40px; left: 0; right: 0; font-size: 8px; color: #666; border-top: 1px solid #bbb; padding-top: 4px; }
        footer .page:after { content: "Halaman " counter(page); }
        h1 { font-size: 15px; text-align: center; margin: 0 0 2px; text-transform: uppercase; }
        .subtitle { text-align: center; margin-bottom: 12px; color: #444; }
        h2 { font-size: 11px; margin: 16px 0 6px; color: #153253; border-bottom: 1px solid #999; padding-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #888; padding: 4px 5px; vertical-align: top; }
        th { background: #e9edf3; text-align: left; font-size: 8.5px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        td.num, th.num { text-align: right; }
        td.c, th.c { text-align: center; }
        table.meta td { border: 0; padding: 1px 4px; }
        table.kpi td { text-align: center; padding: 7px; }
        table.kpi .v { font-size: 16px; font-weight: bold; }
        .note { margin-top: 10px; font-size: 8px; color: #444; }
        .warn { border: 1px solid #c9a24b; background: #fff7e0; padding: 5px 7px; margin-bottom: 8px; }
        .sign { margin-top: 28px; width: 100%; page-break-inside: avoid; }
        .sign td { border: 0; text-align: center; width: 50%; }
    </style>
</head>
<body>
<header>
    <div class="org">PT ARTHA KEMBAR UTAMA</div>
    <div class="sys">AKU Shift &mdash; Sistem Monitoring Ketersediaan dan Penjadwalan Shift Cleaning Service</div>
</header>
<footer>
    Dokumen dihasilkan oleh sistem AKU Shift &middot; {{ now('Asia/Jakarta')->format('d-m-Y H:i') }} WIB &middot; <span class="page"></span>
</footer>

<h1>Laporan Penjadwalan Cleaning Service</h1>
<div class="subtitle">Periode {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s.d. {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</div>

<table class="meta">
    <tr><td style="width:90px">Lokasi</td><td>: {{ $selectedLocation?->name ?? 'Semua Lokasi' }}</td></tr>
    <tr><td>Status jadwal</td><td>: {{ $status === 'all' ? 'Draft & Published' : ucfirst($status) }}</td></tr>
    @if($q !== '')<tr><td>Pencarian staf</td><td>: {{ $q }}</td></tr>@endif
    <tr><td>Dicetak oleh</td><td>: {{ auth()->user()->name }}</td></tr>
</table>

@if($status !== 'published')
    <div class="warn" style="margin-top:8px">Laporan ini dapat memuat jadwal draft yang belum menjadi penugasan resmi staf.</div>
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
<table>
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
<table>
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
<table>
    <thead><tr><th class="c" style="width:25px">No</th><th>Tanggal</th><th>Lokasi</th><th>Shift</th><th>Jam</th><th>Personel</th><th class="num">Durasi</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($assignments as $item)
        <tr>
            <td class="c">{{ $loop->iteration }}</td>
            <td>{{ $item->schedule_date->format('d-m-Y') }}</td>
            <td>{{ $item->location?->name ?? '-' }}</td>
            <td>{{ $item->shift?->name ?? '-' }}</td>
            <td>{{ $item->shift ? substr($item->shift->start_time, 0, 5).'-'.substr($item->shift->end_time, 0, 5) : '-' }}</td>
            <td>{{ $item->staff?->code }} {{ $item->staff?->name }}</td>
            <td class="num">{{ number_format($durationHours[$item->id] ?? 0, 2, ',', '.') }} jam</td>
            <td>{{ ucfirst($item->status) }}</td>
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
        <td>Jakarta, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}<br>Mengetahui,<br><br><br><br><br>( ______________________ )<br>Manajemen Operasional</td>
    </tr>
</table>
</body>
</html>
