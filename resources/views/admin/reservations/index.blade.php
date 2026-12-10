@extends('layouts.app')

@section('title', '預約審核')

@section('content')
    <h1>預約審核與借還</h1>
    <p class="muted">核准時會再檢查一次時段與物品數量；同一時段有重疊的待審核預約，只能核准其中一筆。</p>
    <table>
        <thead><tr><th>申請人</th><th>日期</th><th>時間</th><th>教室</th><th>用途</th><th>物品</th><th>狀態</th><th>處理</th></tr></thead>
        <tbody>
        @forelse ($reservations as $r)
            <tr>
                <td class="nowrap">{{ $r->user->name }}</td>
                <td class="nowrap">{{ $r->date->format('Y-m-d') }}</td>
                <td class="nowrap">{{ substr($r->start_time, 0, 5) }}–{{ substr($r->end_time, 0, 5) }}</td>
                <td>{{ $r->room->code }}</td>
                <td>{{ $r->purpose ?? '—' }}</td>
                <td>{{ $r->items->map(fn ($i) => "{$i->name} ×{$i->pivot->quantity}")->join('、') ?: '—' }}</td>
                <td>
                    <span class="status status-{{ $r->status }}">{{ \App\Models\Reservation::STATUSES[$r->status] }}</span>
                    @if ($r->review_note)<div class="muted small">意見：{{ $r->review_note }}</div>@endif
                    @if ($r->checked_out_at)<div class="muted small">借出 {{ $r->checked_out_at->format('m/d H:i') }}</div>@endif
                    @if ($r->returned_at)<div class="muted small">歸還 {{ $r->returned_at->format('m/d H:i') }}</div>@endif
                </td>
                <td class="actions">
                    @if ($r->status === 'pending')
                        <form method="POST" action="{{ route('admin.reservations.review', $r) }}" class="review-form">
                            @csrf @method('PATCH')
                            <input type="text" name="review_note" placeholder="審核意見（選填）" maxlength="1000">
                            <button type="submit" name="decision" value="approved">通過</button>
                            <button type="submit" name="decision" value="rejected" class="danger">退件</button>
                        </form>
                    @elseif ($r->status === 'approved')
                        <form method="POST" action="{{ route('admin.reservations.checkout', $r) }}">
                            @csrf @method('PATCH')
                            <button type="submit">註記借出</button>
                        </form>
                    @elseif ($r->status === 'checked_out')
                        <form method="POST" action="{{ route('admin.reservations.return', $r) }}">
                            @csrf @method('PATCH')
                            <button type="submit">確認歸還</button>
                        </form>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">沒有預約</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
