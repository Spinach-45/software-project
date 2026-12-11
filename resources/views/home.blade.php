@extends('layouts.app')

@section('content')
    <section class="hero">
        <div>
            <h1>管院空間與排課系統</h1>
            <p>查詢管院教室、預約借用空間與物品、登記排課志願，一站完成。</p>
        </div>
        <div class="hero-logo">
            <img src="{{ asset('images/im-ncnu-logo-transparent.png') }}" alt="資訊管理學系系徽">
        </div>
    </section>

    <div class="cards">
        <a class="card" href="{{ route('spaces.index') }}">
            <h2>空間查詢</h2>
            <p>瀏覽管院教室資訊、360 全景照片與平面圖，不須登入。</p>
        </a>
        <a class="card" href="{{ route('reservations.index') }}">
            <h2>預約借用</h2>
            <p>查看教室週借用狀況，預約教室與借用物品。</p>
        </a>
        {{-- 排課只開放老師和管理員，和導覽列一致 --}}
        @auth
            @if (auth()->user()->isTeacher() || auth()->user()->isAdmin())
                <a class="card" href="{{ route('courses.index') }}">
                    <h2>志願排課</h2>
                    <p>老師登記想排課的時段，管理員統一調整。</p>
                </a>
            @endif
        @endauth
    </div>
@endsection
