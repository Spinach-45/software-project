@extends('layouts.app')

@section('title', '註冊')

@section('content')
    <div class="form narrow">
        <h1>註冊</h1>
        <p>註冊帳號需要透過 Google 驗證。</p>
        @include('auth._google', ['label' => '使用 Google 註冊'])
        <p class="muted">註冊後需由管理員審核通過才能登入。</p>
        <p>已經有帳號？<a href="{{ route('login') }}">登入</a></p>
    </div>
@endsection
