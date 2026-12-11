
@extends('layouts.app')

@section('title', $room->name)

@push('head')
<link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css">

<style>
    .room-detail {
        max-width: 1100px;
        margin: 0 auto;
        padding: 35px 20px 65px;
    }

    .back-link {
        display: inline-block;
        color: #52717c;
        text-decoration: none;
        margin-bottom: 25px;
    }

    .room-header {
        background: #172f3b;
        color: white;
        padding: 35px;
        border-radius: 16px;
        margin-bottom: 25px;
    }

    .room-header h1 {
        font-size: 30px;
        font-weight: 700;
    }

    .room-header p {
        color: #d1dfe3;
        margin: 0;
    }

    .room-section {
        background: white;
        border: 1px solid #e5e9eb;
        border-radius: 14px;
        padding: 25px;
        margin-bottom: 22px;
    }

    .room-section h3 {
        font-size: 20px;
        color: #203944;
        font-weight: 700;
        margin-bottom: 20px;
    }

    .room-main-photo {
        width: 100%;
        max-height: 450px;
        object-fit: cover;
        border-radius: 12px;
    }

    .room-info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .room-info-item {
        background: #f3f6f7;
        padding: 16px;
        border-radius: 9px;
    }

    .room-info-item small {
        color: #78909a;
        display: block;
        margin-bottom: 6px;
    }

    .room-info-item strong {
        color: #203944;
    }

    .panorama {
        width: 100%;
        height: 450px;
        border-radius: 12px;
        overflow: hidden;
        background: #e5e7eb;
    }

    .panorama-error {
        color: #c0392b;
        margin-top: 10px;
    }

    @media(max-width: 600px) {
        .room-info-grid {
            grid-template-columns: 1fr;
        }

        .room-header {
            padding: 25px;
        }
    }
</style>
@endpush

@section('content')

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

    $panoramaExists = $panoramaPath
        && file_exists(public_path($panoramaPath));
@endphp

<div class="room-detail">

    <a href="{{ route('spaces.index') }}" class="back-link">
        ← 返回空間列表
    </a>

    <div class="room-header">
        <h1>{{ $room->code }} {{ $room->name }}</h1>
        <p>College of Management · Room Information</p>
    </div>

    {{-- ROOM PHOTO --}}
    <div class="room-section">

        <h3>教室照片</h3>

        @if ($roomImageUrl)
            <img
                src="{{ $roomImageUrl }}"
                class="room-main-photo"
                alt="{{ $room->name }}">
        @else
            <div class="text-center p-5"
                 style="background:#edf2f3;border-radius:12px;color:#78909a;">
                <div style="font-size:45px;">⌂</div>
                尚無教室照片
            </div>
        @endif

    </div>

    {{-- ROOM INFORMATION --}}
    <div class="room-section">

        <h3>空間資訊</h3>

        <div class="room-info-grid">

            <div class="room-info-item">
                <small>教室代碼</small>
                <strong>{{ $room->code }}</strong>
            </div>

            <div class="room-info-item">
                <small>教室名稱</small>
                <strong>{{ $room->name }}</strong>
            </div>

            <div class="room-info-item">
                <small>樓層</small>
                <strong>{{ $room->floor ?? '—' }}</strong>
            </div>

            <div class="room-info-item">
                <small>空間類型</small>
                <strong>{{ $room->type ?? '—' }}</strong>
            </div>

            <div class="room-info-item">
                <small>容納人數</small>
                <strong>{{ $room->capacity ?? '—' }} 人</strong>
            </div>

            <div class="room-info-item">
                <small>設備</small>
                <strong>{{ $room->equipment ?? '—' }}</strong>
            </div>

        </div>

        @if ($room->description)
            <div class="mt-4">
                <h5>空間說明</h5>
                <p class="text-muted">
                    {{ $room->description }}
                </p>
            </div>
        @endif

    </div>

    {{-- PANORAMA --}}
    <div class="room-section">

        <h3>360° 全景照片</h3>

        @if ($panoramaExists)

            <div id="panorama" class="panorama"></div>

            <p id="panorama-error"
               class="panorama-error"
               hidden>
                全景照片載入失敗，請檢查圖片。
            </p>

        @else

            <div class="text-center p-4"
                 style="background:#f3f6f7;border-radius:10px;color:#78909a;">
                尚未提供此教室的 360° 全景照片。
            </div>

        @endif

    </div>

</div>

@endsection

@push('scripts')

@if ($panoramaExists)

<script src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const errorElement = document.getElementById('panorama-error');

    if (typeof pannellum === 'undefined') {
        errorElement.hidden = false;
        return;
    }

    try {
        const viewer = pannellum.viewer('panorama', {
            type: 'equirectangular',
            panorama: @json(asset($panoramaPath)),
            autoLoad: true,
            showControls: true,
            showZoomCtrl: true,
            mouseZoom: true,
            compass: false,
            hfov: 100,
            minHfov: 50,
            maxHfov: 120,
            pitch: 0,
            yaw: 0
        });

        viewer.on('error', function (error) {
            console.error(error);
            errorElement.hidden = false;
        });

    } catch (error) {
        console.error(error);
        errorElement.hidden = false;
    }

});
</script>

@endif

@endpush
