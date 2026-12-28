@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
    <div class="heading">
        <div>
            <p class="eyebrow">RINGKASAN OPERASIONAL</p>
            <h1>Beranda</h1>
            <p>Pantau data ketersediaan dan penugasan staf pada
                {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}.</p>
        </div>@if(Route::has('schedules.index'))<a class="btn primary" href="{{ route('schedules.index') }}">✣ Buat
        Jadwal</a>@endif
    </div>
    <details class="panel guide" id="usage_guide" open>
        <summary>Baru pertama kali? Ikuti urutan kerja ini</summary>
        <ol>
            @foreach([
                ['staff.index', 'Data Staf', 'Daftarkan petugas beserta akunnya.'],
                ['locations.index', 'Lokasi Kerja', 'Tambahkan tempat penugasan.'],
                ['shifts.index', 'Jam Shift', 'Atur jam mulai dan selesai.'],
                ['requirements.index', 'Kebutuhan Staf', 'Isi jumlah staf per lokasi dan shift.'],
                ['availability.index', 'Ketersediaan', 'Catat siapa yang bisa bertugas.'],
                ['schedules.index', 'Buat Jadwal', 'Susun jadwal secara otomatis.'],
                ['schedules.index', 'Publikasikan', 'Periksa, lalu tampilkan ke staf.'],
            ] as [$route, $label, $description])
                <li>
                    <a href="{{ route($route) }}">
                        <span class="guide-number">{{ $loop->iteration }}</span>
                        <b>{{ $label }}</b>
                        <small>{{ $description }}</small>
                    </a>
                </li>
            @endforeach
        </ol>
    </details>
    <script>
        const usageGuide = document.getElementById('usage_guide');
        usageGuide.open = localStorage.getItem('usageGuideClosed') !== '1';
        usageGuide.addEventListener('toggle', () => localStorage.setItem('usageGuideClosed', usageGuide.open ? '0' : '1'));
    </script>
    <div class="stat-grid">
        @foreach([
            [route('staff.index'), 'Staf Aktif', $staffCount, 'Data induk staf', 'Lihat data staf'],
            [route('availability.index', ['date' => $date]), 'Tersedia Hari Ini', $availableCount, 'Status laporan harian', 'Lihat ketersediaan'],
            [route('schedules.index', ['date' => $date]), 'Penugasan Hari Ini', $assignmentCount, 'Draf + terpublikasi', 'Lihat jadwal'],
            [route('schedules.index'), 'Draf Menunggu Publikasi', $draftCount, 'Perlu ditinjau', 'Tinjau jadwal'],
        ] as [$url, $label, $value, $note, $action])
            <a class="stat stat-link" href="{{ $url }}"><span>{{ $label }}</span><b>{{ $value }}</b><small>{{ $note }}</small><em>{{ $action }} →</em></a>
        @endforeach
    </div>
    <div class="panel">
        <h2>Pemenuhan Kebutuhan Staf</h2>
        <p class="muted">Total posisi terjadwal: <b>{{ $assignmentCount }}</b> dari <b>{{ $requiredCount }}</b> kebutuhan
            yang terkonfigurasi.</p>
        <div class="progress">
            <div style="width:{{ $requiredCount ? min(100, round($assignmentCount / $requiredCount * 100)) : 0 }}%"></div>
        </div>
        <p class="small muted">Indikator ini berdasarkan seluruh kebutuhan aktif, bukan angka hasil evaluasi perusahaan.</p>
    </div>
    <div class="panel">
        <div class="panel-head">
            <h2>Penugasan Hari Ini</h2>@if(Route::has('schedules.index'))<a
            href="{{ route('schedules.index', ['date' => $date]) }}">Lihat Semua →</a>@endif
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Staf</th>
                        <th>Lokasi</th>
                        <th>Shift</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td>{{ $assignment->staff->name }}</td>
                            <td>{{ $assignment->location->name }}</td>
                            <td>{{ $assignment->shift->name }}
                                ({{ substr($assignment->shift->start_time, 0, 5) }}–{{ substr($assignment->shift->end_time, 0, 5) }})
                            </td>
                            <td><span
                                    class="pill {{ $assignment->status }}">{{ $assignment->status === 'draft' ? 'Draf' : 'Terpublikasi' }}</span>
                            </td>
                        </tr>
                    @empty<tr>
                        <td colspan="4" class="empty">Belum ada penugasan hari ini. Buka menu Buat Jadwal.</td>
                    </tr>@endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection