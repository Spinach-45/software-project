<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '首頁') | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/im-ncnu-logo-transparent.png') }}">
    {{-- 網址加上檔案修改時間當版本號：CSS 一改，瀏覽器就會重新下載，不會卡在舊的快取 --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: '1' }}">
    @stack('head')
</head>
<body>
<header class="site-header">
    <div class="header-inner header-top">
        <a class="brand" href="{{ route('home') }}">
            <img src="{{ asset('images/im-ncnu-logo-transparent.png') }}" alt="資訊管理學系系徽">
            <span class="brand-text">
                <strong>國立暨南國際大學 資訊管理學系</strong>
                <span>National Chi Nan University Department of Information Management</span>
            </span>
        </a>
        <div class="account">
            @auth
                <span>{{ auth()->user()->name }}（{{ \App\Models\User::ROLES[auth()->user()->role] }}）</span>
                @unless (auth()->user()->google_id)
                    <a href="{{ route('password.edit') }}">修改密碼</a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link">登出</button>
                </form>
            @else
                <a href="{{ route('login') }}">登入</a>
                <a href="{{ route('register') }}">註冊</a>
            @endauth
        </div>
    </div>
    <nav class="main-nav">
        <div class="header-inner">
            <a href="{{ route('spaces.index') }}" @class(['active' => request()->routeIs('spaces.*')])>空間查詢</a>
            @guest
                {{-- 訪客也看得到入口，點了會先導到登入頁，登入後回到原本要去的頁面 --}}
                <a href="{{ route('reservations.index') }}">預約借用</a>
                <a href="{{ route('courses.index') }}" title="限老師使用，請先登入">排課<small class="nav-note">（限老師）</small></a>
            @endguest
            @auth
                <a href="{{ route('reservations.index') }}" @class(['active' => request()->routeIs('reservations.*')])>預約借用</a>
                @if (auth()->user()->isTeacher() || auth()->user()->isAdmin())
                    <a href="{{ route('courses.index') }}" @class(['active' => request()->routeIs('courses.*')])>排課</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <span class="nav-group">管理：
                        <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>帳號</a>
                        <a href="{{ route('admin.rooms.index') }}" @class(['active' => request()->routeIs('admin.rooms.*')])>教室</a>
                        <a href="{{ route('admin.reservations.index') }}" @class(['active' => request()->routeIs('admin.reservations.*')])>預約</a>
                        <a href="{{ route('admin.items.index') }}" @class(['active' => request()->routeIs('admin.items.*')])>設備</a>
                        <a href="{{ route('admin.courses.index') }}" @class(['active' => request()->routeIs('admin.courses.*')])>課程</a>
                    </span>
                @endif
            @endauth
        </div>
    </nav>
</header>

<main class="container">
    @if (session('status'))
        <div class="alert success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>

<footer class="site-footer">
    <div class="header-inner">
        <p>國立暨南國際大學資訊管理學系</p>
        <p>National Chi Nan University Department of Information Management</p>
        <p>地址：545301 南投縣埔里鎮大學路470號管理學院439室資訊管理學系</p>
        <p>電話：<a href="tel:049-2910960">049-2910960</a>　Email：<a href="mailto:im@mail.ncnu.edu.tw">im@mail.ncnu.edu.tw</a></p>
        <p class="copyright">© 2026 軟體工程期末專案・管院空間與排課系統</p>
    </div>
</footer>
@stack('scripts')
</body>
</html>
