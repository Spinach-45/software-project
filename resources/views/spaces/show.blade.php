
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

        .room-gallery { max-width: 760px; }
        #gallery-main { display: block; width: 100%; aspect-ratio: 3 / 2; object-fit: cover; }
        .room-thumbs { display: flex; gap: 6px; margin-top: 6px; overflow-x: auto; }
        .room-thumbs button { flex: none; padding: 0; border: 3px solid transparent; border-radius: 0; background: none; cursor: pointer; line-height: 0; }
        .room-thumbs button.active { border-color: var(--primary); }
        .room-thumbs img { width: 92px; height: 64px; object-fit: cover; }
        .room-spec th { width: 110px; white-space: nowrap; }
        .room-checks { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 2px 12px; margin: 0; padding: 0; list-style: none; }
        .room-checks li::before { content: '✓ '; color: var(--primary); font-weight: 700; }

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

    <p><a href="{{ route('spaces.index', ['view' => 'list']) }}">← 回教室列表</a></p>
    <h1>{{ $room->code }} {{ $room->name }}</h1>

    {{-- 照片：點縮圖換大圖 --}}
    @if ($photos)
        <div class="room-gallery">
            <a id="gallery-link" href="{{ $photos[0] }}" target="_blank" rel="noopener">
                <img id="gallery-main" src="{{ $photos[0] }}" alt="{{ $room->name }}">
            </a>
            @if (count($photos) > 1)
                <div class="room-thumbs">
                    @foreach ($photos as $i => $url)
                        <button type="button" @class(['active' => $i === 0]) data-photo="{{ $url }}">
                            <img src="{{ $url }}" alt="照片 {{ $i + 1 }}" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($photoSource)
            <p class="muted">照片來源：<a href="{{ $photoSource }}" target="_blank" rel="noopener">學校網頁</a></p>
        @endif
    @else
        <p class="muted">目前沒有這間教室的照片。</p>
    @endif

    <table class="room-spec">
        <tbody>
            <tr><th>樓層</th><td>{{ $room->floor ?? '—' }}</td><th>類型</th><td>{{ $room->type ?? '—' }}</td></tr>
            <tr><th>容納人數</th><td>{{ $room->capacity ?? '—' }}</td><th>開放借用</th><td>{{ $room->is_reservable ? '是' : '否' }}</td></tr>
            <tr>
                <th>設備</th>
                <td colspan="3">
                    @if ($room->equipmentList())
                        <ul class="room-checks">
                            @foreach ($room->equipmentList() as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @else
                        尚未登錄設備。
                    @endif
                </td>
            </tr>
            <tr><th>說明</th><td colspan="3">{{ $room->description ?? '—' }}</td></tr>
        </tbody>
    </table>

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

    <script>
        document.querySelectorAll('.room-thumbs button').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('gallery-main').src = button.dataset.photo;
                document.getElementById('gallery-link').href = button.dataset.photo;
                document.querySelectorAll('.room-thumbs button').forEach(function (b) {
                    b.classList.toggle('active', b === button);
                });
            });
        });
    </script>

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
