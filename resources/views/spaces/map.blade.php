
@extends('layouts.app')

@section('title', '管院樓層平面圖')

@section('content')

<style>
    .floor-page {
        max-width: 1100px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .floor-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
    }

    .floor-select {
        padding: 9px 15px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: white;
    }

    .floor-map {
        position: relative;
        width: 100%;
        overflow: hidden;
        background: white;
        border: 1px solid #ddd;
        border-radius: 12px;
    }

    .floor-map img {
        display: block;
        width: 100%;
        height: auto;
    }

    .room-marker {
        position: absolute;
        transform: translate(-50%, -50%);
        background: #2563eb;
        color: white;
        padding: 6px 10px;
        border: 2px solid white;
        border-radius: 7px;
        font-size: 12px;
        font-weight: bold;
        text-decoration: none;
        box-shadow: 0 2px 6px #0004;
        white-space: nowrap;
        z-index: 2;
    }

    .room-marker:hover {
        background: #ea8b26;
        color: white;
        transform: translate(-50%, -50%) scale(1.1);
    }

    .empty-map {
        padding: 50px 20px;
        text-align: center;
        background: #f8fafc;
        border-radius: 10px;
        color: #64748b;
    }

    .room-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 25px;
        background: white;
    }

    .room-table th,
    .room-table td {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
    }

    .room-table th {
        background: #eff4fa;
    }

    @media(max-width: 600px) {
        .room-marker {
            font-size: 9px;
            padding: 3px 5px;
        }
    }
</style>

<div class="floor-page">

    <div class="floor-header">
        <div>
            <h1>管院樓層平面圖</h1>
            <p>查看管理學院各樓層教室位置</p>
        </div>

        @if($floors->isNotEmpty())
            <form method="GET" action="{{ route('spaces.map') }}">

                <label for="floor">選擇樓層：</label>

                <select
                    name="floor"
                    id="floor"
                    class="floor-select"
                    onchange="this.form.submit()">

                    @foreach($floors as $floor)
                        <option value="{{ $floor }}"
                            {{ $selectedFloor == $floor ? 'selected' : '' }}>
                            {{ $floor }}
                        </option>
                    @endforeach

                </select>
            </form>
        @endif
    </div>

    @if(!$selectedFloor)

        <div class="empty-map">
            <h3>目前沒有教室資料</h3>
            <p>請先新增教室資料。</p>
        </div>

    @elseif($floorImageExists)

        <h2>{{ $selectedFloor }} 平面圖</h2>

        <div class="floor-map">

            <img
                src="{{ asset($floorImage) }}"
                alt="{{ $selectedFloor }} Floor Plan"
            >

            @foreach($mappedRooms as $room)

                <a
                    href="{{ route('spaces.show', $room) }}"
                    class="room-marker"
                    title="{{ $room->name }}"
                    style="
                        left: {{ max(0, min(100, (float)$room->map_x)) }}%;
                        top: {{ max(0, min(100, (float)$room->map_y)) }}%;
                    "
                >
                    {{ $room->code }}
                </a>

            @endforeach

        </div>

        <p style="margin-top:12px; color:#64748b;">
            🔵 點擊教室標記，即可查看教室詳細資訊。
        </p>

        @if($mappedRooms->isEmpty())
            <p>此樓層尚未設定教室座標。</p>
        @endif

    @else

        <div class="empty-map">
            <h3>找不到 {{ $selectedFloor }} 平面圖</h3>

            <p>請確認圖片是否放在正確位置：</p>

            <strong>public/images/floorplans/{{ strtolower(str_replace(' ', '', $selectedFloor)) }}.png</strong>
        </div>

    @endif

    <h2 style="margin-top:35px;">
        {{ $selectedFloor }} 教室列表
    </h2>

    <table class="room-table">
        <thead>
            <tr>
                <th>教室編號</th>
                <th>教室名稱</th>
                <th>類型</th>
                <th>容納人數</th>
                <th>詳細資訊</th>
            </tr>
        </thead>

        <tbody>
            @forelse($rooms as $room)
                <tr>
                    <td>{{ $room->code }}</td>
                    <td>{{ $room->name }}</td>
                    <td>{{ $room->type ?? '—' }}</td>
                    <td>{{ $room->capacity ?? '—' }}</td>
                    <td>
                        <a href="{{ route('spaces.show', $room) }}">
                            查看
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">目前沒有教室資料。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p style="margin-top:25px;">
        <a href="{{ route('spaces.index') }}">
            ← 返回空間查詢
        </a>
    </p>

</div>

@endsection
