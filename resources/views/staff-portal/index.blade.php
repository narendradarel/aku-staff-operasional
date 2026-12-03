@extends('layouts.app')

@section('title', 'Jadwal Saya')

@section('content')

<div class="heading">
    <div>
        <p class="eyebrow">PORTAL MANDIRI PERSONEL</p>
        <h1>Jadwal Saya</h1>
        <p>
            Daftar penugasan shift resmi PT Artha Kembar Utama
            yang telah dipublikasikan.
        </p>
    </div>
</div>

@if (!$staff)

    <div class="alert warn">
        Akun pengguna Anda belum ditautkan ke profil data staf.
        Hubungi Admin Operasional untuk menautkan akun Anda.
    </div>

@else

    <div class="stat-grid">

        <div class="stat">
            <span>IDENTITAS STAF</span>
            <b>{{ $staff->code }}</b>
            <small>{{ $staff->name }}</small>
        </div>

        <div class="stat">
            <span>LOKASI PENUGASAN</span>
            <b>
                {{ $assignments->pluck('location_id')->unique()->count() }}
            </b>
            <small>Lokasi pada periode terpilih</small>
        </div>

        <div class="stat">
            <span>TOTAL SHIFT TERJADWAL</span>
            <b>{{ $assignments->count() }}</b>
            <small>Pada periode terpilih</small>
        </div>

        <div class="stat">
            <span>ESTIMASI JAM KERJA</span>
            <b>{{ number_format($totalHours, 2, ',', '.') }} Jam</b>
            <small>Akumulasi durasi shift</small>
        </div>

    </div>

    <div class="panel">

        @if ($errors->any())
            <div class="alert warn">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="GET"
              action="{{ route('staff-portal.index') }}"
              class="filters">

            <label class="inline">
                Dari
                <input type="date"
                       name="start_date"
                       value="{{ $startDate }}"
                       required>
            </label>

            <label class="inline">
                Sampai
                <input type="date"
                       name="end_date"
                       value="{{ $endDate }}"
                       required>
            </label>

            <button type="submit" class="btn">
                Tampilkan Jadwal
            </button>

            <a href="{{ route('staff-portal.index') }}"
               class="btn">
                Reset Filter
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Lokasi Penempatan</th>
                        <th>Shift</th>
                        <th>Jam Kerja</th>
                        <th>Durasi</th>
                        <th>Catatan</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($assignments as $item)

                        <tr>

                            <td>
                                <b>
                                    {{ $item->schedule_date->format('d-m-Y') }}
                                </b>
                            </td>

                            <td>
                                {{ $item->schedule_date->locale('id')->translatedFormat('l') }}
                            </td>

                            <td>
                                <b>
                                    {{ $item->location?->name ?? '-' }}
                                </b>

                                <span class="sub">
                                    {{ $item->location?->address ?? '-' }}
                                </span>
                            </td>

                            <td>
                                <span class="pill published">
                                    {{ $item->shift?->name ?? '-' }}
                                </span>
                            </td>

                            <td>
                                @if ($item->shift)

                                    {{ substr($item->shift->start_time, 0, 5) }}
                                    -
                                    {{ substr($item->shift->end_time, 0, 5) }}

                                    @if ($item->shift->end_time <= $item->shift->start_time)
                                        <span class="sub">
                                            Hari berikutnya
                                        </span>
                                    @endif

                                @else
                                    -
                                @endif
                            </td>

                            <td>
                                {{ number_format($durationHours[$item->id] ?? 0, 2, ',', '.') }} jam
                            </td>

                            <td>
                                {{ $item->notes ?? '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada jadwal dipublikasikan
                                untuk Anda pada rentang tanggal ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

@endif

@endsection
