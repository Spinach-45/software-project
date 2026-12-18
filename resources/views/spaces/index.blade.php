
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
    .plan-scroll { overflow: auto; max-height: 85vh; border: 1px solid var(--border); border-radius: 8px; background: #fff; }
    .plan-map { position: relative; width: 100%; }
    .plan-toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; }
    .plan-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .plan-tools button { min-width: 40px; padding: 6px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 14px; color: var(--text); background: #fff; cursor: pointer; }
    .plan-tools button:hover { border-color: var(--primary); color: var(--primary); background: #fff; }
    .plan-tools button[aria-pressed="true"] { background: var(--primary); border-color: var(--primary); color: #fff; }
    .plan-tools .sep { width: 1px; height: 24px; margin: 0 4px; background: var(--border); }
    .plan-zoom-level { min-width: 48px; text-align: center; font-variant-numeric: tabular-nums; color: var(--muted); }
    .plan-clip { position: relative; width: 100%; min-width: 760px; overflow: hidden; }
    .plan-clip .plan-map { min-width: 0; }
    .plan-viewer.image-only .plan-map { width: var(--plan-full-width); }
    .plan-viewer.image-only .plan-info { display: none; }
    .plan-viewer.fullscreen .plan-stage { position: fixed; inset: 0; z-index: 1000; display: flex; flex-direction: column; padding: 12px 16px; background: #fff; }
    .plan-viewer.fullscreen .plan-wide { left: 0; width: 100%; transform: none; }
    .plan-viewer.fullscreen .plan-scroll { flex: 1; max-height: none; }
    body.plan-full-open { overflow: hidden; }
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

    .room-browse { display: grid; grid-template-columns: 210px minmax(0, 1fr); gap: 28px; align-items: start; }
    .room-side-filter { position: sticky; top: 12px; }
    .room-side-filter form { display: flex; flex-direction: column; gap: 10px; padding: 14px; background: var(--bg-soft); border-top: 4px solid var(--primary); }
    .room-side-filter label { display: flex; flex-direction: column; gap: 2px; font-size: 14px; font-weight: 600; color: var(--heading); }
    .room-side-filter input, .room-side-filter select { width: 100%; font-size: 15px; font-weight: 400; background: #fff; }
    .floor-menu { margin-top: 14px; border-top: 1px solid var(--border); }
    .floor-menu a { display: flex; justify-content: space-between; padding: 7px 12px; border-bottom: 1px solid var(--border); border-left: 4px solid transparent; color: var(--heading); }
    .floor-menu a:hover { background: var(--bg-soft); text-decoration: none; }
    .floor-menu a.active { border-left-color: var(--primary); background: var(--primary-light); color: var(--primary-dark); font-weight: 700; }
    .room-count { margin: 0; }
    .floor-title { margin: 18px 0 4px; padding-bottom: 4px; border-bottom: 2px solid var(--primary); font-size: 20px; color: var(--primary-dark); }
    .room-row { display: grid; grid-template-columns: 132px minmax(0, 1fr) auto; gap: 16px; align-items: center; padding: 12px 6px; border-bottom: 1px solid var(--border); color: var(--text); }
    .room-row:hover { background: var(--bg-soft); color: var(--text); text-decoration: none; }
    .room-row:hover strong { color: var(--primary); }
    .room-row img, .room-noimg { width: 132px; height: 88px; object-fit: cover; }
    .room-noimg { display: flex; align-items: center; justify-content: center; background: var(--primary-light); color: var(--primary-dark); font-weight: 700; }
    .room-main { display: flex; flex-direction: column; line-height: 1.5; }
    .room-main strong { color: var(--heading); font-size: 17px; }
    .room-meta { font-size: 13px; color: var(--muted); }
    .room-equip { font-size: 14px; }
    .room-cap { display: flex; flex-direction: column; align-items: flex-end; font-size: 13px; color: var(--muted); }
    .room-cap b { font-size: 24px; line-height: 1.1; color: var(--primary-dark); }
    .room-cap em { font-style: normal; white-space: nowrap; }
    .room-cap em.ok { color: #1b5e20; }
    @media (max-width: 760px) {
        .room-browse { grid-template-columns: 1fr; }
        .room-side-filter { position: static; }
        .floor-menu { display: flex; flex-wrap: wrap; }
        .floor-menu a { gap: 8px; }
        .room-row { grid-template-columns: 92px minmax(0, 1fr); }
        .room-row img, .room-noimg { width: 92px; height: 68px; }
        .room-cap { grid-column: 2; flex-direction: row; gap: 8px; align-items: baseline; }
    }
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

    @php
        // 地下室排最前面，其餘依樓層順序
        $floorOrder = fn ($floor) => str_starts_with((string) $floor, 'B') ? '0' . $floor : '1' . $floor;
        $groups = $rooms->groupBy(fn ($room) => $room->floor ?: '其他')->sortBy(fn ($items, $floor) => $floorOrder($floor));
        $filtered = request()->hasAny(['keyword', 'floor', 'type', 'capacity']);
    @endphp

    <div class="room-browse">
        {{-- 左側：搜尋與篩選 --}}
        <aside class="room-side-filter">
            <form action="{{ route('spaces.index') }}" method="GET">
                <input type="hidden" name="view" value="list">
                <input type="hidden" name="floor" value="{{ request('floor') }}">
                <label>關鍵字
                    <input type="search" name="keyword" value="{{ request('keyword') }}" placeholder="代碼、名稱或設備">
                </label>
                <label>空間類型
                    <select name="type">
                        <option value="">全部類型</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(request('type') == $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </label>
                <label>最低容納人數
                    <input type="number" name="capacity" min="0" value="{{ request('capacity') }}" placeholder="不限">
                </label>
                <button type="submit">搜尋</button>
            </form>

            <nav class="floor-menu" aria-label="樓層">
                @foreach (collect([''])->concat($floors->sortBy($floorOrder)) as $floor)
                    <a href="{{ route('spaces.index', array_filter(['view' => 'list', 'floor' => $floor] + request()->only('keyword', 'type', 'capacity'))) }}"
                       @class(['active' => (string) request('floor') === (string) $floor])>
                        <span>{{ $floor === '' ? '全部樓層' : $floor }}</span>
                        <span>{{ $floor === '' ? $floorCounts->sum() : ($floorCounts[$floor] ?? 0) }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        {{-- 右側：依樓層分組的教室 --}}
        <div>
            <p class="muted room-count">共 {{ $rooms->count() }} 間教室
                @if ($filtered)
                    ・<a href="{{ route('spaces.index', ['view' => 'list']) }}">清除條件</a>
                @endif
            </p>

            @forelse ($groups as $floor => $items)
                <h3 class="floor-title">{{ $floor }}</h3>
                <div class="room-rows">
                    @foreach ($items as $room)
                        @php($equipment = $room->equipmentList())
                        <a class="room-row" href="{{ route('spaces.show', $room) }}">
                            @if ($photo = $room->photoUrls()[0] ?? null)
                                <img src="{{ $photo }}" alt="" loading="lazy">
                            @else
                                <span class="room-noimg">{{ $room->code }}</span>
                            @endif
                            <span class="room-main">
                                <strong>{{ $room->name }}</strong>
                                <span class="room-meta">{{ $room->code }}｜{{ $room->type ?? '其他' }}</span>
                                <span class="room-equip">{{ $equipment ? implode('・', $equipment) : '設備未登錄' }}</span>
                            </span>
                            <span class="room-cap">
                                @if ($room->capacity)
                                    <span><b>{{ $room->capacity }}</b> 人</span>
                                @endif
                                <em @class(['ok' => $room->is_reservable])>{{ $room->is_reservable ? '可借用' : '不開放借用' }}</em>
                            </span>
                        </a>
                    @endforeach
                </div>
            @empty
                <p class="muted">找不到符合條件的教室。</p>
            @endforelse
        </div>
    </div>

    @endif

</div>
@endsection
