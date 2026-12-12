
@extends('layouts.app')

@section('title', '空間查詢')

@push('head')
<style>
    .space-tabs { display: flex; gap: 8px; border-bottom: 2px solid var(--border); margin-bottom: 20px; }
    .space-tabs a { padding: 8px 18px; font-weight: 600; color: var(--text); border-bottom: 3px solid transparent; margin-bottom: -2px; }
    .space-tabs a:hover { color: var(--primary); text-decoration: none; }
    .space-tabs a.active { color: var(--primary-dark); border-bottom-color: var(--primary); }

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

    <nav class="space-tabs">
        <a href="{{ route('spaces.index', ['floor' => $planFloor]) }}" @class(['active' => $tab === 'map'])>樓層平面圖</a>
        <a href="{{ route('spaces.index', ['view' => 'list']) }}" @class(['active' => $tab === 'list'])>教室列表</a>
    </nav>

    @if ($tab === 'map')
        @include('spaces.partials.floor-plan')
    @else

    {{-- 搜尋與篩選 --}}
    <div class="card mb-4">
        <div class="card-body">

            <form action="{{ route('spaces.index') }}" method="GET">
                <input type="hidden" name="view" value="list">
                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">關鍵字</label>
                        <input
                            type="text"
                            name="keyword"
                            class="form-control"
                            placeholder="輸入教室代碼或名稱"
                            value="{{ request('keyword') }}">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">樓層</label>
                        <select name="floor" class="form-select">
                            <option value="">全部樓層</option>

                            @foreach ($floors as $floor)
                                <option value="{{ $floor }}"
                                    {{ request('floor') == $floor ? 'selected' : '' }}>
                                    {{ $floor }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">空間類型</label>
                        <select name="type" class="form-select">
                            <option value="">全部類型</option>

                            @foreach ($types as $type)
                                <option value="{{ $type }}"
                                    {{ request('type') == $type ? 'selected' : '' }}>
                                    {{ $type }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">最低容納人數</label>
                        <input
                            type="number"
                            name="capacity"
                            class="form-control"
                            min="0"
                            placeholder="人數"
                            value="{{ request('capacity') }}">
                    </div>

                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary">
                            搜尋
                        </button>

                        <a href="{{ route('spaces.index', ['view' => 'list']) }}"
                           class="btn btn-outline-secondary">
                            清除
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </div>

    {{-- 搜尋結果 --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>教室列表</h4>

        <span class="text-muted">
            共 {{ $rooms->count() }} 間教室
        </span>
    </div>

    <div class="row g-3">

        @forelse ($rooms as $room)

            <div class="col-md-4">
                <div class="card h-100">

                    <div class="card-body">

                        <h5 class="card-title">
                            {{ $room->name }}
                        </h5>

                        <p class="text-muted mb-2">
                            教室代碼：{{ $room->code }}
                        </p>

                        <hr>

                        <p>
                            <strong>樓層：</strong>
                            {{ $room->floor ?? '-' }}
                        </p>

                        <p>
                            <strong>類型：</strong>
                            {{ $room->type ?? '-' }}
                        </p>

                        <p>
                            <strong>容納人數：</strong>
                            {{ $room->capacity ?? '-' }} 人
                        </p>

                        @if ($room->panorama_path)
                            <span class="badge bg-success">
                                提供 360° 全景
                            </span>
                        @else
                            <span class="badge bg-secondary">
                                尚無全景照片
                            </span>
                        @endif

                    </div>

                    <div class="card-footer bg-white">
                        <a href="{{ route('spaces.show', $room) }}"
                           class="btn btn-outline-primary w-100">
                            查看教室
                        </a>
                    </div>

                </div>
            </div>

        @empty

            <div class="col-12">
                <div class="alert alert-info">
                    找不到符合條件的教室。
                </div>
            </div>

        @endforelse

    </div>

    @endif

</div>
@endsection
