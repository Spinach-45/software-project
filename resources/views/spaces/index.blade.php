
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

    .room-filter { padding: 16px; border: 1px solid var(--border); border-radius: 16px; background: #fff; box-shadow: 0 2px 10px rgba(15, 15, 48, .05); }
    .floor-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .floor-chips a { padding: 5px 16px; border-radius: 999px; background: var(--bg-soft); color: var(--heading); font-weight: 600; font-size: 14px; }
    .floor-chips a:hover { background: var(--primary-light); text-decoration: none; }
    .floor-chips a.active { background: var(--primary-dark); color: #fff; }
    .room-filter form { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
    .room-filter label { display: flex; flex-direction: column; gap: 2px; font-size: 13px; font-weight: 600; color: var(--heading); flex: 0 1 170px; }
    .room-filter label:first-of-type { flex: 1 1 260px; }
    .room-filter input, .room-filter select { font-size: 15px; font-weight: 400; border-radius: 10px; background: var(--bg-soft); }

    .room-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 18px; }
    .room-item { display: flex; flex-direction: column; gap: 4px; padding: 8px 8px 14px; border: 1px solid var(--border); border-radius: 16px; background: #fff; color: var(--text); transition: transform .15s, box-shadow .15s; }
    .room-item:hover { color: var(--text); text-decoration: none; transform: translateY(-3px); box-shadow: 0 10px 24px rgba(20, 94, 157, .16); }
    .room-item > strong, .room-item > .room-meta, .room-item > .room-tags { padding: 0 8px; }
    .room-item > strong { margin-top: 6px; color: var(--heading); font-size: 17px; line-height: 1.4; }
    .room-item > strong span { font-weight: 500; color: var(--text); }
    .room-meta { font-size: 13px; color: var(--muted); }
    .room-cover { position: relative; display: block; aspect-ratio: 16 / 10; border-radius: 10px; overflow: hidden; }
    .room-cover img { width: 100%; height: 100%; object-fit: cover; }
    .room-noimg { display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; font-size: 13px; color: var(--muted); background: repeating-linear-gradient(135deg, #f4f6f8, #f4f6f8 10px, #eceff2 10px, #eceff2 20px); }
    .room-badge { position: absolute; top: 8px; right: 8px; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: rgba(255, 255, 255, .92); color: var(--text); }
    .room-badge.ok { background: #e3f9e5; color: #1b5e20; }
    .room-tags { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
    .room-tags span { padding: 1px 8px; border-radius: 6px; background: var(--bg-soft); font-size: 12px; }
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
    <div class="room-filter">
        <nav class="floor-chips" aria-label="樓層">
            @foreach (collect([''])->concat($floors->sortBy(fn ($f) => str_starts_with($f, 'B') ? '0' . $f : '1' . $f)) as $floor)
                <a href="{{ route('spaces.index', array_filter(['view' => 'list', 'floor' => $floor] + request()->only('keyword', 'type', 'capacity'))) }}"
                   @class(['active' => (string) request('floor') === (string) $floor])>{{ $floor === '' ? '全部樓層' : $floor }}</a>
            @endforeach
        </nav>

        <form action="{{ route('spaces.index') }}" method="GET">
            <input type="hidden" name="view" value="list">
            <input type="hidden" name="floor" value="{{ request('floor') }}">
            <label>關鍵字
                <input type="search" name="keyword" value="{{ request('keyword') }}" placeholder="代碼、名稱或設備">
            </label>
            <label>類型
                <select name="type" onchange="this.form.submit()">
                    <option value="">全部類型</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(request('type') == $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label>容納人數
                <select name="capacity" onchange="this.form.submit()">
                    <option value="">不限</option>
                    @foreach ([10, 20, 40, 60, 100] as $n)
                        <option value="{{ $n }}" @selected((int) request('capacity') === $n)>{{ $n }} 人以上</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">搜尋</button>
        </form>
    </div>

    <p class="muted">共 {{ $rooms->count() }} 間教室
        @if (request()->hasAny(['keyword', 'floor', 'type', 'capacity']))
            ・<a href="{{ route('spaces.index', ['view' => 'list']) }}">清除條件</a>
        @endif
    </p>

    <div class="room-grid">
        @forelse ($rooms as $room)
            @php($equipment = $room->equipmentList())
            <a class="room-item" href="{{ route('spaces.show', $room) }}">
                <span class="room-cover">
                    @if ($photo = $room->photoUrls()[0] ?? null)
                        <img src="{{ $photo }}" alt="" loading="lazy">
                    @else
                        <span class="room-noimg">尚無照片</span>
                    @endif
                    <span @class(['room-badge', 'ok' => $room->is_reservable])>{{ $room->is_reservable ? '可借用' : '不開放' }}</span>
                </span>
                <strong>{{ $room->code }} <span>{{ $room->name }}</span></strong>
                <span class="room-meta">{{ $room->type ?? '其他' }}・{{ $room->floor ?? '—' }}@if ($room->capacity)・{{ $room->capacity }} 人@endif</span>
                @if ($equipment)
                    <span class="room-tags">
                        @foreach (array_slice($equipment, 0, 4) as $item)
                            <span>{{ $item }}</span>
                        @endforeach
                        @if (count($equipment) > 4)
                            <span>等 {{ count($equipment) }} 項</span>
                        @endif
                    </span>
                @endif
            </a>
        @empty
            <p class="muted">找不到符合條件的教室。</p>
        @endforelse
    </div>

    @endif

</div>
@endsection
