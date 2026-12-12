@extends('layouts.app')

@section('title', '登入')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="form narrow">
        @csrf
        <h1>登入</h1>
        @php($intendedPath = parse_url((string) session('url.intended'), PHP_URL_PATH) ?? '')
        @if (str_starts_with($intendedPath, '/courses'))
            <div class="alert todo">志願排課限老師（與管理員）使用，請先用老師帳號登入，登入後會回到排課頁。</div>
        @elseif (str_starts_with($intendedPath, '/reservations'))
            <div class="alert todo">預約借用需要登入，登入後會回到預約頁。</div>
        @endif
        <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <label>密碼 <input type="password" name="password" required></label>
        <label class="inline"><input type="checkbox" name="remember"> 記住我</label>
        <button type="submit">登入</button>
        @include('auth._google', ['label' => '使用 Google 登入'])
        <p>還沒有帳號？<a href="{{ route('register') }}">註冊</a></p>
    </form>
@endsection
