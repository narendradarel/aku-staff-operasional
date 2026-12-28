@extends('layouts.app')
@section('title','Ketersediaan Harian')
@section('content')
<div class="heading">
    <div>
        <p class="eyebrow">PEMANTAUAN HARIAN</p>
        <h1>Ketersediaan Staf</h1>
        <p>Admin memperbarui status berdasarkan laporan staf harian. Sumber laporan dapat berasal dari komunikasi operasional.</p>
    </div>
</div>


<div class="panel">
    <form method="get" class="filters">
        <label class="inline">Tanggal <input type="date" name="date" value="{{ $date }}" required></label>
        <label class="inline">Status
            <select name="status">
                <option value="">Semua status</option>
                @foreach(['available' => 'Tersedia', 'scheduled' => 'Sudah Terjadwal', 'leave' => 'Izin/Cuti', 'unavailable' => 'Berhalangan', 'unknown' => 'Belum Dilaporkan'] as $v => $l)
                    <option value="{{ $v }}" @selected($filterStatus === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </label>
        <label class="inline">Cari <input type="search" name="q" value="{{ $q }}" placeholder="Nama / kode staf"></label>
        <button class="btn">Tampilkan</button>
        @if($filterStatus !== '' || $q !== '')
            <a href="{{ route('availability.index', ['date' => $date]) }}" class="btn subtle">Reset</a>
        @endif
    </form>


    <div class="note">
        Status <b>Tersedia</b> berarti staf siap ditugaskan pada tanggal terpilih. Staf yang sudah punya jadwal aktif otomatis ditandai <b>Sudah Terjadwal</b> beserta lokasi dan shiftnya.
    </div>


    <form action="{{ route('availability.update') }}" method="post">
        @csrf
        @method('PUT')
        <input type="hidden" name="date" value="{{ $date }}">
        <div class="bulk-bar">
            <button type="button" class="btn" id="mark_all_available">✓ Tandai semua Tersedia</button>
            <span class="muted small" id="mark_all_status" role="status">Hanya mengubah staf yang Belum Dilaporkan pada daftar ini.</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Staf</th>
                        <th>Status pada {{ $date }}</th>
                        <th>Jam yang terjadwal</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staff as $person)
                        @php($row = $availability->get($person->id))
                        @php($personBookings = $booked->get($person->id, collect()))
                        <tr>
                            <td>
                                <b>{{ $person->name }}</b>
                                <small class="sub">{{ $person->code }}</small>
                            </td>
                            <td>
                                @if($personBookings->isNotEmpty())
                                    <span class="pill scheduled">Sudah Terjadwal</span>
                                    @foreach($personBookings as $b)
                                        <span class="sub">{{ $b->location->name }} · {{ $b->shift->name }}</span>
                                    @endforeach
                                    @if($row && $row->status !== 'available')
                                        <span class="sub red">Perhatian: status harian tercatat {{ ['leave' => 'Izin/Cuti', 'unavailable' => 'Berhalangan'][$row->status] ?? $row->status }}</span>
                                    @endif
                                    <input type="hidden" name="records[{{ $person->id }}][status]"
                                        value="{{ old("records.{$person->id}.status", $row?->status ?? 'available') }}">
                                @else
                                    <select name="records[{{ $person->id }}][status]">
                                        @foreach([
                                            'unknown' => 'Belum Dilaporkan',
                                            'available' => 'Tersedia',
                                            'leave' => 'Izin/Cuti',
                                            'unavailable' => 'Berhalangan'
                                        ] as $value => $label)
                                            <option value="{{ $value }}" @selected(old("records.{$person->id}.status", $row?->status ?? 'unknown') === $value)>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </td>
                            <td>
                                @forelse($personBookings as $item)
                                    <div>
                                        <span class="pill {{ $item->status }}">{{ $item->shift->name }}</span>
                                        {{ substr($item->shift->start_time, 0, 5) }}–{{ substr($item->shift->end_time, 0, 5) }} · {{ $item->location->name }}
                                    </div>
                                @empty
                                    <span class="muted">Belum terjadwal pada tanggal ini</span>
                                @endforelse
                            </td>
                            <td>
                                <input
                                    name="records[{{ $person->id }}][notes]"
                                    value="{{ old("records.{$person->id}.notes", $row?->notes) }}"
                                    placeholder="Catatan harian"
                                >
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">Tidak ada staf yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="save-bar">
            <button class="btn primary" type="submit">Simpan Ketersediaan Harian</button>
        </div>
    </form>
</div>


<div class="note top-gap">
    Jika staf mendadak izin setelah dijadwalkan, ubah statusnya kemudian periksa ulang draf atau jadwal terpublikasi. Sistem tidak diam-diam menghapus jadwal lama.
</div>
<script>
    document.getElementById('mark_all_available').addEventListener('click', () => {
        const unreported = [...document.querySelectorAll('select[name^="records["]')]
            .filter(select => select.value === 'unknown');
        unreported.forEach(select => select.value = 'available');
        document.getElementById('mark_all_status').textContent = unreported.length
            ? `${unreported.length} staf ditandai Tersedia. Klik "Simpan Ketersediaan Harian" agar tersimpan.`
            : 'Tidak ada staf berstatus Belum Dilaporkan.';
    });
</script>
@endsection
