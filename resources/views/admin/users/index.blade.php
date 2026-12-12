@extends('layouts.app')

@section('title', '帳號審核')

@section('content')
    <h1>帳號審核</h1>

    @if ($mailProblem)
        <div class="alert todo">退回通知信目前寄不出去：{{ $mailProblem }}。帳號一樣可以退回，被退回的人登入時會看到原因。</div>
    @endif
    <form method="POST" action="{{ route('admin.users.mail-test') }}" class="inline-form">
        @csrf
        <input type="email" name="to" value="{{ old('to', str_ends_with(auth()->user()->email, '@example.com') ? '' : auth()->user()->email) }}"
               placeholder="收測試信的信箱，例如自己的 Gmail" aria-label="收測試信的信箱" required>
        <button type="submit">寄測試信</button>
        <span class="muted">確認退回通知信寄得出去（退回通知一律寄到被退回帳號的 Email）。已退回的帳號改了退回原因再儲存，會重寄一次通知信。</span>
    </form>

    <form method="GET" action="{{ route('admin.users.index') }}" class="user-search">
        <input type="search" name="q" value="{{ $keyword }}" placeholder="搜尋姓名、Email 或電話" aria-label="搜尋帳號">
        <select name="role" aria-label="角色">
            <option value="">所有角色</option>
            @foreach (\App\Models\User::ROLES as $value => $label)
                <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit">搜尋</button>
        @if ($keyword !== '' || $role !== '')
            <a href="{{ route('admin.users.index') }}">清除搜尋</a>
        @endif
    </form>

    @foreach (['待審核' => $pending, '所有帳號' => $others] as $heading => $users)
        <h2>{{ $heading }}（{{ $users->count() }}）</h2>
        <table>
            <thead><tr><th>姓名</th><th>Email</th><th>電話</th><th>註冊時間</th><th>角色</th><th>狀態</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                        <td>
                            {{ $user->name }}
                            @if ($user->status === 'pending' && $user->reapplied_at)
                                <span class="muted">（{{ $user->reapplied_at->format('m/d H:i') }} 退回後重新申請）</span>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->phone ?? '—' }}</td>
                        <td>{{ $user->created_at->format('Y-m-d H:i') }}</td>
                        <td>
                            <select name="role" form="user-{{ $user->id }}">
                                @foreach (\App\Models\User::ROLES as $value => $label)
                                    <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="status" form="user-{{ $user->id }}" class="js-user-status" data-was="{{ $user->status }}">
                                @foreach (\App\Models\User::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected($user->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            {{-- 選「已退回」才顯示；新退回的帳號必填，會寄信通知對方 --}}
                            <input type="text" name="rejection_reason" form="user-{{ $user->id }}" maxlength="500"
                                   class="reject-reason" value="{{ $user->rejection_reason }}"
                                   placeholder="退回原因（會寄信通知對方）" aria-label="退回原因"
                                   @if ($user->status !== 'rejected') hidden @endif>
                        </td>
                        <td>
                            <form id="user-{{ $user->id }}" method="POST" action="{{ route('admin.users.update', $user) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="js-user-save">儲存</button>
                            </form>
                        </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ $keyword !== '' || $role !== '' ? '沒有符合的帳號' : '沒有資料' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    @endforeach

    <script>
        // 狀態選「已退回」時顯示退回原因欄位；從別的狀態改成退回時必填
        document.querySelectorAll('.js-user-status').forEach(function (select) {
            var input = select.parentElement.querySelector('.reject-reason');
            function sync() {
                var rejected = select.value === 'rejected';
                input.hidden = !rejected;
                input.required = rejected && select.dataset.was !== 'rejected';
                if (input.required && !input.value) input.focus();
            }
            select.addEventListener('change', sync);
        });

        // 改成「已封鎖」前再確認一次；封鎖後對方不能登入，也不能用同一個 Email 或 Google 帳號重新申請
        document.querySelectorAll('.js-user-save').forEach(function (button) {
            button.form.addEventListener('submit', function (event) {
                var select = document.querySelector('.js-user-status[form="' + button.form.id + '"]');
                if (select.value === 'blocked' && select.dataset.was !== 'blocked'
                    && !confirm('確定要封鎖這個帳號嗎？對方將無法登入，也不能用同一個 Email 或 Google 帳號重新申請。改回其他狀態即可解除封鎖。')) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endsection
