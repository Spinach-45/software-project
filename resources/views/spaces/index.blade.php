
@extends('layouts.app')

@section('title', '空間查詢')

@push('head')
<style>
    .plan-floors { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .plan-floors a { min-width: 52px; padding: 6px 12px; text-align: center; border: 1px solid var(--border); border-radius: 6px; font-weight: 600; color: var(--text); background: #fff; }
    .plan-floors a:hover { border-color: var(--primary); color: var(--primary); text-decoration: none; }
    .plan-floors a.active { background: var(--primary); border-color: var(--primary); color: #fff; }

    /* 平面圖比內容區寬，左右撐開到視窗寬度（最多 1500px），字比較看得清楚 */
    .plan-wide { position: relative; left: 50%; width: min(1500px, calc(100vw - 48px)); transform: translateX(-50%); }
    .plan-scroll { overflow-x: auto; border: 1px solid var(--border); border-radius: 8px; background: #fff; }
    .plan-map { position: relative; min-width: 760px; }
    .plan-map img { display: block; width: 100%; height: auto; }
    .plan-spot { position: absolute; border-radius: 4px; }
    a.plan-spot { border: 2px solid transparent; box-shadow: inset 0 0 0 2px rgba(20, 94, 157, .45); }
    a.plan-spot:hover, a.plan-spot:focus { border-color: var(--primary); background: rgba(42, 138, 220, .18); box-shadow: 0 0 0 3px rgba(42, 138, 220, .35); outline: none; }
    span.plan-spot { cursor: not-allowed; }
    span.plan-spot:hover { background: rgba(120, 120, 120, .12); }
    .plan-floor-link { position: absolute; border-radius: 6px; }
    .plan-floor-link:hover { box-shadow: 0 0 0 2px var(--accent); }
    .plan-hint { min-height: 1.6em; margin: 10px 0 0; color: var(--muted); }
    .plan-hint.warn { color: #9b1c1c; }
    .plan-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; align-items: center; margin-top: 4px; font-size: 14px; color: var(--muted); }
    .plan-legend i { display: inline-block; width: 14px; height: 14px; margin-right: 4px; vertical-align: -2px; border-radius: 3px; }
    .plan-legend .ok { box-shadow: inset 0 0 0 2px rgba(20, 94, 157, .6); }
    .plan-legend .no { background: rgba(120, 120, 120, .15); }
    .plan-rooms { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .plan-rooms a { padding: 4px 12px; border: 1px solid var(--primary); border-radius: 999px; font-size: 14px; }
    .plan-rooms a:hover { background: var(--primary); color: #fff; text-decoration: none; }

    .room-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .room-filter input[type="search"] { flex: 1 1 200px; }
    .room-filter input[type="number"] { width: 110px; }
    .room-floor { margin-bottom: 14px; }
    .room-floor summary { cursor: pointer; font-weight: 700; font-size: 18px; padding: 4px 0; border-bottom: 1px solid var(--border); }
    .room-floor summary span { margin-left: 8px; font-size: 14px; font-weight: 400; }
    .room-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; margin-top: 8px; }
    .room-item { display: flex; gap: 10px; align-items: center; padding: 6px; border: 1px solid var(--border); border-radius: 8px; background: #fff; color: var(--text); }
    .room-item:hover { border-color: var(--primary); background: var(--bg-soft); color: var(--text); text-decoration: none; }
    .room-item img, .room-noimg { flex: none; width: 64px; height: 48px; border-radius: 4px; object-fit: cover; }
    .room-noimg { display: flex; align-items: center; justify-content: center; background: var(--bg-soft); font-size: 12px; color: var(--muted); }
    .room-text { display: flex; flex-direction: column; min-width: 0; line-height: 1.4; }
    .room-text .muted { font-size: 13px; }
</style>
@endpush

@section('content')
<div class="container mt-4">

    <div class="mb-4">
        <h2>管院空間查詢</h2>
        <p class="text-muted">
            查詢管理學院教室資訊、容納人數及 360° 全景照片。
        </p>
    </div>

    @include('spaces.partials.tabs', ['active' => $tab])

    @if ($tab === 'map')
        @include('spaces.partials.floor-plan')
    @else

    {{-- 搜尋與篩選 --}}
    <form action="{{ route('spaces.index') }}" method="GET" class="room-filter">
        <input type="hidden" name="view" value="list">
        <input type="search" name="keyword" value="{{ request('keyword') }}" placeholder="教室代碼或名稱" aria-label="關鍵字">
        <select name="floor" aria-label="樓層">
            <option value="">全部樓層</option>
            @foreach ($floors as $floor)
                <option value="{{ $floor }}" @selected(request('floor') == $floor)>{{ $floor }}</option>
            @endforeach
        </select>
        <select name="type" aria-label="空間類型">
            <option value="">全部類型</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(request('type') == $type)>{{ $type }}</option>
            @endforeach
        </select>
        <input type="number" name="capacity" min="0" value="{{ request('capacity') }}" placeholder="最低人數" aria-label="最低容納人數">
        <button type="submit">搜尋</button>
        <a href="{{ route('spaces.index', ['view' => 'list']) }}">清除</a>
    </form>

    {{-- 搜尋結果：依樓層分組，點樓層標題可以收合 --}}
    <p class="muted">共 {{ $rooms->count() }} 間教室</p>

    @php
        // 地下室排最前面，其餘依樓層順序
        $groups = $rooms->groupBy(fn ($room) => $room->floor ?: '其他')
            ->sortBy(fn ($items, $floor) => str_starts_with($floor, 'B') ? '0' . $floor : ($floor === '其他' ? '2' : '1' . $floor));
    @endphp

    @forelse ($groups as $floor => $items)
        <details class="room-floor" open>
            <summary>{{ $floor }}<span class="muted">{{ $items->count() }} 間</span></summary>
            <div class="room-grid">
                @foreach ($items as $room)
                    <a class="room-item" href="{{ route('spaces.show', $room) }}">
                        @if ($photo = $room->photoUrls()[0] ?? null)
                            <img src="{{ $photo }}" alt="" loading="lazy">
                        @else
                            <span class="room-noimg">無照片</span>
                        @endif
                        <span class="room-text">
                            <strong>{{ $room->name }}</strong>
                            <span class="muted">{{ $room->code }}・{{ $room->capacity ? $room->capacity . ' 人' : '人數未定' }}{{ $room->is_reservable ? '' : '・不開放借用' }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </details>
    @empty
        <p class="muted">找不到符合條件的教室。</p>
    @endforelse

    @endif

</div>
@endsection
