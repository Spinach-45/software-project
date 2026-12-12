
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

        .room-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .room-layout { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 18px; align-items: start; }
        .room-hero { display: block; width: 100%; aspect-ratio: 16 / 10; object-fit: cover; border-radius: 16px; }
        .room-hero-empty { display: flex; align-items: center; justify-content: center; background: var(--bg-soft); color: var(--muted); }
        .room-side { display: flex; flex-direction: column; gap: 18px; }
        .room-box { padding: 16px 20px; border: 1px solid var(--border); border-radius: 16px; }
        .room-box h2 { margin: 0 0 10px; font-size: 18px; }
        .room-box dl { margin: 0; }
        .room-tag { display: inline-block; margin: 0 6px 6px 0; padding: 3px 10px; border-radius: 8px; background: var(--bg-soft); font-size: 14px; }
        @media (max-width: 760px) { .room-layout { grid-template-columns: 1fr; } }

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

    <div class="room-head">
        <h1>{{ $room->code }} {{ $room->name }}</h1>
        <a href="{{ route('spaces.index', ['view' => 'list']) }}">回教室列表</a>
    </div>

    <div class="room-layout">
        <div>
            @if ($photos)
                <a href="{{ $photos[0] }}" target="_blank" rel="noopener">
                    <img class="room-hero" src="{{ $photos[0] }}" alt="{{ $room->name }}">
                </a>
            @else
                <div class="room-hero room-hero-empty">目前沒有這間教室的照片</div>
            @endif
        </div>

        <div class="room-side">
            <section class="room-box">
                <h2>基本資料</h2>
                <dl class="info">
                    <dt>樓層</dt>
                    <dd>{{ $room->floor ?? '—' }}</dd>

                    <dt>類型</dt>
                    <dd>{{ $room->type ?? '—' }}</dd>

                    <dt>容納人數</dt>
                    <dd>{{ $room->capacity ?? '—' }}</dd>

                    <dt>開放借用</dt>
                    <dd>{{ $room->is_reservable ? '是' : '否' }}</dd>

                    <dt>說明</dt>
                    <dd>{{ $room->description ?? '—' }}</dd>
                </dl>
            </section>

            <section class="room-box">
                <h2>設備</h2>
                @forelse ($room->equipmentList() as $item)
                    <span class="room-tag">{{ $item }}</span>
                @empty
                    <p class="muted">尚未登錄設備。</p>
                @endforelse
            </section>
        </div>
    </div>

    @if (count($photos) > 1)
        <h2>教室照片</h2>
        <div class="room-photos">
            @foreach ($photos as $i => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener">
                    <img src="{{ $url }}" alt="{{ $room->name }} 照片 {{ $i + 1 }}" loading="lazy">
                </a>
            @endforeach
        </div>
    @endif

    @if ($photos && $photoSource)
        <p class="muted">照片來源：<a href="{{ $photoSource }}" target="_blank" rel="noopener">學校網頁</a></p>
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
