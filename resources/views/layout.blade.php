<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · DBA Performance Center</title>
    <link rel="stylesheet" href="{{ asset('lab.css') }}">
    <link rel="stylesheet" href="{{ asset('dba-theme.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>

<body>
    <div class="shell">
        <aside class="sidebar" id="site-sidebar">
            <svg class="icon-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                <symbol id="icon-overview" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
                <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></symbol>
                <symbol id="icon-tune" viewBox="0 0 24 24"><path d="M3 18h18M5 15l5-5 4 3 5-8"/><circle cx="19" cy="5" r="1"/></symbol>
                <symbol id="icon-monitor" viewBox="0 0 24 24"><path d="M2 12h4l3-7 5 14 3-7h5"/></symbol>
                <symbol id="icon-report" viewBox="0 0 24 24"><path d="M6 2h9l4 4v16H6zM15 2v5h4M9 12h7M9 16h7"/></symbol>
                <symbol id="icon-list" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/></symbol>
                <symbol id="icon-bolt" viewBox="0 0 24 24"><path d="M13 2 4 13h7l-1 9 10-12h-7z"/></symbol>
            </svg><a class="brand" href="{{ route('dashboard') }}"><span
                    class="brand-mark">◫</span><span>DBA <strong>PERFORMANCE CENTER</strong><small>ORACLE SQL DIAGNOSTICS & OPTIMIZATION MONITOR</small></span></a>
            <nav id="primary-navigation" aria-label="Navigation principale"><a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"
                    href="{{ route('dashboard') }}" aria-label="Performance Overview" title="Performance Overview" @if(request()->routeIs('dashboard')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true"><use href="#icon-overview"/></svg><span>Performance Overview</span></a><span class="nav-label">DIAGNOSTICS & TUNING</span><a
                    class="{{ request()->routeIs('diagnostic') ? 'active' : '' }}" href="{{ route('diagnostic') }}" aria-label="Diagnostic SQL" title="Diagnostic SQL" @if(request()->routeIs('diagnostic')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true"><use href="#icon-search"/></svg>
                    <span>SQL Diagnostics</span></a><a class="{{ request()->routeIs('benchmark') ? 'active' : '' }}"
                    href="{{ route('benchmark') }}" aria-label="SQL Optimization" title="SQL Optimization" @if(request()->routeIs('benchmark')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true"><use href="#icon-tune"/></svg><span>SQL Optimization</span></a><a class="{{ request()->routeIs('monitoring') ? 'active' : '' }}" href="{{ route('monitoring') }}" aria-label="Database Monitoring" title="Database Monitoring" @if(request()->routeIs('monitoring')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true"><use href="#icon-monitor"/></svg><span>Database Monitoring</span></a><a class="{{ request()->routeIs('reports*') ? 'active' : '' }}" href="{{ route('reports') }}" aria-label="Reports and Export" title="Reports and Export" @if(request()->routeIs('reports*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true"><use href="#icon-report"/></svg><span>Reports & Export</span></a><span class="nav-label">WORKSHOP DATA</span><a class="{{ request()->routeIs('standard') ? 'active' : '' }}" href="{{ route('standard') }}" aria-label="Commandes standard" title="Commandes standard" @if(request()->routeIs('standard')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true"><use href="#icon-list"/></svg><span>Commandes standard</span></a><a class="{{ request()->routeIs('optimise') ? 'active' : '' }}" href="{{ route('optimise') }}" aria-label="Commandes optimisées" title="Commandes optimisées" @if(request()->routeIs('optimise')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true"><use href="#icon-bolt"/></svg><span>Commandes optimisées</span></a></nav>
            <div class="sidebar-foot">SERVICE {{ config('oracle.oracle.service_name') ?: 'N/A' }} · ORACLE WORKSPACE</div>
        </aside>
        <main class="main">
            <header class="topbar"><button type="button" id="menu-toggle" class="menu-toggle" aria-controls="site-sidebar" aria-expanded="false" aria-label="Ouvrir le menu"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg><span>Menu</span></button><span>DBA Performance Center / @yield('title')</span><span class="top-pill">{{ isset($database) ? ($database['connected'] ? '● Oracle connected' : '● Oracle unavailable') : '● Oracle workspace' }}</span></header>
            <div class="content">
                <div class="page-heading">
                    <div>
                        <p class="eyebrow">ORACLE SQL DIAGNOSTICS & OPTIMIZATION MONITOR</p>
                        <h1>@yield('title')</h1>
                        <p class="subtitle">@yield('subtitle')</p>
                    </div>
                </div>@yield('content')
            </div>
        </main>
    </div>
    <script>
        const menuButton = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('site-sidebar');
        const menuLabel = menuButton.querySelector('span');
        function closeMenu() {
            sidebar.classList.remove('is-open');
            menuButton.setAttribute('aria-expanded', 'false');
            menuButton.setAttribute('aria-label', 'Ouvrir le menu');
            menuLabel.textContent = 'Menu';
        }
        menuButton.addEventListener('click', () => {
            const open = sidebar.classList.toggle('is-open');
            menuButton.setAttribute('aria-expanded', String(open));
            menuButton.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
            menuLabel.textContent = open ? 'Fermer' : 'Menu';
        });
        sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeMenu();
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 600) closeMenu();
        });
    </script>
</body>

</html>
