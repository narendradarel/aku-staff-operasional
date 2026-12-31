@extends('layouts.app')
@section('title', $shift->exists ? 'Ubah Shift' : 'Tambah Shift')
@section('content')
    @php($hasPublishedAssignments = $hasPublishedAssignments ?? false)
    <div class="heading">
        <div>
            <h1>{{ $shift->exists ? 'Ubah Shift' : 'Tambah Shift' }}</h1>
            <p>Jam selesai yang lebih awal dari jam mulai dianggap berakhir pada hari berikutnya.</p>
        </div>
    </div>
    <div class="panel narrow">
        @if($hasPublishedAssignments)
            <div class="note">
                Jam dikunci karena shift ini sudah dipakai pada jadwal terpublikasi.
                <a href="{{ route('shifts.create') }}">Tambah shift baru</a> untuk memakai jam berbeda pada periode berikutnya.
            </div>
        @endif
        <form method="post" action="{{ $shift->exists ? route('shifts.update', $shift) : route('shifts.store') }}">@csrf
            @if($shift->exists)@method('PUT')@endif
            <label>Nama Shift<input name="name" required value="{{ old('name', $shift->name) }}"></label>
            <div class="form-grid">
                @foreach(['start_time' => 'Mulai', 'end_time' => 'Selesai'] as $field => $label)
                    @php($time = substr($shift->{$field} ?? ($field === 'start_time' ? '07:00' : '15:00'), 0, 5))
                    <label>{{ $label }}
                        <input type="time" name="{{ $field }}" required @readonly($hasPublishedAssignments)
                            value="{{ $hasPublishedAssignments ? $time : old($field, $time) }}">
                    </label>
                @endforeach
            </div>
            <label>Status Shift<select name="is_active">
                    <option value="1" @selected(old('is_active', $shift->is_active ?? true))>Aktif</option>
                    <option value="0" @selected(!old('is_active', $shift->is_active ?? true))>Nonaktif</option>
                </select></label>
            <div class="actions top-gap"><button class="btn primary">Simpan</button><a class="btn"
                    href="{{ route('shifts.index') }}">Batal</a></div>
        </form>
    </div>
@endsection
