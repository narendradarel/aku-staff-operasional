<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — AKU StaffOps</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=aku">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-screen login-page">
    <main class="login-layout">
        <div class="login-visual">
            <img src="{{ asset('images/cleaning-service-login.webp') }}"
                 alt="Tampak depan kantor PT Artha Kembar Utama" fetchpriority="high">
        </div>

        <section class="login-panel" aria-labelledby="login-heading">
            <div class="login-brand">
                <img src="{{ asset('images/Artha.png') }}" alt="" width="64" height="64">
                <div>
                    <strong>AKU StaffOps</strong>
                    <span>PT Artha Kembar Utama</span>
                </div>
            </div>

            <h1 id="login-heading">Masuk ke StaffOps</h1>
            <p class="login-description">Gunakan akun admin atau staf untuk mengakses jadwal kerja.</p>

            @if($errors->any())
                <div class="alert danger" role="alert">{{ $errors->first() }}</div>
            @endif

            <form class="login-form" method="POST" action="{{ route('login.submit') }}">
                @csrf
                <div>
                    <label for="login_email">Email</label>
                    <input id="login_email" type="email" name="email" value="{{ old('email') }}"
                           autocomplete="username" required>
                </div>
                <div>
                    <label for="login_password">Kata sandi</label>
                    <div class="password-field">
                        <input id="login_password" type="password" name="password" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" aria-controls="login_password" aria-pressed="false">Lihat</button>
                    </div>
                </div>
                <button class="btn primary full" type="submit">Masuk</button>
            </form>
        </section>
    </main>
    <script>
        document.querySelector('.password-toggle').addEventListener('click', event => {
            const input = document.getElementById('login_password');
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            event.currentTarget.textContent = reveal ? 'Sembunyikan' : 'Lihat';
            event.currentTarget.setAttribute('aria-pressed', reveal);
        });
    </script>
</body>
</html>
