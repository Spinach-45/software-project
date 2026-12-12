@extends('layouts.app')

@section('title', '沒有權限')

@section('content')
    <section class="forbidden">
        <h1>沒有權限</h1>
        @if (request()->is('courses', 'courses/*'))
            <p>志願排課限<strong>老師</strong>與管理員使用，你目前的帳號身分（{{ auth()->check() ? \App\Models\User::ROLES[auth()->user()->role] : '訪客' }}）不能進入這個頁面。</p>
            <p class="muted">如果你是老師但帳號身分不對，請聯絡系辦或管理員協助調整。</p>
        @else
            <p>{{ $exception->getMessage() ?: '你沒有權限使用這個功能' }}</p>
        @endif
        <div class="actions">
            <a class="button" href="{{ route('home') }}">回首頁</a>
            @auth
                <a class="button" href="{{ route('reservations.index') }}">前往預約借用</a>
            @endauth
        </div>
    </section>
@endsection
