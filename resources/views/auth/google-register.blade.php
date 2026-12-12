@extends('layouts.app')

@section('title', '完成註冊')

@section('content')
    <form method="POST" action="{{ route('auth.google.register') }}" class="form narrow">
        @csrf
        <h1>完成註冊</h1>
        <p class="muted">Google 帳號：{{ $profile['email'] }}</p>
        <label>姓名 <input type="text" name="name" value="{{ old('name', $profile['name']) }}" required autofocus></label>
        <label>電話號碼 <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" placeholder="例如：0912-345-678"></label>
        <label>身分
            <select name="role">
                <option value="user" @selected(old('role') === 'user')>一般使用者（學生、職員）</option>
                <option value="teacher" @selected(old('role') === 'teacher')>老師</option>
            </select>
        </label>
        <button type="submit">送出註冊</button>
        <p class="muted">註冊後需由管理員審核通過才能登入。</p>
    </form>
@endsection
