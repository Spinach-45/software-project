{{-- 儲存後提醒：同教室同時段的其他老師聯絡資訊（資料只在儲存後的下一頁出現一次） --}}
@if (session('course_conflicts'))
    <div class="alert todo">
        這門課的教室時段已有其他老師選擇，請自行聯絡對方協調：
        <ul class="conflict-contacts">
            @foreach (session('course_conflicts') as $conflict)
                <li>
                    <strong>{{ $conflict['contact']['name'] }}</strong><span class="muted">（{{ $conflict['course'] }}，{{ $conflict['start'] }}–{{ $conflict['end'] }}）</span>
                    <div>Email：<a href="mailto:{{ $conflict['contact']['email'] }}">{{ $conflict['contact']['email'] }}</a></div>
                    <div>電話：{{ $conflict['contact']['phone'] ?? '未填寫' }}</div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
