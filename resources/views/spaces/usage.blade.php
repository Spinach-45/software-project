@extends('layouts.app')

@section('title', '教室使用情況')

@push('head')
<style>
    .usage-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 12px; }
    .usage-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 14px; color: var(--muted); margin-bottom: 12px; }
    .usage-legend i { display: inline-block; width: 14px; height: 14px; margin-right: 4px; vertical-align: -2px; border-radius: 3px; }
    .usage-scroll { position: relative; left: 50%; width: min(1500px, calc(100vw - 48px)); transform: translateX(-50%); overflow-x: auto; border: 1px solid var(--border); border-radius: 8px; background: #fff; }
    .usage-grid { min-width: 1000px; }
    .usage-row { display: flex; border-bottom: 1px solid var(--border); }
    .usage-row:last-child { border-bottom: 0; }
    .usage-room { flex: none; width: 190px; padding: 6px 10px; position: sticky; left: 0; z-index: 2; background: #fff; border-right: 1px solid var(--border); font-size: 14px; line-height: 1.35; }
    .usage-room small { display: block; color: var(--muted); }
    .usage-track { position: relative; flex: 1; min-height: 46px; background-image: linear-gradient(to right, var(--border) 1px, transparent 1px); background-size: calc(100% / 14) 100%; }
    .usage-head .usage-room, .usage-head .usage-track { background-color: var(--primary-light); color: var(--primary-dark); font-weight: 600; min-height: 30px; }
    .usage-head span { position: absolute; top: 4px; padding-left: 4px; font-size: 13px; }
    .usage-block { position: absolute; top: 3px; bottom: 3px; overflow: hidden; padding: 1px 4px; border-radius: 4px; border-left: 4px solid; font-size: 12px; line-height: 1.3; white-space: nowrap; text-overflow: ellipsis; }
    .usage-college { background: #dcefe2; border-color: #2e7d4f; color: #14452a; }
    .usage-course { background: #e8ddf7; border-color: #6a3fb5; color: #36206a; }
    .usage-booking { background: #dbe9fb; border-color: #145e9d; color: #0a406f; }
    .usage-pending { background: #fff1c9; border-color: #c99400; color: #6b4e00; }
</style>
@endpush

@section('content')
<div class="container mt-4">
    <h2>管院空間查詢</h2>
    @include('spaces.partials.tabs', ['active' => 'usage'])

    <form method="GET" action="{{ route('spaces.usage') }}" class="usage-toolbar">
        <label>日期 <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()"></label>
        <label>樓層
            <select name="floor" onchange="this.form.submit()">
                <option value="">全部樓層</option>
                @foreach ($floors as $f)
                    <option value="{{ $f }}" @selected($floor === $f)>{{ $f }}</option>
                @endforeach
            </select>
        </label>
        <a href="{{ route('spaces.usage', ['date' => $date->copy()->subDay()->toDateString(), 'floor' => $floor]) }}">‹ 前一天</a>
        <a href="{{ route('spaces.usage', ['floor' => $floor]) }}">今天</a>
        <a href="{{ route('spaces.usage', ['date' => $date->copy()->addDay()->toDateString(), 'floor' => $floor]) }}">後一天 ›</a>
        <noscript><button type="submit">查詢</button></noscript>
    </form>

    <h3>{{ $date->format('Y/m/d') }}（週{{ ['日', '一', '二', '三', '四', '五', '六'][$date->dayOfWeek] }}）</h3>

    @if ($collegeFailed)
        <div class="alert todo">管院課表暫時讀不到，以下只顯示本網站的預約與排課。請稍後重新整理。</div>
    @endif

    <div class="usage-legend">
        <span><i class="usage-college"></i>管院課表</span>
        <span><i class="usage-course"></i>本網站排課</span>
        <span><i class="usage-booking"></i>已借用</span>
        <span><i class="usage-pending"></i>借用待審核</span>
        <span>空白代表沒有登記使用</span>
    </div>

    @if ($rooms->isEmpty())
        <p>目前沒有教室資料。</p>
    @else
        @php
            $open = \App\Models\Reservation::OPEN_HOUR;
            $close = \App\Models\Reservation::CLOSE_HOUR;
        @endphp
        <div class="usage-scroll">
            <div class="usage-grid">
                <div class="usage-row usage-head">
                    <div class="usage-room">教室</div>
                    <div class="usage-track">
                        @for ($h = $open; $h < $close; $h++)
                            <span style="left: {{ round(($h - $open) / ($close - $open) * 100, 3) }}%;">{{ sprintf('%02d', $h) }}</span>
                        @endfor
                    </div>
                </div>
                @foreach ($rooms as $room)
                    <div class="usage-row">
                        <div class="usage-room">
                            <a href="{{ route('spaces.show', $room) }}">{{ $room->code }}</a>
                            <small>{{ $room->name }}</small>
                        </div>
                        <div class="usage-track">
                            @foreach ($events[$room->id] ?? [] as $e)
                                <div class="usage-block usage-{{ $e['source'] }}" title="{{ $e['label'] }}"
                                     style="left: {{ $e['left'] }}%; width: {{ $e['width'] }}%;">{{ $e['title'] }}<br>{{ $e['time'] }}</div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <p style="margin-top: 12px; font-size: 14px; color: var(--muted);">
        管院課表來源：<a href="https://cmncnu1112.github.io/ncnu-cm-systems/classroom/desktop.html" target="_blank" rel="noopener">管院教室排課檢視</a>（約每 30 分鐘更新）。資管系預約系統的紀錄沒有包含在內。
    </p>
</div>
@endsection
