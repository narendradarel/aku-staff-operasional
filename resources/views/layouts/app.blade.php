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
            ['dashboard', 'dashboard', 'home', 'Beranda'],
            ['staff.index', 'staff.*', 'staff', 'Data Staf'],
            ['availability.index', 'availability.*', 'availability', 'Ketersediaan'],
            ['locations.index', 'locations.*', 'location', 'Lokasi Kerja'],
            ['shifts.index', 'shifts.*', 'shift', 'Jam Shift'],
            ['requirements.index', 'requirements.*', 'requirement', 'Kebutuhan Staf'],
            ['schedules.index', 'schedules.*', 'schedule', 'Buat Jadwal'],
            ['reports.index', 'reports.*', 'report', 'Laporan'],
        ] : [
            ['staff-portal.index', 'staff-portal.*', 'schedule', 'Jadwal Saya'],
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
                            @include('layouts.icon', ['name' => $icon]){{ $label }}
                        </a>
                    @endif
                @endforeach
            </nav>
            <form class="sidebar-bottom" action="{{ route('logout') }}" method="post">
                @csrf
                <button class="logout" type="submit">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    Keluar Akun
                </button>
            </form>
        </aside>
        <main class="main">
            <header class="topbar">
                <span class="topbar-location"><span>PT Artha Kembar Utama</span><b>@yield('title', 'Beranda')</b></span>
                <div class="current-user">{{ $user->name }} <span class="role-pill">{{ $user->role === 'admin' ? 'ADMIN' : 'STAF' }}</span></div>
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
            <footer class="footer">AKU StaffOps — Sistem Pemantauan Ketersediaan dan Penjadwalan Shift · Proyek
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
    <script>
        // Tabel yang tidak muat diubah menjadi susunan kartu, sehingga tidak perlu digeser
        document.querySelectorAll('.content .table-wrap').forEach(wrap => {
            const headings = [...wrap.querySelectorAll('thead th')].map(th => th.childNodes[0]?.textContent.trim() ?? '');
            wrap.querySelectorAll('tbody tr').forEach(row => [...row.cells].forEach((cell, index) => {
                if (cell.colSpan === 1) cell.dataset.label = headings[index];
            }));

            let lastWidth = 0;
            new ResizeObserver(() => {
                if (wrap.clientWidth === lastWidth) return;
                lastWidth = wrap.clientWidth;
                wrap.classList.remove('stacked');
                wrap.classList.toggle('stacked', wrap.scrollWidth > wrap.clientWidth + 1);
            }).observe(wrap);
        });
    </script>
    @stack('scripts')
</body>

</html>
