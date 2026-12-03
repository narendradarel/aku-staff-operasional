@extends('layouts.app')
@section('title', 'Generate & Jadwal')
@section('content')
<div class="heading">
    <div>
        <p class="eyebrow">PENJADWALAN OTOMATIS</p>
        <h1>Generate &amp; Jadwal Shift</h1>
        <p>Susun penjadwalan berdasarkan matriks kebutuhan lokasi dan laporan ketersediaan harian staf.</p>
    </div>
    <div class="actions">
        <a href="{{ route('schedules.print', ['date' => $filterDate ?: ($selectedBatch?->start_date?->toDateString() ?? today()->toDateString())]) }}"
           target="_blank" class="btn">
            Cetak Jadwal Harian
        </a>
    </div>
</div>

@if(session('shortages'))
    <div class="alert warn">
        <strong>Peringatan Kekurangan Personel:</strong>
        <ul>
            @foreach(session('shortages') as $msg)
                <li>{{ $msg }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="two-col">
    <div class="panel">
        <h2>Buat Batch Penjadwalan Baru</h2>
        <form method="POST" action="{{ route('schedules.batches.store') }}">
            @csrf
            <label for="title">Nama Periode / Batch</label>
            <input id="title" type="text" name="title" value="{{ old('title', 'Jadwal Operasional Minggu Ini') }}" required>

            <div class="form-grid">
                <div>
                    <label for="start_date">Tanggal Mulai</label>
                    <input id="start_date" type="date" name="start_date" value="{{ old('start_date', today()->toDateString()) }}" required>
                </div>
                <div>
                    <label for="end_date">Tanggal Selesai</label>
                    <input id="end_date" type="date" name="end_date" value="{{ old('end_date', today()->addDays(2)->toDateString()) }}" required>
                </div>
            </div>

            <button type="submit" class="btn primary top-gap">Generate Jadwal Otomatis</button>
        </form>
    </div>

    <div class="panel">
        <h2>Daftar Batch Jadwal</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Periode Batch</th>
                        <th>Rentang Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $b)
                        <tr>
                            <td>
                                <b>{{ $b->title }}</b>
                                <span class="sub">{{ $b->assignments_count }} penugasan</span>
                            </td>
                            <td>{{ $b->start_date->format('d M Y') }} – {{ $b->end_date->format('d M Y') }}</td>
                            <td><span class="pill {{ $b->status }}">{{ strtoupper($b->status) }}</span></td>
                            <td>
                                <a href="{{ route('schedules.index', ['batch_id' => $b->id]) }}" class="btn small {{ $selectedBatch?->id === $b->id ? 'primary' : '' }}">
                                    Buka
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada batch penjadwalan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($selectedBatch)
    @php
        $filledCount = $selectedBatch->assignments->count();
        $percent = $requiredTotal > 0 ? min(100, round(($filledCount / $requiredTotal) * 100)) : 0;
    @endphp
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>{{ $selectedBatch->title }} <span class="pill {{ $selectedBatch->status }}">{{ strtoupper($selectedBatch->status) }}</span></h2>
                <p class="muted small">
                    Periode {{ $selectedBatch->start_date->format('d M Y') }} s.d. {{ $selectedBatch->end_date->format('d M Y') }}
                    · Terisi {{ $filledCount }} dari {{ $requiredTotal }} kebutuhan slot ({{ $percent }}%)
                </p>
            </div>
            <div class="actions">
                @if($selectedBatch->status === 'draft')
                    <form method="POST" action="{{ route('schedules.batches.regenerate', $selectedBatch) }}">
                        @csrf
                        <button type="submit" class="btn">Generate Ulang</button>
                    </form>
                    <form method="POST" action="{{ route('schedules.batches.publish', $selectedBatch) }}" onsubmit="return confirm('Publikasikan jadwal ini agar dapat dilihat staf?')">
                        @csrf
                        <button type="submit" class="btn primary">Publikasikan Jadwal</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="progress" style="margin:12px 0 18px">
            <div style="width: {{ $percent }}%"></div>
        </div>

        <form method="GET" action="{{ route('schedules.index') }}" class="filters">
            <input type="hidden" name="batch_id" value="{{ $selectedBatch->id }}">
            <label class="inline">Tanggal <input type="date" name="date" value="{{ $filterDate }}"></label>
            <label class="inline">Lokasi
                <select name="location_id">
                    <option value="">Semua Lokasi</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) $filterLocation === (string) $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn">Filter</button>
            @if($filterDate !== '' || $filterLocation !== '')
                <a href="{{ route('schedules.index', ['batch_id' => $selectedBatch->id]) }}" class="btn subtle">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Lokasi Kerja</th>
                        <th>Shift &amp; Jam</th>
                        <th>Personel Staf</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $item)
                        <tr>
                            <td><b>{{ $item->schedule_date->format('Y-m-d') }}</b></td>
                            <td>{{ $item->location->name }}</td>
                            <td>
                                {{ $item->shift->name }}
                                <span class="sub">{{ substr($item->shift->start_time, 0, 5) }}–{{ substr($item->shift->end_time, 0, 5) }}</span>
                            </td>
                            <td>
                                <b>{{ $item->staff->name }}</b>
                                <span class="sub">{{ $item->staff->code }}</span>
                            </td>
                            <td>{{ $item->notes ?? '-' }}</td>
                            <td>
                                <button type="button" class="btn small"
                                    onclick="openEditModal({{ $item->id }}, {{ $item->staff_id }}, @js($item->notes ?? ''))">
                                    Ganti Staf
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Belum ada penugasan pada filter ini. Pastikan ketersediaan staf sudah diisi di menu Ketersediaan Harian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <dialog id="editAssignmentDialog" class="dialog">
        <div class="dialog-head">
            <h3>Ubah Penugasan Staf</h3>
            <button type="button" class="btn small subtle" onclick="document.getElementById('editAssignmentDialog').close()">&times;</button>
        </div>
        <form id="editAssignmentForm" method="POST">
            @csrf
            @method('PUT')
            <label for="modal_staff_id">Pilih Personel Pengganti</label>
            <select id="modal_staff_id" name="staff_id" required>
                @foreach($staffList as $st)
                    <option value="{{ $st->id }}">{{ $st->code }} — {{ $st->name }}</option>
                @endforeach
            </select>

            <label for="modal_notes">Catatan Penyesuaian</label>
            <input id="modal_notes" type="text" name="notes" placeholder="Alasan penggantian (opsional)">

            <div class="actions top-gap">
                <button type="submit" class="btn primary">Simpan Perubahan</button>
                <button type="button" class="btn subtle" onclick="document.getElementById('editAssignmentDialog').close()">Batal</button>
            </div>
        </form>
    </dialog>

    <script>
        function openEditModal(assignmentId, staffId, notes) {
            const form = document.getElementById('editAssignmentForm');
            form.action = '{{ route('schedules.assignments.update', ['assignment' => '__ID__']) }}'.replace('__ID__', assignmentId);
            document.getElementById('modal_staff_id').value = staffId;
            document.getElementById('modal_notes').value = notes;
            document.getElementById('editAssignmentDialog').showModal();
        }
    </script>
@endif
@endsection
