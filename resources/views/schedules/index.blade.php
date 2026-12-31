@extends('layouts.app')
@section('title', 'Buat Jadwal')
@section('content')
<div class="heading">
    <div>
        <p class="eyebrow">PENJADWALAN OTOMATIS</p>
        <h1>Buat &amp; Kelola Jadwal Shift</h1>
        <p>Susun penjadwalan berdasarkan matriks kebutuhan lokasi dan laporan ketersediaan harian staf.</p>
    </div>
    <div class="actions">
        <a href="{{ route('schedules.print', ['date' => $filterDate ?: ($selectedBatch?->start_date?->toDateString() ?? today()->toDateString())]) }}"
           target="_blank" class="btn">
            Cetak Jadwal Harian
        </a>
    </div>
</div>


<div class="schedule-top">
    <div class="panel">
        <h2>Buat Periode Jadwal Baru</h2>
        <form method="POST" action="{{ route('schedules.batches.store') }}" class="batch-form">
            @csrf
            <div class="batch-form-title">
                <label for="title">Nama Periode Jadwal</label>
            <input id="title" type="text" name="title" value="{{ old('title', 'Jadwal Operasional Minggu Ini') }}" required>
            </div>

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

            <button type="submit" class="btn primary top-gap">Buat Jadwal Otomatis</button>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head batch-list-heading">
            <div>
                <h2>Daftar Periode Jadwal</h2>
                <p class="muted small">Pilih periode untuk memuat detail jadwal di bawah.</p>
            </div>
            @if($selectedBatch)
                <span class="selection-hint">✓ Periode aktif: <b>{{ $selectedBatch->title }}</b></span>
            @endif
        </div>
        <div class="table-wrap batch-table">
            <table>
                <thead>
                    <tr>
                        <th>Periode Jadwal</th>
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
                            <td>{{ $b->start_date->translatedFormat('d M Y') }} – {{ $b->end_date->translatedFormat('d M Y') }}</td>
                            <td><span class="pill {{ $b->status }}">{{ strtoupper(__('status.'.$b->status)) }}</span></td>
                            <td>
                                <div class="actions">
                                    @if($selectedBatch?->id === $b->id)
                                        <span class="btn small selected-batch" aria-current="page">✓ Sedang Dibuka</span>
                                    @else
                                        <a href="{{ route('schedules.index', ['batch_id' => $b->id]) }}" class="btn small">
                                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Buka Jadwal
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('schedules.batches.destroy', $b) }}"
                                          data-confirm="Hapus periode &quot;{{ $b->title }}&quot; beserta semua penugasan staf di dalamnya?"
                                          onsubmit="return confirm(this.dataset.confirm)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn small danger-outline" title="Hapus periode jadwal"
                                                aria-label="Hapus periode {{ $b->title }}">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada periode jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($selectedBatch)
    @php
        $percent = $requiredTotal > 0 ? min(100, round(($filledCount / $requiredTotal) * 100)) : 0;
    @endphp
    <div class="panel">
        <div class="panel-head">
            <div>
                <p style="font-size: 16px; font-weight: 700; color: #1e3330; margin-bottom: 8px;">
                    Periode Aktif · Detail yang Sedang Ditampilkan </p>
                <h2>{{ $selectedBatch->title }} <span class="pill {{ $selectedBatch->status }}">{{ strtoupper(__('status.'.$selectedBatch->status)) }}</span></h2>
                <p class="muted small">
                    Periode {{ $selectedBatch->start_date->translatedFormat('d M Y') }} s.d. {{ $selectedBatch->end_date->translatedFormat('d M Y') }}
                    · Terisi {{ $filledCount }} dari {{ $requiredTotal }} posisi yang dibutuhkan ({{ $percent }}%)
                </p>
                <p class="batch-context-note">Semua filter, posisi kosong, dan aksi penempatan di bawah berlaku untuk periode ini.</p>
            </div>
            <div class="actions">
                @if($selectedBatch->status === 'draft')
                    <form method="POST" action="{{ route('schedules.batches.regenerate', $selectedBatch) }}"
                          onsubmit="return confirm('Susun ulang jadwal? Semua penugasan pada periode ini, termasuk yang Anda pilih sendiri, akan dihapus lalu disusun ulang otomatis.')">
                        @csrf
                        <button type="submit" class="btn">Susun Ulang</button>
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
                <strong>Kekurangan personel: {{ collect($shortageSlots)->sum('shortage') }} posisi di {{ count($shortageSlots) }} jadwal shift belum terisi.</strong>
                <ul>
                    @foreach($shortageSlots as $slot)
                        <li>
                            <span>{{ $slot['date'] }} · {{ $slot['location'] }} ({{ $slot['shift'] }}): kurang {{ $slot['shortage'] }} dari {{ $slot['required'] }} personel.</span>
                            <button type="button" class="btn small primary" onclick="openAssignModal(@js($slot))">＋ Tugaskan Staf</button>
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
            <button type="submit" class="btn primary">Terapkan</button>
                @if($filterDate !== '' || $filterLocation !== '')
                <a href="{{ route('schedules.index', ['batch_id' => $selectedBatch->id]) }}" class="btn subtle">Atur Ulang</a>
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
                                @if($slot['required'] > 0)
                                    <span class="pill {{ $slot['shortage'] > 0 ? 'shortage' : 'complete' }}">{{ $slot['assigned'] }}/{{ $slot['required'] }} terisi{{ $slot['shortage'] > 0 ? ' · kurang '.$slot['shortage'] : '' }}</span>
                                @else
                                    <span class="pill">{{ $slot['assigned'] }} penugasan tersimpan</span>
                                @endif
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
                                    <button type="button" class="btn small primary" onclick="openAssignModal(@js($rowSlot))">＋ Tugaskan Staf</button>
                                @endif
                                @if($slot['assignments']->isNotEmpty())
                                @php
                                    $editSlot = [
                                        'date' => $slot['date'],
                                        'location' => $slot['location'],
                                        'shift' => $slot['shift'],
                                        'assignments' => $slot['assignments']->map(fn ($assignment) => [
                                            'id' => $assignment->id,
                                            'staff_id' => $assignment->staff_id,
                                            'code' => $assignment->staff->code,
                                            'name' => $assignment->staff->name,
                                            'notes' => $assignment->notes,
                                        ])->values(),
                                    ];
                                @endphp
                                <button type="button" class="btn small" onclick="openEditModal(@js($editSlot))">
                                    Ganti Staf
                                </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Belum ada kebutuhan staf pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <dialog id="editAssignmentDialog" class="dialog">
        <div class="dialog-head">
            <h3>Ubah Penugasan Staf</h3>
            <button type="button" class="btn dialog-close" onclick="document.getElementById('editAssignmentDialog').close()"><span aria-hidden="true">✕</span> Tutup</button>
        </div>
        <form id="editAssignmentForm" method="POST">
            @csrf
            @method('PUT')
            <div id="editContext" class="assign-context"></div>

            <label for="edit_assignment">Staf yang diganti</label>
            <select id="edit_assignment" onchange="selectReplacedStaff()"></select>

            <label id="combo_label" for="combo_toggle">Pilih staf pengganti</label>
            <div class="combo" id="combo">
                <button type="button" id="combo_toggle" class="combo-toggle" aria-expanded="false"
                        aria-controls="combo_panel" onclick="toggleCombo()">
                    <span id="combo_value"></span>
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <div id="combo_panel" class="combo-panel" hidden>
                    <input id="edit_staff_search" type="search" placeholder="Cari nama atau kode staf"
                           aria-label="Cari staf pengganti" autocomplete="off" oninput="renderReplacementOptions()">
                    <div id="combo_options" class="combo-options"></div>
                </div>
            </div>
            <input type="hidden" id="modal_staff_id" name="staff_id">
            <p class="muted small">Pilihan hanya berisi staf berstatus Tersedia pada tanggal ini yang belum ada di shift ini.</p>

            <label for="modal_notes">Catatan Penyesuaian</label>
            <input id="modal_notes" type="text" name="notes" placeholder="Alasan penggantian (opsional)">

            <div class="actions dialog-actions top-gap">
                <button type="button" class="btn subtle" onclick="document.getElementById('editAssignmentDialog').close()">Batal</button>
                <button id="edit_assignment_submit" type="submit" class="btn primary">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    <dialog id="assignStaffDialog" class="dialog assign-dialog">
        <div class="dialog-head">
            <h3>Tugaskan Staf Secara Manual</h3>
            <button type="button" class="btn dialog-close" onclick="document.getElementById('assignStaffDialog').close()"><span aria-hidden="true">✕</span> Tutup</button>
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
            <div id="assign_empty_help" class="alert warn assign-empty" hidden>
                <span>Belum ada staf yang bisa dipilih. Ketersediaan mungkin belum diisi, atau staf yang tersedia sudah punya jadwal bentrok.</span>
                <a id="assign_availability_link" class="btn primary">Isi Ketersediaan</a>
            </div>
            <div id="assign_candidates" class="candidate-list" onchange="updateAssignCandidates()"></div>
            <p id="assign_selection" class="muted small" role="status"></p>
            <p class="muted small">Hanya staf berstatus Tersedia tanpa jadwal bentrok pada tanggal shift yang dapat dipilih.</p>
            <label for="assign_notes">Catatan Penempatan</label>
            <input id="assign_notes" type="text" name="notes" maxlength="255" placeholder="Catatan untuk semua staf terpilih (opsional)">
            <div class="actions dialog-actions top-gap">
                <button type="button" class="btn subtle" onclick="document.getElementById('assignStaffDialog').close()">Batal</button>
                <button id="assign_submit" type="submit" class="btn primary" disabled>Simpan Penempatan</button>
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
            document.getElementById('assign_empty_help').hidden =
                (candidateSlots[key] || []).some(s => s.status === 'available' && !s.conflict);
            document.getElementById('assign_availability_link').href =
                `{{ route('availability.index') }}?date=${encodeURIComponent(slot.date)}`;
            updateAssignCandidates();
            document.getElementById('assignStaffDialog').showModal();
        }

        let editAssignments = [];

        function chooseReplacement(id, label) {
            document.getElementById('modal_staff_id').value = id;
            document.getElementById('combo_value').textContent = label;
            document.getElementById('edit_assignment_submit').disabled = id === '';
        }

        function toggleCombo(open = document.getElementById('combo_panel').hidden) {
            document.getElementById('combo_panel').hidden = !open;
            document.getElementById('combo_toggle').setAttribute('aria-expanded', open);

            if (open) {
                const search = document.getElementById('edit_staff_search');
                search.value = '';
                renderReplacementOptions();
                search.focus();
                document.getElementById('combo').scrollIntoView({block: 'nearest'});
            }
        }

        function renderReplacementOptions() {
            const term = document.getElementById('edit_staff_search').value.trim().toLowerCase();
            const current = editAssignments[document.getElementById('edit_assignment').selectedIndex];
            const assignedIds = editAssignments.map(assignment => String(assignment.staff_id));
            const choices = replacementStaff
                .filter(person => !assignedIds.includes(String(person.id)))
                .map(person => ({id: person.id, label: `${person.code} — ${person.name}`}));

            if (replacementStaff.some(person => String(person.id) === String(current.staff_id))) {
                choices.unshift({id: current.staff_id, label: `Tetap ${current.name} (hanya ubah catatan)`});
            }

            const matches = choices.filter(choice => choice.label.toLowerCase().includes(term));
            const list = document.getElementById('combo_options');

            list.replaceChildren(...matches.map(choice => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'combo-option';
                option.textContent = choice.label;
                option.addEventListener('click', () => {
                    chooseReplacement(choice.id, choice.label);
                    toggleCombo(false);
                    document.getElementById('combo_toggle').focus();
                });
                return option;
            }));

            if (matches.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'empty';
                empty.textContent = choices.length ? 'Tidak ada nama atau kode yang cocok.' : 'Tidak ada staf pengganti yang tersedia.';
                list.append(empty);
            }
        }

        function selectReplacedStaff() {
            const current = editAssignments[document.getElementById('edit_assignment').selectedIndex];
            const form = document.getElementById('editAssignmentForm');
            form.action = '{{ route('schedules.assignments.update', ['assignment' => '__ID__']) }}'.replace('__ID__', current.id);
            document.getElementById('modal_notes').value = current.notes ?? '';
            chooseReplacement('', 'Pilih staf pengganti');
            toggleCombo(false);
        }

        function openEditModal(slot) {
            editAssignments = slot.assignments;
            replacementStaff = replacementStaffByDate[slot.date] || [];
            document.getElementById('editContext').innerHTML = `
                <b>${esc(slot.date)} · ${esc(slot.location)}</b>
                <span>${esc(slot.shift)}</span>`;
            document.getElementById('edit_assignment')
                .replaceChildren(...editAssignments.map(a => new Option(`${a.code} — ${a.name}`, a.id)));
            selectReplacedStaff();
            document.getElementById('editAssignmentDialog').showModal();
        }

        const combo = document.getElementById('combo');

        combo.addEventListener('keydown', event => {
            if (document.getElementById('combo_panel').hidden) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                toggleCombo(false);
                document.getElementById('combo_toggle').focus();
            } else if (event.key === 'Enter' && event.target.id === 'edit_staff_search') {
                event.preventDefault();
                combo.querySelector('.combo-option')?.click();
            }
        });

        document.getElementById('editAssignmentDialog').addEventListener('click', event => {
            if (!combo.contains(event.target) && !event.target.closest('label')) {
                toggleCombo(false);
            }
        });
    </script>
@endif
@endsection
