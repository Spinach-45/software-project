
@extends('layouts.app')

@section('title', '管院空間查詢')

@push('head')
<style>
    .space-page {
        max-width: 1250px;
        margin: 0 auto;
        padding: 35px 20px 70px;
    }

    .space-hero {
        background: #172f3b;
        color: white;
        padding: 42px;
        border-radius: 18px;
        margin-bottom: 30px;
    }

    .space-hero h1 {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .space-hero p {
        color: #d1dfe3;
        margin: 0;
    }

    .space-search {
        background: white;
        border: 1px solid #e5e9eb;
        border-radius: 14px;
        padding: 22px;
        margin-bottom: 35px;
        box-shadow: 0 4px 18px rgba(20,40,50,.04);
    }

    .space-search .form-label {
        font-size: 13px;
        font-weight: 600;
        color: #344b55;
    }

    .space-search .form-control,
    .space-search .form-select {
        min-height: 44px;
        border-radius: 8px;
        border-color: #dce3e6;
    }

    .btn-search {
        background: #1c4654;
        color: white;
        border: none;
        border-radius: 8px;
        padding: 10px 20px;
    }

    .btn-search:hover {
        background: #286477;
        color: white;
    }

    .btn-map {
        color: #1c4654;
        border: 1px solid #1c4654;
        border-radius: 8px;
        padding: 10px 16px;
        text-decoration: none;
        display: inline-block;
    }

    .btn-map:hover {
        background: #edf4f5;
        color: #1c4654;
    }

    .space-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .space-heading h3 {
        font-size: 22px;
        font-weight: 700;
        color: #203944;
        margin: 0;
    }

    .space-count {
        color: #71828a;
        font-size: 14px;
    }

    .space-card-link {
        display: block;
        height: 100%;
        text-decoration: none;
        color: inherit;
    }

    .space-card {
        height: 100%;
        background: white;
        border: 1px solid #e5e9eb;
        border-radius: 14px;
        overflow: hidden;
        transition: .25s ease;
    }

    .space-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 28px rgba(24,54,65,.12);
        border-color: #b8cbd1;
    }

    .space-photo {
        height: 205px;
        width: 100%;
        object-fit: cover;
        display: block;
        background: #eaf0f1;
    }

    .space-photo-placeholder {
        height: 205px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        background: #eaf0f1;
        color: #78909a;
        gap: 8px;
    }

    .space-photo-placeholder span {
        font-size: 38px;
    }

    .space-card-body {
        padding: 20px;
    }

    .space-code {
        color: #77919b;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 6px;
    }

    .space-name {
        color: #203944;
        font-size: 19px;
        font-weight: 700;
        margin-bottom: 15px;
    }

    .space-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
    }

    .space-tag {
        background: #eef3f4;
        color: #46616b;
        padding: 6px 10px;
        font-size: 12px;
        border-radius: 6px;
    }

    .space-card-footer {
        border-top: 1px solid #edf0f1;
        padding-top: 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #286477;
        font-size: 13px;
        font-weight: 600;
    }

    .space-panorama {
        color: #26836c;
        font-size: 12px;
    }

    .space-empty {
        background: white;
        border: 1px dashed #ccd7da;
        border-radius: 14px;
        padding: 55px 20px;
        text-align: center;
        color: #71828a;
    }

    @media(max-width: 768px) {
        .space-hero {
            padding: 28px 22px;
        }

        .space-hero h1 {
            font-size: 25px;
        }

        .space-photo,
        .space-photo-placeholder {
            height: 180px;
        }
    }
</style>
@endpush

@section('content')

<div class="space-page">

    {{-- HEADER --}}
    <div class="space-hero">
        <h1>管院空間查詢</h1>
        <p>
            Discover classrooms and learning spaces
            in the College of Management.
        </p>
    </div>

    {{-- SEARCH --}}
    <div class="space-search">
        <form action="{{ route('spaces.index') }}" method="GET">

            <div class="row g-3">

                <div class="col-md-3">
                    <label class="form-label">關鍵字搜尋</label>
                    <input
                        type="text"
                        name="keyword"
                        class="form-control"
                        placeholder="教室代碼或名稱"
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
                        min="0"
                        class="form-control"
                        placeholder="人數"
                        value="{{ request('capacity') }}">
                </div>

                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-search">
                        搜尋
                    </button>

                    <a href="{{ route('spaces.index') }}"
                       class="btn btn-outline-secondary">
                        清除
                    </a>

                    <a href="{{ route('spaces.map') }}"
                       class="btn-map">
                        地圖
                    </a>
                </div>

            </div>
        </form>
    </div>

    {{-- ROOM BLOCKS --}}
    <div class="space-heading">
        <h3>探索空間</h3>

        <span class="space-count">
            共 {{ $rooms->count() }} 間教室
        </span>
    </div>

    <div class="row g-4">

        @forelse ($rooms as $room)

            @php
                $roomImage = $room->image_url
                    ?? $room->image_path
                    ?? null;

                $roomImageUrl = null;

                if ($roomImage) {
                    $roomImageUrl = \Illuminate\Support\Str::startsWith(
                        $roomImage,
                        ['http://', 'https://']
                    )
                        ? $roomImage
                        : asset(ltrim($roomImage, '/'));
                }

                $roomNumber = preg_replace(
                    '/\D+/',
                    '',
                    (string) $room->code
                );

                $panoramaPath = $roomNumber
                    ? 'images/panoramas/' . $roomNumber . 'panorama.webp'
                    : null;

                $hasPanorama = $panoramaPath
                    && file_exists(public_path($panoramaPath));
            @endphp

            <div class="col-md-6 col-lg-4">

                <a href="{{ route('spaces.show', $room) }}"
                   class="space-card-link">

                    <div class="space-card">

                        {{-- ROOM PHOTO --}}
                        @if ($roomImageUrl)
                            <img
                                src="{{ $roomImageUrl }}"
                                class="space-photo"
                                alt="{{ $room->name }}"
                                loading="lazy"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                            <div class="space-photo-placeholder"
                                 style="display:none;">
                                <span>⌂</span>
                                <small>尚無教室照片</small>
                            </div>
                        @else
                            <div class="space-photo-placeholder">
                                <span>⌂</span>
                                <small>尚無教室照片</small>
                            </div>
                        @endif

                        {{-- ROOM INFORMATION --}}
                        <div class="space-card-body">

                            <div class="space-code">
                                ROOM {{ $room->code }}
                            </div>

                            <div class="space-name">
                                {{ $room->name }}
                            </div>

                            <div class="space-meta">

                                <span class="space-tag">
                                    {{ $room->floor ?? '樓層未設定' }}
                                </span>

                                <span class="space-tag">
                                    {{ $room->type ?? '一般空間' }}
                                </span>

                                <span class="space-tag">
                                    {{ $room->capacity ?? '-' }} 人
                                </span>

                            </div>

                            <div class="space-card-footer">

                                <span>
                                    查看空間詳情 →
                                </span>

                                @if ($hasPanorama)
                                    <span class="space-panorama">
                                        360° VIEW
                                    </span>
                                @endif

                            </div>

                        </div>

                    </div>

                </a>

            </div>

        @empty

            <div class="col-12">
                <div class="space-empty">
                    <h5>找不到符合條件的教室</h5>
                    <p class="mb-0">
                        請嘗試調整搜尋條件。
                    </p>
                </div>
            </div>

        @endforelse

    </div>

</div>

@endsection
