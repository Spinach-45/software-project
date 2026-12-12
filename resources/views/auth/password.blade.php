@extends('layouts.app')

@section('title', '修改密碼')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="form narrow">
        @csrf
        @method('PUT')
        <h1>修改密碼</h1>
        <p class="muted">帳號：{{ auth()->user()->email }}</p>
        <label>目前的密碼 <input type="password" name="current_password" required autocomplete="current-password" autofocus></label>
        <label>新密碼（至少 8 個字） <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>再輸入一次新密碼 <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <button type="submit">修改密碼</button>
    </form>
@endsection
