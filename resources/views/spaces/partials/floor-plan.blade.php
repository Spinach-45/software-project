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

    <div class="plan-wide plan-scroll">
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
        })();
    </script>
@endif
