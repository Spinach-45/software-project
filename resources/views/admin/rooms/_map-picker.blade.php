{{-- 新增教室：從樓層平面圖點選房間，自動帶入教室代碼、名稱、樓層與平面圖座標 --}}
@if ($mapFloors)
    @php($firstFloor = old('floor') && isset($mapFloors[old('floor')]) ? old('floor') : array_key_first($mapFloors))
    <div class="mb-3 room-picker">
        <label class="form-label">從平面圖選擇教室</label>
        <p class="text-muted" style="margin: 0 0 8px;">
            點選圖上的房間，會自動填入下面的教室代碼、名稱、樓層和平面圖位置（填入後仍可修改）。
            灰色的房間已經有教室資料，不能重複新增。平面圖上沒有的空間，直接在下面手動填寫即可。
        </p>

        <div class="room-picker-stage">
        <div class="room-picker-toolbar">
        <div class="room-picker-floors" role="tablist">
            @foreach ($mapFloors as $key => $floor)
                <button type="button" data-floor="{{ $key }}" title="{{ $floor['title'] }}"
                        @class(['active' => $key === $firstFloor])>{{ $key }}</button>
            @endforeach
        </div>
        <div class="room-picker-zoom">
            <button type="button" data-zoom="-1" title="縮小" aria-label="縮小平面圖">－</button>
            <span class="room-picker-zoom-level" aria-live="polite">100%</span>
            <button type="button" data-zoom="1" title="放大" aria-label="放大平面圖">＋</button>
            <button type="button" data-zoom="0" title="回到原始大小">原始大小</button>
            <button type="button" class="room-picker-full" title="全螢幕檢視（按 Esc 離開）">全螢幕</button>
        </div>
        </div>

        @foreach ($mapFloors as $key => $floor)
            <div class="room-picker-map" data-floor="{{ $key }}" @if ($key !== $firstFloor) hidden @endif>
                <div class="room-picker-inner">
                    <img src="{{ asset($floor['image']) }}" alt="管理學院大樓 {{ $key }} 平面圖" width="3840" height="2160" loading="lazy">
                    @foreach ($floor['spots'] as $spot)
                        @php($label = $spot['label'] . ($spot['name'] ? ' ' . $spot['name'] : ''))
                        <button type="button"
                                @class(['room-picker-spot', 'taken' => $spot['taken'], 'selected' => !$spot['taken'] && old('code') === $spot['code']])
                                style="left: {{ $spot['x'] }}%; top: {{ $spot['y'] }}%; width: {{ $spot['w'] }}%; height: {{ $spot['h'] }}%;"
                                title="{{ $label }}{{ $spot['taken'] ? '（已有教室資料）' : '' }}"
                                aria-label="{{ $label }}{{ $spot['taken'] ? '（已有教室資料）' : '' }}"
                                data-code="{{ $spot['code'] }}" data-name="{{ $spot['name'] }}" data-floor="{{ $key }}"
                                data-x="{{ $spot['cx'] }}" data-y="{{ $spot['cy'] }}"
                                @disabled($spot['taken'])></button>
                    @endforeach
                </div>
            </div>
        @endforeach
        </div>

        <p class="room-picker-hint" id="room-picker-hint" aria-live="polite">尚未從平面圖選擇。</p>
    </div>

    <input type="hidden" name="map_x" id="map_x" value="{{ old('map_x') }}">
    <input type="hidden" name="map_y" id="map_y" value="{{ old('map_y') }}">

    @push('scripts')
    <script>
        (function () {
            var picker = document.querySelector('.room-picker');
            if (!picker) return;
            var form = picker.closest('form');
            var hint = document.getElementById('room-picker-hint');

            picker.querySelectorAll('.room-picker-floors button').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    picker.querySelectorAll('.room-picker-floors button').forEach(function (b) {
                        b.classList.toggle('active', b === btn);
                    });
                    picker.querySelectorAll('.room-picker-map').forEach(function (map) {
                        map.hidden = map.dataset.floor !== btn.dataset.floor;
                    });
                });
            });

            picker.querySelectorAll('.room-picker-spot:not(.taken)').forEach(function (spot) {
                spot.addEventListener('click', function () {
                    picker.querySelectorAll('.room-picker-spot.selected').forEach(function (s) { s.classList.remove('selected'); });
                    spot.classList.add('selected');
                    form.elements.code.value = spot.dataset.code;
                    form.elements.name.value = spot.dataset.name;
                    form.elements.floor.value = spot.dataset.floor;
                    form.elements.map_x.value = spot.dataset.x;
                    form.elements.map_y.value = spot.dataset.y;
                    setFull(false);
                    hint.textContent = '已選擇 ' + spot.dataset.floor + ' ' + spot.dataset.code + ' ' + spot.dataset.name + '，資料已填入下方欄位。';
                });
            });

            // 放大縮小：改變平面圖寬度，外框可以左右上下捲動
            var levels = [1, 1.5, 2, 2.5, 3], level = 0;
            var zoomLabel = picker.querySelector('.room-picker-zoom-level');
            var applyZoom = function () {
                picker.querySelectorAll('.room-picker-inner').forEach(function (inner) {
                    inner.style.width = (levels[level] * 100) + '%';
                });
                zoomLabel.textContent = Math.round(levels[level] * 100) + '%';
            };
            picker.querySelectorAll('[data-zoom]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var step = Number(btn.dataset.zoom);
                    level = step === 0 ? 0 : Math.min(levels.length - 1, Math.max(0, level + step));
                    applyZoom();
                });
            });

            // 全螢幕檢視：平面圖鋪滿整個視窗，按 Esc 或再按一次離開
            var fullBtn = picker.querySelector('.room-picker-full');
            var setFull = function (on) {
                picker.classList.toggle('fullscreen', on);
                document.body.classList.toggle('room-picker-open', on);
                fullBtn.textContent = on ? '離開全螢幕' : '全螢幕';
            };
            fullBtn.addEventListener('click', function () { setFull(!picker.classList.contains('fullscreen')); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && picker.classList.contains('fullscreen')) setFull(false);
            });

            var selected = picker.querySelector('.room-picker-spot.selected');
            if (selected) {
                hint.textContent = '已選擇 ' + selected.dataset.floor + ' ' + selected.dataset.code + ' ' + selected.dataset.name + '。';
            }
        })();
    </script>
    @endpush
@endif
