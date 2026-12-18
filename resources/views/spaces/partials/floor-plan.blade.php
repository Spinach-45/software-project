{{-- 樓層平面圖：圖上有教室資料的房間可以點，點了到教室詳細頁 --}}
@if (!$plan)
    <div class="alert todo">目前沒有平面圖資料（config/floorplans.php）。</div>
@else
    <div class="plan-floors">
        @foreach ($plans as $key => $p)
            <a href="{{ route('spaces.index', ['floor' => $key]) }}"
               @class(['active' => $key === $planFloor])
               title="{{ $p['title'] }}：{{ $p['subtitle'] }}">{{ $key }}</a>
        @endforeach
    </div>

    <h3 style="margin: 8px 0 12px;">{{ $planFloor }} {{ $plan['title'] }}<small style="font-weight: 400; color: var(--muted);">　{{ $plan['subtitle'] }}</small></h3>

    {{-- --plan-full-width：只顯示圖片時，把整張圖放大到讓左邊的平面圖本體剛好填滿外框，右側圖例被裁掉 --}}
    <div class="plan-viewer" id="plan-viewer" style="--plan-full-width: {{ round(10000 / config('floorplans.plan_width', 70), 2) }}%;" data-plan-width="{{ config('floorplans.plan_width', 70) }}">
    <div class="plan-stage">
    {{-- 工具列：切換顯示方式、放大縮小、全螢幕（需要 JavaScript，所以預設隱藏，由下面的程式打開） --}}
    <div class="plan-toolbar" hidden>
        <div class="plan-tools" role="group" aria-label="顯示方式">
            <button type="button" data-mode="full" aria-pressed="true" title="顯示整張圖（含右側圖例與本層空間一覽），以及下方的教室清單">圖例＋空間一覽</button>
            <button type="button" data-mode="image" aria-pressed="false" title="只顯示平面圖本體，圖例和空間一覽隱藏，平面圖會更大">只顯示圖片</button>
        </div>
        <div class="plan-tools" role="group" aria-label="縮放">
            <button type="button" data-zoom="-1" title="縮小" aria-label="縮小平面圖">－</button>
            <span class="plan-zoom-level" aria-live="polite">100%</span>
            <button type="button" data-zoom="1" title="放大" aria-label="放大平面圖">＋</button>
            <button type="button" data-zoom="0" title="回到原始大小">原始大小</button>
            <span class="sep" aria-hidden="true"></span>
            <button type="button" class="plan-full" title="全螢幕檢視（按 Esc 離開）">全螢幕</button>
        </div>
    </div>

    <div class="plan-wide plan-scroll">
        <div class="plan-clip">
        <div class="plan-map">
            <img src="{{ asset($plan['image']) }}" alt="管理學院大樓 {{ $planFloor }} 平面圖" width="3840" height="2160">

            {{-- 圖片右上角原本就畫了 B1～5F 的樓層按鈕，讓它們也能點 --}}
            @foreach (array_keys($plans) as $i => $key)
                <a class="plan-floor-link" href="{{ route('spaces.index', ['floor' => $key]) }}" title="切換到 {{ $key }}"
                   style="left: {{ round((1503 + 60 * $i) / 19.2, 2) }}%; top: 8.24%; width: 2.71%; height: 3.15%;"></a>
            @endforeach

            @foreach ($planRooms as $spot)
                @php
                    $label = implode('・', $spot['codes']) . ($spot['name'] ? ' ' . $spot['name'] : '');
                    $style = "left: {$spot['x']}%; top: {$spot['y']}%; width: {$spot['w']}%; height: {$spot['h']}%;";
                @endphp
                @if ($spot['room'])
                    <a class="plan-spot" href="{{ route('spaces.show', $spot['room']) }}"
                       style="{{ $style }}" title="{{ $label }}（點擊查看教室資訊）" aria-label="{{ $label }}"></a>
                @else
                    <span class="plan-spot" style="{{ $style }}" tabindex="0" role="button"
                          title="{{ $label }}（尚無教室資料）" data-label="{{ $label }}"></span>
                @endif
            @endforeach

        </div>
        </div>
    </div>
    </div>

    {{-- 圖例＋空間一覽：選「只顯示圖片」時整塊隱藏 --}}
    <div class="plan-info">
    <p class="plan-hint" id="plan-hint">點圖上有藍框的房間，就能查看教室詳細資訊。</p>
    <div class="plan-legend">
        <span><i class="ok"></i>可點擊（有教室資料）</span>
        <span><i class="no"></i>尚無教室資料</span>
        <span>平面圖來源：<a href="https://cm.ncnu.edu.tw/p/406-1066-39100,r1554.php?Lang=zh-tw" target="_blank" rel="noopener">管理學院網站</a></span>
    </div>

    @php
        $linkedRooms = collect($planRooms)->pluck('room')->filter()->unique('id')->merge($otherRooms);
    @endphp
    @if ($linkedRooms->isNotEmpty())
        <div class="plan-rooms">
            <strong>本層可查詢的教室：</strong>
            @foreach ($linkedRooms as $room)
                <a href="{{ route('spaces.show', $room) }}">{{ $room->code }} {{ $room->name }}</a>
            @endforeach
        </div>
    @else
        <p class="plan-hint">這一層目前還沒有可查詢的教室資料。</p>
    @endif
    </div>
    </div>

    <script>
        (function () {
            var hint = document.getElementById('plan-hint');
            document.querySelectorAll('span.plan-spot').forEach(function (el) {
                var show = function () {
                    hint.textContent = el.dataset.label + '：目前還沒有這個空間的教室資料，無法查看詳細資訊。';
                    hint.classList.add('warn');
                };
                el.addEventListener('click', show);
                el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); show(); } });
            });

            // 以下是顯示方式、放大縮小、全螢幕；設定記在瀏覽器裡，換樓層後仍維持
            var viewer = document.getElementById('plan-viewer');
            var toolbar = viewer.querySelector('.plan-toolbar');
            var scroller = viewer.querySelector('.plan-scroll');
            var map = viewer.querySelector('.plan-clip');
            var store = function (area, key, value) {
                try { if (value === undefined) return window[area].getItem(key); window[area].setItem(key, value); } catch (e) { return null; }
            };
            toolbar.hidden = false;

            // 顯示方式：圖例＋空間一覽（full）或只顯示圖片（image）
            var setMode = function (mode) {
                viewer.classList.toggle('image-only', mode === 'image');
                toolbar.querySelectorAll('[data-mode]').forEach(function (btn) {
                    btn.setAttribute('aria-pressed', btn.dataset.mode === mode ? 'true' : 'false');
                });
                store('localStorage', 'planMode', mode);
                if (applyZoom) applyZoom(false);
            };
            var applyZoom = null;
            toolbar.querySelectorAll('[data-mode]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setMode(btn.dataset.mode);
                    // 切換後把整張平面圖捲進畫面裡
                    var stage = viewer.querySelector('.plan-stage');
                    if (stage.getBoundingClientRect().bottom > window.innerHeight) stage.scrollIntoView({ block: 'start', behavior: 'smooth' });
                });
            });
            setMode(store('localStorage', 'planMode') === 'image' ? 'image' : 'full');

            // 100% 是「整張圖剛好塞進畫面」：依視窗可用的寬和高等比縮放，不需要捲動。
            // 放大後外框才會出現捲軸，可以上下左右捲動或拖曳；放大時盡量維持畫面中心不跑掉
            var levels = [1, 1.5, 2, 2.5, 3, 4], level = 0;
            var zoomLabel = toolbar.querySelector('.plan-zoom-level');
            var planWidth = Number(viewer.dataset.planWidth) || 70;
            var fitWidth = function () {
                var ratio = 3840 / 2160 * (viewer.classList.contains('image-only') ? planWidth / 100 : 1);
                var availH;
                if (viewer.classList.contains('fullscreen')) {
                    scroller.style.maxHeight = '';
                    availH = scroller.getBoundingClientRect().height - 2;
                } else {
                    // 視窗高度扣掉工具列與上下留白，外框最高就這麼高
                    availH = Math.max(240, window.innerHeight - toolbar.offsetHeight - 40);
                    scroller.style.maxHeight = availH + 2 + 'px';
                }
                var availW = scroller.getBoundingClientRect().width - 2;
                return Math.max(200, Math.floor(Math.min(availW, availH * ratio)));
            };
            applyZoom = function (keepCenter) {
                var cx = (scroller.scrollLeft + scroller.clientWidth / 2) / (map.offsetWidth || 1);
                var cy = (scroller.scrollTop + scroller.clientHeight / 2) / (map.offsetHeight || 1);
                map.style.width = Math.floor(fitWidth() * levels[level]) + 'px';
                zoomLabel.textContent = Math.round(levels[level] * 100) + '%';
                if (keepCenter) {
                    scroller.scrollLeft = cx * map.offsetWidth - scroller.clientWidth / 2;
                    scroller.scrollTop = cy * map.offsetHeight - scroller.clientHeight / 2;
                }
                store('sessionStorage', 'planZoom', String(level));
            };
            toolbar.querySelectorAll('[data-zoom]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var step = Number(btn.dataset.zoom);
                    level = step === 0 ? 0 : Math.min(levels.length - 1, Math.max(0, level + step));
                    applyZoom(step !== 0);
                });
            });
            var savedZoom = Number(store('sessionStorage', 'planZoom'));
            if (savedZoom > 0 && savedZoom < levels.length) level = savedZoom;
            applyZoom(false);
            var resizeTimer;
            window.addEventListener('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function () { applyZoom(true); }, 100);
            });

            // 放大後可以用滑鼠拖曳平面圖移動（點房間仍然有效）
            var drag = null;
            scroller.addEventListener('mousedown', function (e) {
                if (e.button !== 0 || level === 0) return;
                drag = { x: e.clientX, y: e.clientY, left: scroller.scrollLeft, top: scroller.scrollTop, moved: false };
                e.preventDefault();
            });
            window.addEventListener('mousemove', function (e) {
                if (!drag) return;
                var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
                if (Math.abs(dx) + Math.abs(dy) > 4) drag.moved = true;
                scroller.scrollLeft = drag.left - dx;
                scroller.scrollTop = drag.top - dy;
            });
            window.addEventListener('mouseup', function () {
                if (drag && drag.moved) {
                    // 拖曳結束時不要觸發點房間
                    var block = function (e) { e.preventDefault(); e.stopPropagation(); };
                    scroller.addEventListener('click', block, { capture: true, once: true });
                    setTimeout(function () { scroller.removeEventListener('click', block, { capture: true }); }, 0);
                }
                drag = null;
            });

            // 全螢幕檢視：平面圖鋪滿整個視窗，按 Esc 或再按一次離開
            var fullBtn = toolbar.querySelector('.plan-full');
            var setFull = function (on) {
                viewer.classList.toggle('fullscreen', on);
                document.body.classList.toggle('plan-full-open', on);
                fullBtn.textContent = on ? '離開全螢幕' : '全螢幕';
                fullBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
                applyZoom(false);
            };
            fullBtn.addEventListener('click', function () { setFull(!viewer.classList.contains('fullscreen')); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && viewer.classList.contains('fullscreen')) setFull(false);
            });
            // 全螢幕時點圖上的樓層按鈕換樓層，換過去後維持全螢幕
            viewer.querySelectorAll('.plan-floor-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (viewer.classList.contains('fullscreen')) store('sessionStorage', 'planFull', '1');
                });
            });
            if (store('sessionStorage', 'planFull') === '1') setFull(true);
            store('sessionStorage', 'planFull', '0');
        })();
    </script>
@endif
