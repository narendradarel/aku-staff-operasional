@extends('layouts.app')

@section('title', 'Laporan Penjadwalan')

@section('content')

<div class="heading">
    <div>
        <p class="eyebrow">EVALUASI &amp; REKAPITULASI</p>

        <h1>Laporan Penjadwalan</h1>

        <p>
            Rekap distribusi shift dan akumulasi jam kerja
            personel per periode operasional.
        </p>
    </div>

    <div class="actions">
        <a href="{{ route('reports.print', [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'location_id' => $locationId,
                'status' => $status
            ]) }}"
           target="_blank"
           rel="noopener"
           class="btn primary">
            Cetak Laporan
        </a>
    </div>
</div>

{{-- FILTER LAPORAN --}}
<div class="panel" style="margin-bottom:18px">

    @if ($errors->any())
        <div class="alert warn">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="GET"
          action="{{ route('reports.index') }}"
          class="filters">

        <label class="inline">
            Mulai
            <input type="date"
                   name="start_date"
                   value="{{ $startDate }}"
                   required>
        </label>

        <label class="inline">
            Selesai
            <input type="date"
                   name="end_date"
                   value="{{ $endDate }}"
                   required>
        </label>

        <label class="inline">
            Lokasi

            <select name="location_id">

                <option value="">Semua Lokasi</option>

                @foreach ($locations as $loc)

                    <option value="{{ $loc->id }}"
                        @selected((string) $locationId === (string) $loc->id)>

                        {{ $loc->name }}

                    </option>

                @endforeach

            </select>
        </label>

        <label class="inline">
            Status

            <select name="status">

                <option value="published"
                    @selected($status === 'published')>
                    Published (Resmi)
                </option>

                <option value="draft"
                    @selected($status === 'draft')>
                    Draft
                </option>

                <option value="all"
                    @selected($status === 'all')>
                    Semua Status Aktif
                </option>

            </select>
        </label>

        <button type="submit" class="btn">
            Terapkan Filter
        </button>

        <a href="{{ route('reports.index') }}"
           class="btn">
            Reset Filter
        </a>

    </form>

</div>

{{-- RINGKASAN KPI --}}
<div class="stat-grid">

    <div class="stat">
        <span>TOTAL PENUGASAN SHIFT</span>

        <b>{{ $totalShifts }}</b>

        <small>Slot penempatan terpenuhi</small>
    </div>

    <div class="stat">
        <span>TOTAL JAM TERJADWAL</span>

        <b>
            {{ number_format($totalHours, 2, ',', '.') }} Jam
        </b>

        <small>Akumulasi durasi penugasan</small>
    </div>

    <div class="stat">
        <span>LOKASI TERCAKUP</span>

        <b>{{ $locationSummary->count() }}</b>

        <small>Lokasi dengan penugasan</small>
    </div>

    <div class="stat">
        <span>PERSONEL TERJADWAL</span>

        <b>{{ $staffSummary->count() }}</b>

        <small>Jumlah staf unik terjadwal</small>
    </div>

</div>

{{-- INFORMASI STATUS LAPORAN --}}
@if ($status !== 'published')

    <div class="alert warn" style="margin-bottom:18px">
        Laporan ini memuat jadwal yang belum dipublikasikan
        apabila tersedia. Data tersebut belum menjadi
        penugasan resmi staf.
    </div>

@endif

<div style="display:grid; grid-template-columns:minmax(0, 1fr); gap:18px;">

    {{-- REKAPITULASI PER LOKASI --}}
    <div class="panel">

        <h2>Rekapitulasi per Lokasi Kerja</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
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
                                <b>
                                    {{ $row['location']?->name ?? '-' }}
                                </b>

                                <span class="sub">
                                    {{ $row['location']?->address ?? '-' }}
                                </span>
                            </td>

                            <td>
                                {{ $row['shift_count'] }} shift
                            </td>

                            <td>
                                {{ number_format($row['total_hours'], 2, ',', '.') }}
                                jam
                            </td>

                            <td>
                                {{ $row['unique_staff'] }} orang
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="empty">
                                Tidak ada data pada periode ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- REKAPITULASI BEBAN KERJA STAF --}}
    <div class="panel">

        <h2>Rekapitulasi Beban Kerja Staf</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Personel Staf</th>
                        <th>Total Shift</th>
                        <th>Total Jam</th>
                        <th>Area Penempatan</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($staffSummary as $row)

                        <tr>

                            <td>
                                <b>
                                    {{ $row['staff']?->name ?? '-' }}
                                </b>

                                <span class="sub">
                                    {{ $row['staff']?->code ?? '-' }}
                                </span>
                            </td>

                            <td>
                                {{ $row['shift_count'] }} shift
                            </td>

                            <td>
                                <b>
                                    {{ number_format($row['total_hours'], 2, ',', '.') }}
                                    jam
                                </b>
                            </td>

                            <td>
                                {{ $row['locations'] ?: '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="empty">
                                Tidak ada data pada periode ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection
