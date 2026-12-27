<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses ditolak</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-screen">
    <main class="login-card">
        <h1>Akses ditolak (403)</h1>
        @auth
            <p>Anda sedang masuk sebagai <strong>{{ auth()->user()->role === 'admin' ? 'Admin' : 'Staf' }}</strong>.
                Halaman ini memerlukan izin berbeda.</p>
            <div class="actions">
                <a class="btn primary" href="{{ route(auth()->user()->role === 'admin' ? 'dashboard' : 'staff-portal.index') }}">
                    {{ auth()->user()->role === 'admin' ? 'Ke Dashboard' : 'Ke Jadwal Saya' }}
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn">Ganti Akun</button>
                </form>
            </div>
        @else
            <p>Masuk dengan akun yang memiliki akses ke halaman ini.</p>
            <a class="btn primary" href="{{ route('login') }}">Masuk</a>
        @endauth
    </main>
</body>
</html>
