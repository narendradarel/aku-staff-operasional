<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jadwal Layanan Kebersihan - {{ $date }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        @media print {
            @page { size: A4 landscape; margin: 12mm; }
        }
    </style>
</head>
<body class="print-document-page">
<div class="print-document">
    <div class="heading print-heading">
        <img class="print-logo" src="{{ asset('images/Artha.png') }}"
             alt="Logo PT Artha Kembar Utama" width="72" height="72">
        <div>
            <p class="eyebrow">PT ARTHA KEMBAR UTAMA — AKU STAFFOPS</p>
            <h1>Jadwal Operasional Layanan Kebersihan</h1>
            <p>Tanggal Operasional: <b>{{ $date }}</b></p>
        </div>
        <div class="actions">
            <button type="button" onclick="window.print()" class="btn primary">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Lokasi Kerja</th>
                        <th>Shift</th>
                        <th>Jam Kerja</th>
                        <th>ID Staf</th>
                        <th>Nama Personel</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><b>{{ $item->location->name }}</b></td>
                            <td>{{ $item->shift->name }}</td>
                            <td>{{ substr($item->shift->start_time, 0, 5) }} – {{ substr($item->shift->end_time, 0, 5) }}</td>
                            <td>{{ $item->staff->code }}</td>
                            <td><b>{{ $item->staff->name }}</b></td>
                            <td><span class="pill {{ $item->status }}">{{ strtoupper(__('status.'.$item->status)) }}</span></td>
                            <td>{{ $item->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">Tidak ada jadwal operasional pada tanggal {{ $date }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
