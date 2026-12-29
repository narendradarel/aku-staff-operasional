<span class="nav-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        @switch($name)
            @case('home')<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>@break
            @case('staff')<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M18 15a7 7 0 0 1 4 6"/>@break
            @case('availability')<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 11l2 2 4-5"/>@break
            @case('location')<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>@break
            @case('shift')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
            @case('requirement')<path d="M9 4H5v17h14V4h-4M9 2h6v4H9zM9 12h6M9 16h6"/>@break
            @case('schedule')<path d="M4 5h16v16H4zM4 10h16M8 3v4M16 3v4M9 15l2 2 4-4"/>@break
            @case('report')<path d="M4 20V4M4 20h16M9 17v-5M13 17V8M17 17v-8"/>@break
        @endswitch
    </svg>
</span>
