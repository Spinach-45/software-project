
@extends('layouts.app')

@section('title', '空間查詢')

@section('content')
<div class="container mt-4">

    <div class="mb-4">
        <h2>管院空間查詢</h2>
        <p class="text-muted">
            查詢管理學院教室資訊、容納人數及 360° 全景照片。
        </p>
    </div>

    {{-- 搜尋與篩選 --}}
    <div class="card mb-4">
        <div class="card-body">

            <form action="{{ route('spaces.index') }}" method="GET">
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

                        <a href="{{ route('spaces.index') }}"
                           class="btn btn-outline-secondary">
                            清除
                        </a>

                        <a href="{{ route('spaces.map') }}"
                           class="btn btn-outline-success">
                            樓層地圖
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

                    @if ($room->photo_url)
                        <img src="{{ $room->photo_url }}"
                             alt="{{ $room->code }} 教室照片"
                             class="card-img-top"
                             style="height: 180px; object-fit: cover;"
                             loading="lazy">
                    @endif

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

                        @if ($room->panorama_url)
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

</div>
@endsection
