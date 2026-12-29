@extends('layouts.app')
@section('title', $staff->exists ? 'Ubah Staf' : 'Tambah Staf')
@section('content')
    <div class="heading">
        <div>
            <p class="eyebrow">DATA INDUK</p>
            <h1>{{ $staff->exists ? 'Ubah Staf' : 'Tambah Staf' }}</h1>
            <p>Masukkan identitas staf sesuai data yang telah diperiksa.</p>
        </div>
    </div>
    <div class="panel narrow">
        <form method="post" action="{{ $staff->exists ? route('staff.update', $staff) : route('staff.store') }}">@csrf
            @if($staff->exists)@method('PUT')@endif
            <div class="form-grid"><label>Kode Staf<input name="code" required maxlength="25"
                        value="{{ old('code', $staff->code) }}" placeholder="STF-001"></label><label>Nama Staf<input
                        name="name" required maxlength="150" value="{{ old('name', $staff->name) }}"></label><label>Nomor
                    Telepon<input name="phone" value="{{ old('phone', $staff->phone) }}"></label><label>Keahlian<input
                        name="skill" value="{{ old('skill', $staff->skill) }}" placeholder="Layanan Kebersihan"></label></div>
            @unless($staff->exists)
                <h2 class="top-gap">Akun Masuk Staf</h2>
                <label>Email
                    <input type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                           autocomplete="off">
                </label>
                <div class="form-grid">
                    <label>Kata sandi (minimal 8 karakter)
                        <input type="password" name="password" required minlength="8" autocomplete="new-password">
                    </label>
                    <label>Konfirmasi kata sandi
                        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                    </label>
                </div>
            @endunless
            <div class="actions top-gap"><button class="btn primary">Simpan</button><a class="btn"
                    href="{{ route('staff.index') }}">Batal</a></div>
        </form>
    </div>
@endsection
