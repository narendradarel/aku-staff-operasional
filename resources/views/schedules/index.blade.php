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
        <div class="panel-head batch-list-heading">
            <div>
                <h2>Daftar Batch Jadwal</h2>
                <p class="muted small">Pilih batch untuk memuat detail jadwal di bawah.</p>
            </div>
            @if($selectedBatch)
                <span class="selection-hint">✓ Batch aktif: <b>{{ $selectedBatch->title }}</b></span>
            @endif
        </div>
        <div class="table-wrap batch-table">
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
                                @if($selectedBatch?->id === $b->id)
                                    <span class="sub selected-row-label">Sedang dibuka di bawah</span>
                                @endif
                            </td>
                            <td>{{ $b->start_date->format('d M Y') }} – {{ $b->end_date->format('d M Y') }}</td>
                            <td><span class="pill {{ $b->status }}">{{ strtoupper($b->status) }}</span></td>
                            <td>
                                <div class="actions">
                                    @if($selectedBatch?->id === $b->id)
                                        <span class="btn small selected-batch" aria-current="page">✓ Sedang Dibuka</span>
                                    @else
                                        <a href="{{ route('schedules.index', ['batch_id' => $b->id]) }}" class="btn small">
                                            Buka Batch →
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('schedules.batches.destroy', $b) }}"
                                          data-confirm="Hapus batch &quot;{{ $b->title }}&quot; beserta semua penugasan staf di dalamnya?"
                                          onsubmit="return confirm(this.dataset.confirm)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn small danger-outline" title="Hapus batch"
                                                aria-label="Hapus batch {{ $b->title }}">&times;</button>
                                    </form>
                                </div>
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
                <p class="eyebrow batch-detail-label">BATCH AKTIF · DETAIL YANG SEDANG DITAMPILKAN</p>
                <h2>{{ $selectedBatch->title }} <span class="pill {{ $selectedBatch->status }}">{{ strtoupper($selectedBatch->status) }}</span></h2>
                <p class="muted small">
                    Periode {{ $selectedBatch->start_date->format('d M Y') }} s.d. {{ $selectedBatch->end_date->format('d M Y') }}
                    · Terisi {{ $filledCount }} dari {{ $requiredTotal }} kebutuhan slot ({{ $percent }}%)
                </p>
                <p class="batch-context-note">Semua filter, slot kosong, dan aksi penempatan di bawah berlaku untuk batch ini.</p>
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

        {{-- Peringatan kontekstual: dihitung ulang setiap render, hilang otomatis saat kebutuhan terpenuhi --}}
        @if($shortageSlots)
            <div class="alert warn">
                <strong>Kekurangan personel: {{ collect($shortageSlots)->sum('shortage') }} posisi di {{ count($shortageSlots) }} slot belum terisi.</strong>
                <ul>
                    @foreach($shortageSlots as $slot)
                        <li>
                            <span>{{ $slot['date'] }} · {{ $slot['location'] }} ({{ $slot['shift'] }}): kurang {{ $slot['shortage'] }} dari {{ $slot['required'] }} personel.</span>
                            <button type="button" class="btn small primary" onclick="openAssignModal(@js($slot))">＋ Assign Staf</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @elseif($scheduleSlots)
            <div class="alert success">Seluruh kebutuhan personel pada tampilan ini sudah terpenuhi.</div>
        @endif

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
                    @forelse($scheduleSlots as $slot)
                        @php
                            $rowSlot = collect($slot)->except('assignments')->all();
                            $item = $slot['assignments']->first() ?? (object) [
                                'shift' => (object) ['start_time' => $slot['start_time'], 'end_time' => $slot['end_time']],
                            ];
                        @endphp
                        <tr class="{{ $slot['assigned'] === 0 ? 'slot-empty' : ($slot['shortage'] > 0 ? 'slot-partial' : 'slot-ok') }}">
                            <td><b>{{ $slot['date'] }}</b></td>
                            <td>{{ $slot['location'] }}</td>
                            <td>
                                {{ $slot['shift'] }}
                                <span class="sub">{{ substr($item->shift->start_time, 0, 5) }}–{{ substr($item->shift->end_time, 0, 5) }}</span>
                            </td>
                            <td>
                                <span class="pill {{ $slot['shortage'] > 0 ? 'shortage' : 'complete' }}">{{ $slot['assigned'] }}/{{ $slot['required'] }} terisi{{ $slot['shortage'] > 0 ? ' · kurang '.$slot['shortage'] : '' }}</span>
                                @forelse($slot['assignments'] as $item)
                                    <span class="sub">{{ $item->staff->name }} ({{ $item->staff->code }})</span>
                                @empty
                                    <span class="sub red">Belum ada staf ditempatkan</span>
                                @endforelse
                            </td>
                            <td>
                                @forelse($slot['assignments'] as $item)
                                    <span class="sub">{{ $item->notes ?: '-' }}</span>
                                @empty
                                    -
                                @endforelse
                            </td>
                            <td>
                                @if($slot['shortage'] > 0)
                                    <button type="button" class="btn small primary" onclick="openAssignModal(@js($rowSlot))">＋ Assign Staf</button>
                                @endif
                                @if($slot['assignments']->isNotEmpty())
                                <button type="button" class="btn small"
                                    onclick="openEditModal({{ $item->id }}, {{ $item->staff_id }}, @js($slot['date']), @js($item->notes ?? ''))">
                                    Ganti Staf
                                </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Belum ada slot kebutuhan pada filter ini.</td></tr>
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
            <label for="edit_staff_search">Cari staf pengganti</label>
            <input id="edit_staff_search" type="search" placeholder="Ketik nama atau kode staf"
                   autocomplete="off" oninput="filterReplacementStaff()" autofocus>
            <label for="modal_staff_id">Pilih Personel Pengganti</label>
            <select id="modal_staff_id" name="staff_id" required></select>
            <p class="muted small">Pilihan mencakup staf aktif berstatus Tersedia pada <b id="edit_shift_date"></b>.</p>

            <label for="modal_notes">Catatan Penyesuaian</label>
            <input id="modal_notes" type="text" name="notes" placeholder="Alasan penggantian (opsional)">

            <div class="actions top-gap">
                <button id="edit_assignment_submit" type="submit" class="btn primary">Simpan Perubahan</button>
                <button type="button" class="btn subtle" onclick="document.getElementById('editAssignmentDialog').close()">Batal</button>
            </div>
        </form>
    </dialog>

    <dialog id="assignStaffDialog" class="dialog assign-dialog">
        <div class="dialog-head">
            <h3>Assign Staf Manual</h3>
            <button type="button" class="btn small subtle" onclick="document.getElementById('assignStaffDialog').close()">&times;</button>
        </div>
        <div id="assignContext" class="assign-context"></div>
        <form method="POST" action="{{ route('schedules.batches.assign', $selectedBatch) }}">
            @csrf
            <input type="hidden" name="schedule_date" id="assign_date">
            <input type="hidden" name="location_id" id="assign_location_id">
            <input type="hidden" name="shift_id" id="assign_shift_id">
            <div class="modal-filters">
                <label>Filter status
                    <select id="assign_status_filter" onchange="updateAssignCandidates()">
                        <option value="">Semua status</option>
                        <option value="available">Tersedia</option>
                        <option value="leave">Izin/Cuti</option>
                        <option value="unavailable">Berhalangan</option>
                        <option value="unknown">Belum dilaporkan</option>
                    </select>
                </label>
                <label>Cari nama / kode
                    <input id="assign_search" type="search" placeholder="Ketik nama atau kode" oninput="updateAssignCandidates()">
                </label>
            </div>
            <div id="assign_candidates" class="candidate-list" onchange="updateAssignCandidates()"></div>
            <p id="assign_selection" class="muted small" role="status"></p>
            <p class="muted small">Hanya staf berstatus Tersedia tanpa jadwal bentrok pada tanggal shift yang dapat dipilih.</p>
            <label for="assign_notes">Catatan Penempatan</label>
            <input id="assign_notes" type="text" name="notes" maxlength="255" placeholder="Catatan untuk semua staf terpilih (opsional)">
            <div class="actions top-gap">
                <button id="assign_submit" type="submit" class="btn primary" disabled>Simpan Penempatan</button>
                <button type="button" class="btn subtle" onclick="document.getElementById('assignStaffDialog').close()">Batal</button>
            </div>
        </form>
    </dialog>

    <script>
        const candidateSlots = @js($candidateSlots);
        const replacementStaffByDate = @js($replacementStaffByDate);
        const statusLabels = {
            available: 'Tersedia',
            leave: 'Izin/Cuti',
            unavailable: 'Berhalangan',
            unknown: 'Belum diisi',
        };

        let assignLimit = 0;
        let replacementStaff = [];

        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
        }

        function updateAssignCandidates() {
            const status = document.getElementById('assign_status_filter').value;
            const term = document.getElementById('assign_search').value.trim().toLowerCase();
            const box = document.getElementById('assign_candidates');
            const selectedCount = box.querySelectorAll('input:checked').length;
            let hasVisibleCandidate = false;

            for (const option of box.querySelectorAll('input[type="checkbox"]')) {
                const row = option.closest('label');
                const matchesFilter = (!status || row.dataset.status === status) && row.dataset.search.includes(term);
                row.hidden = !option.checked && !matchesFilter;
                option.disabled = row.dataset.status !== 'available'
                    || option.hasAttribute('data-conflict')
                    || (!option.checked && selectedCount >= assignLimit);
                row.classList.toggle('disabled', option.disabled);
                hasVisibleCandidate ||= !row.hidden;
            }

            box.querySelector('.empty').hidden = hasVisibleCandidate;
            document.getElementById('assign_selection').textContent = `${selectedCount} dari maksimal ${assignLimit} staf dipilih.`;
            document.getElementById('assign_submit').disabled = selectedCount === 0;
        }

        function openAssignModal(slot) {
            const key = `${slot.date}-${slot.location_id}-${slot.shift_id}`;
            assignLimit = slot.shortage;
            document.getElementById('assign_status_filter').value = '';
            document.getElementById('assign_search').value = '';
            document.getElementById('assign_date').value = slot.date;
            document.getElementById('assign_location_id').value = slot.location_id;
            document.getElementById('assign_shift_id').value = slot.shift_id;
            document.getElementById('assignContext').innerHTML = `
                <b>${esc(slot.date)} · ${esc(slot.location)}</b>
                <span>${esc(slot.shift)} (${esc(slot.start_time)}–${esc(slot.end_time)})</span>
                <strong>Sisa kekurangan: ${slot.shortage} staf</strong>`;

            const box = document.getElementById('assign_candidates');
            box.innerHTML = (candidateSlots[key] || []).map(s => `
                <label class="candidate" data-status="${esc(s.status)}" data-search="${esc(`${s.name} ${s.code}`.toLowerCase())}">
                    <input type="checkbox" name="staff_ids[]" value="${s.id}" ${s.conflict ? 'data-conflict' : ''}>
                    <span><b>${esc(s.code)} — ${esc(s.name)}</b>
                        <span class="pill ${esc(s.status)}">${statusLabels[s.status] || esc(s.status)}</span>
                        ${s.conflict ? '<span class="pill shortage">Bentrok jadwal</span>' : ''}
                        ${s.note ? `<small>Keterangan: ${esc(s.note)}</small>` : ''}
                    </span>
                </label>`).join('') + '<p class="empty" hidden>Tidak ada staf yang cocok dengan filter.</p>';
            box.scrollTop = 0;
            updateAssignCandidates();
            document.getElementById('assignStaffDialog').showModal();
        }

        function filterReplacementStaff(selectedId = document.getElementById('modal_staff_id').value) {
            const search = document.getElementById('edit_staff_search').value.trim().toLowerCase();
            const select = document.getElementById('modal_staff_id');
            const matches = replacementStaff.filter(person => `${person.name} ${person.code}`.toLowerCase().includes(search));
            let placeholder = 'Pilih staf tersedia';
            if (replacementStaff.length === 0) {
                placeholder = 'Tidak ada staf tersedia pada tanggal ini';
            } else if (matches.length === 0) {
                placeholder = 'Tidak ada nama atau kode yang cocok';
            }

            select.replaceChildren(new Option(placeholder, ''));
            for (const person of matches) {
                select.add(new Option(`${person.code} — ${person.name}`, person.id));
            }

            if (matches.some(person => String(person.id) === String(selectedId))) {
                select.value = selectedId;
            }

            document.getElementById('edit_assignment_submit').disabled = matches.length === 0;
        }

        function openEditModal(assignmentId, staffId, date, notes) {
            const form = document.getElementById('editAssignmentForm');
            form.action = '{{ route('schedules.assignments.update', ['assignment' => '__ID__']) }}'.replace('__ID__', assignmentId);
            replacementStaff = replacementStaffByDate[date] || [];
            document.getElementById('edit_staff_search').value = '';
            document.getElementById('edit_shift_date').textContent = date;
            filterReplacementStaff(staffId);
            document.getElementById('modal_notes').value = notes;
            document.getElementById('editAssignmentDialog').showModal();
        }
    </script>
@endif
@endsection
