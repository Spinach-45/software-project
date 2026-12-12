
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

        .room-photos {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 12px;
            margin: 12px 0;
        }

        .room-photos img {
            display: block;
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 10px;
        }

        .panorama-error {
            color: red;
            margin-top: 10px;
        }
    </style>
@endpush

@section('content')

    @php
        $photos = $room->photoUrls();
        $ownPanorama = $room->ownPanoramaUrl();
        $panoramaUrl = $ownPanorama ?? asset(\App\Models\Room::PLACEHOLDER_PANORAMA);
        $photoSource = config('room_photos.' . \App\Http\Controllers\Spaces\SpaceController::planCode($room->code));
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

    <h2>教室照片</h2>

    @if ($photos)
        <div class="room-photos">
            @foreach ($photos as $i => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener">
                    <img src="{{ $url }}" alt="{{ $room->name }} 照片 {{ $i + 1 }}" loading="lazy">
                </a>
            @endforeach
        </div>
        @if ($photoSource)
            <p class="muted">照片來源：<a href="{{ $photoSource }}" target="_blank" rel="noopener">學校網頁</a></p>
        @endif
    @else
        <p class="muted">目前沒有這間教室的照片。</p>
    @endif

    <h2>360 全景照片</h2>

    @unless ($ownPanorama)
        <p class="muted">這是示意用的 360 全景，不是本教室的實景。</p>
    @endunless

    <div id="panorama" class="panorama"></div>

    <p id="panorama-error" class="panorama-error" hidden>
        全景照片載入失敗，請檢查圖片格式。
    </p>

@endsection

@push('scripts')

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

@endpush
