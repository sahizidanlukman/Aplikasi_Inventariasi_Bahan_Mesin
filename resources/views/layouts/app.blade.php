@php
    use App\Support\UiHelper;

    $authUser = auth()->user();
    $roleKey = $roleKey ?? ($authUser?->role ?? 'admin');
    $jabKey = $jabKey ?? ($authUser ? $authUser->jabatanKey() : '');
    $userName = $authUser?->nama ?? ($demoUserName ?? 'Pengguna Demo');
    $userNim = $authUser?->mahasiswa?->nim ?? '';
    $userInitials = UiHelper::userInitials($userName);
    $labName = session('active_lab', UiHelper::DEFAULT_LAB);
    $activeKey = $activeKey ?? '';
    $title = $title ?? UiHelper::APP_NAME;

    $themeInfo = UiHelper::roleThemeMeta($roleKey, $activeKey, $jabKey);
    $menuGroups = UiHelper::menuGroups($roleKey, $jabKey);
    $badges = UiHelper::sidebarBadges($authUser);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - {{ UiHelper::APP_NAME }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @stack('styles')
</head>
<body class="app role-{{ $roleKey }} jab-{{ $jabKey }}"
      style="--theme:{{ $themeInfo['theme'] }};--theme-box:{{ $themeInfo['box'] }};--theme-soft:{{ $themeInfo['soft'] }};--theme-border:{{ $themeInfo['border'] }}">

<div class="sb-overlay" id="sbOverlay" aria-hidden="true"></div>

<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <div class="sb-brand">
            <div class="sb-brand-inner">
                <svg class="brand-gear" viewBox="0 0 36 36" width="32" height="32" aria-hidden="true">
                    <path d="M18 3.5l2.2 3.1a11.5 11.5 0 0 1 3.7 1.5l3.6-.9 2.2 3.8-2.5 2.8c.4 1.2.6 2.5.6 3.8l3.2 2-1.4 4.1-3.8-.3a11.5 11.5 0 0 1-2.6 3l.4 3.7-4.1 1.4-2.1-3.1a11.5 11.5 0 0 1-4-.2l-2.4 2.9-3.9-1.8.8-3.6a11.5 11.5 0 0 1-2.4-3.1l-3.7.1L2.7 18l3.1-2.1" fill="#1B3B82"/>
                    <path d="M5.8 15.9a11.5 11.5 0 0 1 1.6-3.7l-1.1-3.6 3.6-2.4 2.9 2.4a11.5 11.5 0 0 1 3.8-.7l1.4-3.4h4.2l.8 3.6-8.9 8.9z" fill="#F97316"/>
                    <circle cx="18" cy="18" r="6.8" fill="#FFFFFF"/>
                    <path d="M12.2 15.5l9.5-5.5 2.2 2.2-9.5 5.5z" fill="#F97316"/>
                </svg>
                <div class="sb-brand-text">
                    <strong>Inventaris Lab</strong>
                    <span>Teknik Mesin POLBAN</span>
                </div>
            </div>
            <button class="sb-close" id="sbClose" type="button" aria-label="Tutup menu">&#10005;</button>
        </div>

        <nav class="sb-nav" aria-label="Menu utama">
            @foreach($menuGroups as $groupTitle => $groupItems)
                <div class="sb-group">
                    <div class="sb-group-title">{{ $groupTitle }}</div>
                    @foreach($groupItems as $key => $item)
                        @php
                            $isOn = ($key === $activeKey);
                            $bCount = $badges[$key] ?? 0;
                        @endphp
                        <a href="{{ UiHelper::routeUrl($item['route']) }}" @if($isOn) class="on" aria-current="page" @endif>
                            <span class="sb-link-main">
                                {!! UiHelper::menuIcon($item['icon'] ?? 'box') !!}
                                <span class="sb-link-text">{{ $item['label'] }}</span>
                            </span>
                            @if($bCount > 0)
                                <span class="sb-badge" title="{{ $bCount }} menunggu">{{ $bCount }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="sb-footer">
            <form action="{{ UiHelper::routeUrl('logout') }}" method="post" class="sb-logout-form">
                @csrf
                <button type="submit" class="sb-logout-btn">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <button class="sb-toggle" id="sbToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="sidebar">
                    <span class="sb-hamburger"></span>
                    <span class="sb-hamburger"></span>
                    <span class="sb-hamburger"></span>
                </button>
                <span class="mod-pill">{{ $themeInfo['modul'] }}</span>
            </div>

            <div class="topbar-right">
                <div class="topbar-user">
                    <div class="topbar-avatar" aria-hidden="true">{{ $userInitials }}</div>
                    <div class="topbar-user-info">
                        <div class="topbar-user-name">{{ $userName }}</div>
                        <div class="topbar-user-role">
                            {{ $themeInfo['role_short'] }}
                            &middot;
                            {{ $userNim !== '' ? $userNim : $labName }}
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main>
            <div class="page-head">
                <div class="page-head-left">
                    <h1>{{ $title }}</h1>
                </div>
                @hasSection('header_cta')
                    <div class="page-head-right">
                        @yield('header_cta')
                    </div>
                @endif
            </div>

            @if(session('ok'))
                <p class="flash ok" role="status">{{ session('ok') }}</p>
            @endif
            @if(session('warn'))
                <p class="flash warn" role="status">{{ session('warn') }}</p>
            @endif
            @if(session('bad'))
                <p class="flash bad" role="alert">{{ session('bad') }}</p>
            @endif
            @if($errors->any())
                <div class="flash bad" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
(function(){
    var toggle   = document.getElementById('sbToggle');
    var sidebar  = document.getElementById('sidebar');
    var overlay  = document.getElementById('sbOverlay');
    var closeBtn = document.getElementById('sbClose');
    function openSidebar(){
        sidebar.classList.add('open');
        overlay.classList.add('show');
        toggle.setAttribute('aria-expanded','true');
        document.body.classList.add('sb-open');
    }
    function closeSidebar(){
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        toggle.setAttribute('aria-expanded','false');
        document.body.classList.remove('sb-open');
    }
    if(toggle)   toggle.addEventListener('click', openSidebar);
    if(overlay)  overlay.addEventListener('click', closeSidebar);
    if(closeBtn) closeBtn.addEventListener('click', closeSidebar);
    var links = sidebar ? sidebar.querySelectorAll('a') : [];
    links.forEach(function(a){ a.addEventListener('click', closeSidebar); });
})();
</script>
@stack('scripts')
</body>
</html>
