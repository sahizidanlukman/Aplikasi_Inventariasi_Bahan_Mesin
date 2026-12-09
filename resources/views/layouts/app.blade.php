@php
    use App\Support\UiHelper;

    $authUser = auth()->user();
    $roleKey = $roleKey ?? ($authUser?->role ?? 'admin');
    $jabKey = $jabKey ?? ($authUser ? $authUser->jabatanKey() : '');
    $userName = $authUser?->nama ?? ($demoUserName ?? 'Pengguna Demo');
    $userNim = $authUser?->mahasiswa?->nim ?? '';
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
        <button class="sb-close" id="sbClose" aria-label="Tutup menu">&#10005;</button>

        <div class="sb-brand">Inventaris Lab</div>

        <div class="sb-user-top">
            <div class="sb-avatar">{{ mb_substr($userName, 0, 1) }}</div>
            <div class="sb-user-top-info">
                <div class="sb-user-name">
                    {{ $userName }}
                    @if($userNim !== '')
                        <br><small>{{ $userNim }}</small>
                    @endif
                </div>
                <div class="sb-user-role">{{ $themeInfo['role_short'] }} &middot; {{ $labName }}</div>
            </div>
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
                            <span class="sb-link-text">{{ $item['label'] }}</span>
                            @if($bCount > 0)
                                <span class="sb-badge" title="{{ $bCount }} tugas menunggu">{{ $bCount }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="sb-footer">
            <form action="{{ UiHelper::routeUrl('logout') }}" method="post" class="sb-logout-form">
                @csrf
                <button type="submit" class="sb-logout-btn">&#8594; Keluar</button>
            </form>
        </div>
    </aside>

    <main>
        <div class="page-head">
            <button class="sb-toggle" id="sbToggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="sidebar">
                <span class="sb-hamburger"></span>
                <span class="sb-hamburger"></span>
                <span class="sb-hamburger"></span>
            </button>
            <div class="page-head-left">
                <h1>{{ $title }}</h1>
                <span class="mod-pill">{{ $themeInfo['modul'] }}</span>
            </div>
            <div class="page-head-right">
                <span class="context-label">
                    {{ $themeInfo['role_short'] }}
                    @if($userNim !== '')
                        &middot; {{ $userName }} &middot; {{ $userNim }}
                    @else
                        &middot; {{ $labName }}
                    @endif
                </span>
                @hasSection('header_cta')
                    @yield('header_cta')
                @endif
            </div>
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
