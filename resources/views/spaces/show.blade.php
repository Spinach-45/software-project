
@extends('layouts.app')

@section('title', $room->name)

@push('head')
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css"
    >

    <style>
        .panorama {
            width: 100%;
            height: 450px;
            margin-top: 15px;
            border-radius: 10px;
            overflow: hidden;
            background: #e5e7eb;
        }

        .room-info {
            margin-bottom: 25px;
        }

        .room-photo {
            display: block;
            width: 100%;
            max-width: 900px;
            border-radius: 10px;
            margin: 15px 0 25px;
        }

        .panorama-error {
            color: red;
            margin-top: 10px;
        }
    </style>
@endpush

@section('content')

    @php
        // 全景照片統一看 panorama_path（列表頁、管理頁也用同一個判斷）
        $panoramaUrl = $room->panorama_url;
        $panoramaExists = $panoramaUrl !== null;
    @endphp

    <h1>{{ $room->code }} {{ $room->name }}</h1>

    <div class="room-info">
        <dl class="info">
            <dt>樓層</dt>
            <dd>{{ $room->floor ?? '—' }}</dd>

            <dt>類型</dt>
            <dd>{{ $room->type ?? '—' }}</dd>

            <dt>容納人數</dt>
            <dd>{{ $room->capacity ?? '—' }}</dd>

            <dt>設備</dt>
            <dd>{{ $room->equipment ?? '—' }}</dd>

            <dt>說明</dt>
            <dd>{{ $room->description ?? '—' }}</dd>
        </dl>
    </div>

    @if ($room->photo_url)
        <h2>教室照片</h2>
        <img src="{{ $room->photo_url }}" alt="{{ $room->code }} 教室照片" class="room-photo">
    @endif

    <h2>360 全景照片</h2>

    @if ($panoramaExists)
        <div id="panorama" class="panorama"></div>

        <p id="panorama-error" class="panorama-error" hidden>
            全景照片載入失敗，請檢查圖片格式。
        </p>
    @else
        <p class="muted">
            尚未找到此教室的全景照片。
        </p>
    @endif

@endsection

@push('scripts')

    @if ($panoramaExists)

        <script src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>

        <script>
            (function () {
                const panoramaElement =
                    document.getElementById('panorama');

                const errorElement =
                    document.getElementById('panorama-error');

                function initializePanorama() {

                    if (typeof pannellum === 'undefined') {
                        errorElement.hidden = false;
                        errorElement.textContent =
                            'Pannellum 載入失敗，請檢查網路連線。';
                        return;
                    }

                    try {
                        const viewer = pannellum.viewer('panorama', {
                            type: 'equirectangular',

                            panorama: @json($panoramaUrl),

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
                            console.error(
                                'Panorama loading error:', error
                            );

                            errorElement.hidden = false;
                        });

                    } catch (error) {
                        console.error(error);
                        errorElement.hidden = false;
                    }
                }

                initializePanorama();
            })();
        </script>

    @endif

@endpush
