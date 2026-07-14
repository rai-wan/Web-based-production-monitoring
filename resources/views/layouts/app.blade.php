<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title', 'ProTrack Production System')</title>
    
    <!-- Preconnect untuk performa font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- DNS prefetch CDN -->
    <link rel="dns-prefetch" href="https://unpkg.com">
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    
    <!-- Boxicons — load non-blocking -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet' media='print' onload="this.media='all'">
    <noscript><link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'></noscript>
    
    <!-- Custom Premium CSS -->
    <link href="/css/premium.css" rel="stylesheet">
    
    @yield('styles')
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
        
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">
                <i class='bx bx-cube-alt'></i>
            </div>
            <h2>ProTrack</h2>
        </div>

        <div class="menu">
            <a href="/dashboard" class="{{ Request::is('dashboard') ? 'active' : '' }}">
                <i class='bx bx-grid-alt'></i> Dashboard
            </a>
            <a href="/tracking" class="{{ Request::is('tracking') ? 'active' : '' }}">
                <i class='bx bx-current-location'></i> Tracking Produk
            </a>
            <a href="/produksi" class="{{ Request::is('produksi') ? 'active' : '' }}">
                <i class='bx bx-data'></i> Data Produksi
            </a>
            <a href="/target" class="{{ Request::is('target') ? 'active' : '' }}">
                <i class='bx bx-target-lock'></i> Target Produksi
            </a>
            <a href="/downtime" class="{{ Request::is('downtime') ? 'active' : '' }}">
                <i class='bx bx-error-alt'></i> Downtime
            </a>
            <a href="/laporan" class="{{ Request::is('laporan') ? 'active' : '' }}">
                <i class='bx bx-file-blank'></i> Laporan
            </a>
            <a href="/karyawan" class="{{ Request::is('karyawan') ? 'active' : '' }}">
                <i class='bx bxs-id-card'></i> Kelola Karyawan
            </a>
            <a href="/logout" style="color: #ef4444; border-top: 1px solid rgba(163,174,208,0.15); margin-top: 15px; padding-top: 15px;">
                <i class='bx bx-log-out'></i> Logout
            </a>
        </div>


    </div>

    <!-- MAIN CONTENT -->
    <div class="main" id="main">
        
        <!-- HEADER -->
        <div class="header">
            
            <div class="left-header">
                <div class="menu-toggle" onclick="toggleMenu()">
                    <i class='bx bx-menu'></i>
                </div>
                <div class="page-title">
                    <h2>@yield('title')</h2>
                    <p>Halo, {{ Auth::user()->name ?? 'Administrator' }}!</p>
                </div>
            </div>

            <div class="right-header">
                <div class="clock-widget">
                    <i class='bx bx-time-five'></i>
                    <span id="clock">00:00:00</span>
                </div>

            </div>

        </div>

        <!-- DYNAMIC CONTENT -->
        @yield('content')

    </div>

    <!-- GLOBAL SCRIPTS -->
    <script>
        // Sidebar Toggle
        function toggleMenu() {
            document.getElementById("sidebar").classList.toggle("closed");
            document.getElementById("main").classList.toggle("full");
        }

        // Clock Widget
        function updateClock() {
            const now = new Date();
            document.getElementById("clock").innerHTML = now.toLocaleTimeString('en-US', { hour12: false });
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>

    <!-- Chart.js lokal — tidak membutuhkan internet -->
    <script src="/js/chart.umd.min.js" defer></script>
    
    @yield('scripts')
</body>
</html>
