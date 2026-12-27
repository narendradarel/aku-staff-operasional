<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AKU StaffOps') — PT Artha Kembar Utama</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=aku">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>
    @php
        $user = auth()->user();
        $navigation = $user->role === 'admin' ? [
            ['dashboard', 'dashboard', '▦', 'Dashboard'],
            ['staff.index', 'staff.*', '♙', 'Data Staf'],
            ['availability.index', 'availability.*', '◷', 'Ketersediaan'],
            ['locations.index', 'locations.*', '⌖', 'Lokasi Kerja'],
            ['shifts.index', 'shifts.*', '◫', 'Definisi Shift'],
            ['requirements.index', 'requirements.*', '▤', 'Kebutuhan Staf'],
            ['schedules.index', 'schedules.*', '✣', 'Generate & Jadwal'],
            ['reports.index', 'reports.*', '▥', 'Laporan'],
        ] : [
            ['staff-portal.index', 'staff-portal.*', '▤', 'Jadwal Saya'],
        ];
    @endphp
    <div class="shell">
        <aside class="sidebar">
            <div class="brand">
                <img class="brand-mark" src="{{ asset('images/Artha.png') }}" alt="" width="42" height="42">
                <span><b>AKU StaffOps</b><small>PT Artha Kembar Utama</small></span>
            </div>
            <nav class="sidebar-nav" aria-label="Navigasi utama">
                @foreach($navigation as [$route, $pattern, $icon, $label])
                    @if(Route::has($route))
                        @php($active = request()->routeIs($pattern))
                        <a @class(['nav-link', 'on' => $active]) href="{{ route($route) }}"
                           @if($active) aria-current="page" @endif>
                            <span class="nav-icon" aria-hidden="true">{{ $icon }}</span>{{ $label }}
                        </a>
                    @endif
                @endforeach
            </nav>
            <form class="sidebar-bottom" action="{{ route('logout') }}" method="post">
                @csrf
                <button class="logout" type="submit"><span aria-hidden="true">↪</span> Keluar</button>
            </form>
        </aside>
        <main class="main">
            <header class="topbar">
                <span class="topbar-location"><span>PT Artha Kembar Utama</span><b>@yield('title', 'Dashboard')</b></span>
                <div class="current-user">{{ $user->name }} <span class="role-pill">{{ strtoupper($user->role) }}</span></div>
            </header>
            <div class="content">
                @if(session('success'))
                <div class="alert success">✓ {{ session('success') }}</div>@endif
                @if($errors->any())
                    <div class="alert danger"><b>Periksa kembali data:</b>
                        <ul>@foreach($errors->all() as $error)
                        <li>{{ $error }}</li>@endforeach
                        </ul>
                </div>@endif
                @yield('content')
            </div>
            <footer class="footer">AKU StaffOps — Sistem Monitoring Ketersediaan dan Penjadwalan Shift · Proyek
                penelitian</footer>
        </main>
    </div>
    <script>
        if (window.matchMedia('(max-width: 760px)').matches) {
            const navigation = document.querySelector('.sidebar-nav');
            const activeLink = navigation.querySelector('[aria-current="page"]');

            if (activeLink) {
                navigation.scrollLeft = activeLink.offsetLeft - (navigation.clientWidth - activeLink.offsetWidth) / 2;
            }
        }
    </script>
    @stack('scripts')
</body>

</html>
