<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AKU StaffOps') — PT Artha Kembar Utama</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>
    <div class="shell">
        <aside class="sidebar">
            <div class="brand"><span class="brand-mark">AK</span><span><b>AKU StaffOps</b><small>PT Artha Kembar
                        Utama</small></span></div>
            <div class="nav-cap">MENU</div>

            <footer class="footer">AKU StaffOps — Sistem Monitoring Ketersediaan dan Penjadwalan Shift · Proyek
                penelitian</footer>
        </main>
    </div>
    @stack('scripts')
</body>

</html>