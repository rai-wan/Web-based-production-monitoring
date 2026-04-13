<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Production System')</title>
    
    <!-- Premium Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- Boxicons for modern icons -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
        </div>

        <a href="#" class="logout">
            <i class='bx bx-log-out-circle'></i> Logout
        </a>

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
                    <p>Good morning, Ikhwan!</p>
                </div>
            </div>

            <div class="right-header">
                <div class="clock-widget">
                    <i class='bx bx-time-five'></i>
                    <span id="clock">00:00:00</span>
                </div>
                <div class="profile">
                    <!-- Placeholder avatar from Unsplash -->
                    <img src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80" alt="Avatar">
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

    @yield('scripts')
</body>
</html>
