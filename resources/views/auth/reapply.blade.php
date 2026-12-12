@extends('layouts.app')

@section('title', '重新申請帳號')

@section('content')
    <form method="POST" action="{{ route('reapply') }}" class="form narrow">
        @csrf
        <h1>重新申請帳號</h1>
        <p class="muted">帳號：{{ $user->email }}</p>
        <div class="alert error">
            你的帳號申請已被管理員退回。
            @if ($user->rejection_reason)
                <br>退回原因：{{ $user->rejection_reason }}
            @endif
        </div>
        <p>請依照退回原因修改資料，再重新送出申請，管理員審核通過後就能登入。</p>
        <label>姓名 <input type="text" name="name" value="{{ old('name', $user->name) }}" required autofocus></label>
        <label>電話號碼 <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required maxlength="30" autocomplete="tel" placeholder="例如：0912-345-678"></label>
        <label>身分
            <select name="role">
                <option value="user" @selected(old('role', $user->role) === 'user')>一般使用者（學生、職員）</option>
                <option value="teacher" @selected(old('role', $user->role) === 'teacher')>老師</option>
            </select>
        </label>
        <button type="submit">重新送出申請</button>
    </form>
@endsection
