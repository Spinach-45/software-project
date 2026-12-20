@extends('layouts.app')

@section('title', '教室週借用狀況')

@section('content')
    <h1>教室週借用狀況</h1>

    <form method="GET" action="{{ route('reservations.week') }}" class="toolbar">
        <label>教室
            <select name="room_id" onchange="this.form.submit()">
                @foreach ($rooms as $r)
                    <option value="{{ $r->id }}" @selected($room?->id === $r->id)>{{ $r->code }} {{ $r->name }}</option>
                @endforeach
            </select>
        </label>
        <label>週次
            <input type="date" name="week" value="{{ $monday->toDateString() }}" onchange="this.form.submit()">
        </label>
        <a href="{{ route('reservations.week', ['room_id' => $room?->id, 'week' => $monday->copy()->subWeek()->toDateString()]) }}">‹ 上一週</a>
        <a href="{{ route('reservations.week', ['room_id' => $room?->id, 'week' => now()->toDateString()]) }}">本週</a>
        <a href="{{ route('reservations.week', ['room_id' => $room?->id, 'week' => $monday->copy()->addWeek()->toDateString()]) }}">下一週 ›</a>
        <noscript><button type="submit">查詢</button></noscript>
    </form>

    @if (! $room)
        <p class="muted">目前沒有開放預約的教室。</p>
    @else
        <p class="muted">
            {{ $monday->toDateString() }} ～ {{ $days->last()->toDateString() }}　
            <span class="status status-pending">待審核</span>
            <span class="status status-approved">已通過</span>
            <span class="status status-checked_out">已領用</span>
            <span class="status status-returned">已歸還</span>
            <span class="status course">課程</span>
            <span class="status college">管院課表</span>
        </p>
        <p class="muted small">點週表上的空白格子，就能直接預約這間教室的那個時段（預設一小時，進表單後可再調整）。</p>

        @if ($collegeFailed)
            <div class="alert todo">管院課表暫時讀不到，以下只顯示本網站的預約與排課。</div>
        @endif

        @php
            $slots = (\App\Models\Reservation::CLOSE_HOUR - \App\Models\Reservation::OPEN_HOUR) * 2;
            $weekdays = ['一', '二', '三', '四', '五', '六', '日'];
        @endphp

        <div class="week" style="grid-template-rows: auto repeat({{ $slots }}, 22px);">
            <div class="week-head"></div>
            @foreach ($days as $i => $day)
                <div class="week-head" style="grid-column: {{ $i + 2 }};">
                    週{{ $weekdays[$i] }}<br>{{ $day->format('m/d') }}
                    @unless ($day->isPast() && ! $day->isToday())
                        <br><a href="{{ route('reservations.create', ['room_id' => $room->id, 'date' => $day->toDateString()]) }}">＋ 預約</a>
                    @endunless
                </div>
            @endforeach

            @for ($s = 0; $s < $slots; $s++)
                <div class="week-time" style="grid-row: {{ $s + 2 }};">
                    @if ($s % 2 === 0){{ sprintf('%02d:00', \App\Models\Reservation::OPEN_HOUR + $s / 2) }}@endif
                </div>
                @for ($d = 0; $d < 7; $d++)
                    @if ($free = $freeSlots[$d][$s] ?? null)
                        <a class="week-cell week-free {{ $s % 2 ? 'half' : '' }}" style="grid-row: {{ $s + 2 }}; grid-column: {{ $d + 2 }};"
                           href="{{ route('reservations.create', ['room_id' => $room->id, 'date' => $days[$d]->toDateString(), 'start_time' => $free[0], 'end_time' => $free[1]]) }}"
                           title="點一下預約 {{ $room->code }} {{ $days[$d]->format('m/d') }} {{ $free[0] }} 開始的時段"
                           aria-label="預約 {{ $room->code }} {{ $days[$d]->format('m/d') }} {{ $free[0] }} 開始的時段"></a>
                    @else
                        <div class="week-cell {{ $s % 2 ? 'half' : '' }}" style="grid-row: {{ $s + 2 }}; grid-column: {{ $d + 2 }};"></div>
                    @endif
                @endfor
            @endfor

            @foreach ($events as $e)
                @php($share = 100 / $e['lanes'])
                <div class="week-event status {{ $e['class'] }}"
                     style="grid-column: {{ $e['day'] + 2 }}; grid-row: {{ $e['from'] + 2 }} / {{ $e['to'] + 2 }}; margin-left: calc({{ round($share * $e['lane'], 4) }}% + 1px); width: calc({{ round($share, 4) }}% - 2px);"
                     title="{{ $e['time'] }} {{ $e['title'] }}">
                    <strong>{{ $e['time'] }}</strong><br>{{ $e['title'] }}
                </div>
            @endforeach
        </div>
    @endif
@endsection
