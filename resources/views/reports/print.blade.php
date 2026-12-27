
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Laporan Penjadwalan Cleaning Service</title>

    <link rel="stylesheet"
          href="{{ asset('css/app.css') }}">

    <style>

        body {
            background: #ffffff;
            padding: 24px;
        }

        .report-document {
            max-width: 1100px;
            margin: 0 auto;
        }

        .report-section {
            margin-bottom: 18px;
            min-width: 0;
        }

        .report-section table {
            width: 100%;
            min-width: 0;
        }

        .report-section td,
        .report-section th {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .report-footer {
            margin-top: 24px;
            font-size: 12px;
            color: var(--muted);
            border-top: 1px solid var(--line);
            padding-top: 12px;
        }

        @media print {

            @page {
                size: A4 landscape;
                margin: 12mm;
            }

            body {
                padding: 0;
                background: #ffffff;
                font-size: 11px;
            }

            .report-document {
                width: 100%;
                max-width: none;
            }

            .no-print {
                display: none !important;
            }

            .panel,
            .stat {
                box-shadow: none !important;
            }

            .table-wrap {
                overflow: visible !important;
            }

            table {
                width: 100% !important;
                min-width: 0 !important;
                font-size: 10px;
            }

            thead {
                display: table-header-group;
            }

            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            h2 {
                break-after: avoid;
                page-break-after: avoid;
            }

            .stat-grid {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .report-section {
                break-inside: auto;
                page-break-inside: auto;
            }

        }

    </style>

</head>

<body class="print-document-page">

<div class="report-document">

    {{-- HEADER LAPORAN --}}
    <div class="heading print-heading">

        <img class="print-logo" src="{{ asset('images/Artha.png') }}"
             alt="Logo PT Artha Kembar Utama" width="72" height="72">
        <div>

            <p class="eyebrow">

                PT ARTHA KEMBAR UTAMA — AKU STAFFOPS

            </p>

            <h1>

                Laporan Penjadwalan Cleaning Service

            </h1>

            <p>

                Periode:

                <b>

                    {{ \Carbon\Carbon::parse($startDate)->format('d-m-Y') }}

                </b>

                s.d.

                <b>

                    {{ \Carbon\Carbon::parse($endDate)->format('d-m-Y') }}

                </b>

            </p>

            <p>

                Lokasi:

                <b>

                    {{ $selectedLocation?->name ?? 'Semua Lokasi' }}

                </b>

                · Status:

                <b>

                    {{ $status === 'all'
                        ? 'DRAFT & PUBLISHED'
                        : strtoupper($status) }}

                </b>

            </p>

            {{-- INFORMASI PENCARIAN --}}
            @if ($q !== '')

                <p>

                    Pencarian staf:

                    <b>{{ $q }}</b>

                </p>

            @endif

        </div>

        <div class="actions no-print">

            <button type="button"
                    onclick="window.print()"
                    class="btn primary">

                Cetak / Simpan PDF

            </button>

            <a href="{{ route('reports.index', [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'location_id' => $locationId,
                    'status' => $status,
                    'q' => $q
                ]) }}"
               class="btn">

                Kembali

            </a>

        </div>

    </div>

    {{-- PERINGATAN STATUS DRAFT --}}
    @if ($status !== 'published')

        <div class="alert warn" style="margin-bottom:18px">

            Laporan ini dapat memuat jadwal draft yang belum
            menjadi penugasan resmi staf.

        </div>

    @endif

    {{-- RINGKASAN KPI --}}
    <div class="stat-grid">

        <div class="stat">

            <span>TOTAL PENUGASAN</span>

            <b>{{ $totalShifts }}</b>

            <small>Shift terjadwal</small>

        </div>

        <div class="stat">

            <span>TOTAL JAM TERJADWAL</span>

            <b>

                {{ number_format($totalHours, 2, ',', '.') }}

            </b>

            <small>Jam</small>

        </div>

        <div class="stat">

            <span>LOKASI TERCAKUP</span>

            <b>{{ $locationSummary->count() }}</b>

            <small>Lokasi kerja</small>

        </div>

        <div class="stat">

            <span>PERSONEL TERJADWAL</span>

            <b>{{ $staffSummary->count() }}</b>

            <small>Staf unik</small>

        </div>

    </div>

    {{-- REKAPITULASI PER LOKASI --}}
    <div class="panel report-section">

        <h2>Rekapitulasi per Lokasi Kerja</h2>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        <th>No</th>

                        <th>Lokasi Kerja</th>

                        <th>Total Shift</th>

                        <th>Total Jam</th>

                        <th>Personel Unik</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($locationSummary as $row)

                        <tr>

                            <td>

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                <b>

                                    {{ $row['location']?->name ?? '-' }}

                                </b>

                            </td>

                            <td>

                                {{ $row['shift_count'] }}

                            </td>

                            <td>

                                {{ number_format(
                                    $row['total_hours'],
                                    2,
                                    ',',
                                    '.'
                                ) }} jam

                            </td>

                            <td>

                                {{ $row['unique_staff'] }} orang

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5" class="empty">

                                Tidak ada data lokasi
                                yang sesuai dengan filter.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- RINGKASAN JAM TERJADWAL PER STAF --}}
    <div class="panel report-section">

        <h2>Ringkasan Jam Terjadwal per Personel</h2>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        <th>No</th>

                        <th>Kode Staf</th>

                        <th>Nama Personel</th>

                        <th>Keahlian</th>

                        <th>Jumlah Shift</th>

                        <th>Total Jam</th>

                        <th>Lokasi Penempatan</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($staffSummary as $row)

                        <tr>

                            <td>

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                {{ $row['staff']?->code ?? '-' }}

                            </td>

                            <td>

                                <b>

                                    {{ $row['staff']?->name ?? '-' }}

                                </b>

                            </td>

                            <td>

                                {{ $row['staff']?->skill ?? '-' }}

                            </td>

                            <td>

                                {{ $row['shift_count'] }}

                            </td>

                            <td>

                                <b>

                                    {{ number_format(
                                        $row['total_hours'],
                                        2,
                                        ',',
                                        '.'
                                    ) }} jam

                                </b>

                            </td>

                            <td>

                                {{ $row['locations'] ?: '-' }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7" class="empty">

                                Tidak ada data penugasan
                                yang sesuai dengan filter laporan.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- RINCIAN HARIAN PENUGASAN --}}
    <div class="panel report-section">

        <h2>Rincian Harian Penugasan</h2>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        <th>No</th>

                        <th>Tanggal</th>

                        <th>Lokasi Kerja</th>

                        <th>Shift</th>

                        <th>Jam Kerja</th>

                        <th>Personel</th>

                        <th>Durasi</th>

                        <th>Status</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($assignments as $item)

                        <tr>

                            <td>

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                {{ $item->schedule_date->format('d-m-Y') }}

                            </td>

                            <td>

                                {{ $item->location?->name ?? '-' }}

                            </td>

                            <td>

                                {{ $item->shift?->name ?? '-' }}

                            </td>

                            <td>

                                @if ($item->shift)

                                    {{ substr(
                                        $item->shift->start_time,
                                        0,
                                        5
                                    ) }}

                                    -

                                    {{ substr(
                                        $item->shift->end_time,
                                        0,
                                        5
                                    ) }}

                                    @if ($item->shift->end_time <= $item->shift->start_time)

                                        <small>

                                            (Hari berikutnya)

                                        </small>

                                    @endif

                                @else

                                    -

                                @endif

                            </td>

                            <td>

                                {{ $item->staff?->code ?? '-' }}

                                —

                                {{ $item->staff?->name ?? '-' }}

                            </td>

                            <td>

                                {{ number_format(
                                    $durationHours[$item->id] ?? 0,
                                    2,
                                    ',',
                                    '.'
                                ) }} jam

                            </td>

                            <td>

                                {{ strtoupper($item->status) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="8" class="empty">

                                Tidak ada rincian penugasan
                                yang sesuai dengan filter.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- FOOTER LAPORAN --}}
    <div class="report-footer">

        <p>

            Dicetak oleh:

            <b>{{ auth()->user()->name }}</b>

        </p>

        <p>

            Waktu pembuatan laporan:

            {{ now('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB

        </p>

        <p>

            Catatan: total jam merupakan akumulasi durasi
            penugasan terjadwal, bukan data kehadiran aktual.

        </p>

        <p>

            Dokumen dihasilkan melalui Sistem AKU StaffOps
            — PT Artha Kembar Utama.

        </p>

    </div>

</div>

</body>

</html>
