@extends('layouts.app')

@section('title', '設備數量')

@section('content')
    <h1>可借用設備與數量</h1>
    <p class="muted">
        每項設備的總數量是全院共用的上限。同一個時段裡，所有教室已借走（待審核、已核准、已借出）的數量加起來，
        不能超過總數；例如遙控器共 10 個，其他教室同時段已借走 10 個，就不能再借。
    </p>

    <form method="POST" action="{{ route('admin.items.store') }}" class="inline-form item-add">
        @csrf
        <input type="text" name="name" value="{{ old('name') }}" placeholder="設備名稱，例如：遙控器" maxlength="50" required aria-label="設備名稱">
        <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="0" max="9999" required aria-label="總數量">
        <button type="submit">新增設備</button>
    </form>

    <table>
        <thead><tr><th>設備名稱</th><th>總數量</th><th>目前有效預約</th><th>處理</th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr>
                <td>
                    <input type="text" name="name" value="{{ $item->name }}" maxlength="50" required
                           form="item-{{ $item->id }}" aria-label="設備名稱">
                </td>
                <td>
                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="9999" required
                           form="item-{{ $item->id }}" aria-label="總數量" style="width: 90px;"> 個
                </td>
                <td>{{ ($held[$item->id] ?? 0) ? ($held[$item->id] . ' 筆') : '—' }}</td>
                <td class="actions">
                    <form method="POST" action="{{ route('admin.items.update', $item) }}" id="item-{{ $item->id }}" class="inline-form">
                        @csrf @method('PUT')
                        <button type="submit">儲存</button>
                    </form>
                    <form method="POST" action="{{ route('admin.items.destroy', $item) }}" class="inline-form"
                          data-confirm="確定要刪除「{{ $item->name }}」嗎？" onsubmit="return confirm(this.dataset.confirm);">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger">刪除</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">還沒有設備，請在上面新增。</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
