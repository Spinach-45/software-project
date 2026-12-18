@extends('layouts.app')

@section('title', '排課週日曆')

@push('head')
    <style>
        .calendar-scroll { overflow-x: auto; }
        .course-calendar { display: grid; grid-template-columns: 90px repeat(7, minmax(140px, 1fr)); min-width: 1070px; }
        .calendar-column { display: grid; grid-template-rows: 44px {{ count($slots) * 60 }}px; min-width: 0; }
        .calendar-header { padding: 10px 6px; background: var(--primary-light); border-bottom: 1px solid var(--border); font-weight: 600; text-align: center; }
        .calendar-time-labels { display: grid; grid-template-rows: repeat({{ count($slots) }}, 60px); }
        .calendar-time-slot { padding: 4px; border-bottom: 1px solid #e4e7eb; font-size: 12px; white-space: nowrap; }
        .day-timeline { position: relative; height: {{ count($slots) * 60 }}px; overflow: hidden; border-left: 1px solid var(--border); background: #fff; }
        .drop-slot { position: absolute; right: 0; left: 0; height: 60px; border-bottom: 1px solid #e4e7eb; }
        .course-event { position: absolute; z-index: 1; box-sizing: border-box; padding: 5px 7px; overflow: auto; background: var(--primary-light); border: 1px solid var(--border); border-left: 3px solid var(--primary); border-radius: 4px; font-size: 12px; }
        .course-event[draggable="true"] { cursor: grab; }
        .course-event.dragging { opacity: .45; }
        .drop-slot.week-free:hover::after { line-height: 58px; }
        .drop-slot.drag-over { background: var(--primary-light); z-index: 2; }
        .calendar-message { min-height: 24px; }
        .course-navigation { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 16px; }
        .course-navigation .navigation-button { display: inline-block; padding: 8px 12px; color: #fff; background: var(--primary); border-radius: 4px; }
        .course-navigation .navigation-button:hover { color: #fff; background: var(--primary-dark); text-decoration: none; }
    </style>
@endpush

@section('content')
    <h1>排課週日曆</h1>
    <nav class="course-navigation" aria-label="課程導覽">
        @if ($isAdmin)
            <a class="navigation-button" href="{{ url('/courses') }}">所有課程</a>
            <a class="navigation-button" href="{{ route('admin.courses.index') }}">課程管理</a>
        @else
            <a class="navigation-button" href="{{ route('courses.index') }}">我的課程</a>
        @endif
    </nav>
    <form method="GET" action="{{ route('courses.calendar') }}" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:8px">
        <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
        <label>教室
            <select name="room_id" onchange="this.form.submit()">
                <option value="">全部教室</option>
                @foreach ($rooms as $r)
                    <option value="{{ $r->id }}" @selected($room?->id === $r->id)>{{ $r->code }} {{ $r->name }}</option>
                @endforeach
            </select>
        </label>
        <noscript><button type="submit">查詢</button></noscript>
        <a href="{{ route('courses.calendar', ['week' => $weekStart->copy()->subWeek()->toDateString(), 'room_id' => $room?->id]) }}">← 前一週</a>
        <strong>{{ $weekStart->format('Y-m-d') }} ～ {{ $weekStart->copy()->addDays(6)->format('Y-m-d') }}</strong>
        <a href="{{ route('courses.calendar', ['week' => $weekStart->copy()->addWeek()->toDateString(), 'room_id' => $room?->id]) }}">下一週 →</a>
    </form>
    <p class="muted small" style="margin-top:0">
        點週曆上的空白格子，就能直接新增那個時段的課程{{ $room ? '（教室會帶入 '.$room->code.'）' : '；先選教室，新增時也會一併帶入教室' }}。
    </p>
    <div id="calendar-message" class="calendar-message" role="status" aria-live="polite"></div>
    <div class="calendar-scroll">
        <div class="course-calendar">
            <div class="calendar-column">
                <div class="calendar-header">時間</div>
                <div class="calendar-time-labels">
                    @foreach ($slots as $slot)
                        <div class="calendar-time-slot">{{ $slot['start'] }}–{{ $slot['end'] }}</div>
                    @endforeach
                </div>
            </div>
            @foreach ($days as $day)
                @php
                    $dayKey = $day->toDateString();
                    $dayEvents = $coursesByDay[$dayKey] ?? [];
                @endphp
                <div class="calendar-column">
                    <div class="calendar-header">
                        {{ $day->format('m/d') }}（{{ ['一', '二', '三', '四', '五', '六', '日'][$day->dayOfWeekIso - 1] }}）
                    </div>
                    <div class="day-timeline" data-date="{{ $dayKey }}" data-start-minute="{{ $startMinute }}" data-end-minute="{{ $endMinute }}">
                        @foreach ($slots as $index => $slot)
                            @if ($free = $freeSlots[$dayKey][$index] ?? null)
                                <a
                                    class="drop-slot week-free"
                                    data-slot-index="{{ $index }}"
                                    style="top: {{ $index * 60 }}px;"
                                    draggable="false"
                                    href="{{ route('courses.create', array_filter(['room_id' => $room?->id, 'date' => $dayKey, 'start_time' => $free[0], 'end_time' => $free[1]])) }}"
                                    title="點一下新增課程：{{ $room ? $room->code.' ' : '' }}{{ $day->format('m/d') }} {{ $free[0] }} 開始"
                                    aria-label="新增課程：{{ $room ? $room->code.' ' : '' }}{{ $day->format('m/d') }} {{ $free[0] }} 開始"
                                ></a>
                            @else
                                <div
                                    class="drop-slot"
                                    data-slot-index="{{ $index }}"
                                    style="top: {{ $index * 60 }}px;"
                                ></div>
                            @endif
                        @endforeach
                        @foreach ($dayEvents as $event)
                            @php($course = $event['course'])
                            <div
                                class="course-event"
                                style="top: {{ $event['top'] }}px; height: {{ $event['height'] }}px; left: {{ $event['left'] }}%; width: {{ $event['width'] }}%;"
                                @if ($isAdmin)
                                    draggable="true"
                                    data-move-url="{{ route('admin.courses.move', $course) }}"
                                    data-start="{{ substr($course->start_time, 0, 5) }}"
                                    data-end="{{ substr($course->end_time, 0, 5) }}"
                                @endif
                            >
                                <strong>{{ $course->name }}</strong><br>
                                {{ substr($course->start_time, 0, 5) }}–{{ substr($course->end_time, 0, 5) }}<br>
                                {{ $course->room?->code ?? '未指定教室' }} · {{ $course->teacher?->name ?? '未指派' }}
                                @if ($isAdmin)
                                    <br><a href="{{ route('courses.edit', $course) }}">編輯</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if (count($outsideCourses))
        <h2>週曆時段外的課程（週曆顯示 08:00–22:00）</h2>
        <table>
            <thead><tr><th>課程</th><th>老師</th><th>日期</th><th>時間</th><th>教室</th>@if ($isAdmin)<th>操作</th>@endif</tr></thead>
            <tbody>
                @foreach ($outsideCourses as $course)
                    <tr>
                        <td>{{ $course->name }}</td>
                        <td>{{ $course->teacher?->name ?? '未指派' }}</td>
                        <td>{{ $course->date->format('Y-m-d') }}</td>
                        <td>{{ substr($course->start_time, 0, 5) }}–{{ substr($course->end_time, 0, 5) }}</td>
                        <td>{{ $course->room?->code ?? '未指定教室' }}</td>
                        @if ($isAdmin)<td><a href="{{ route('courses.edit', $course) }}">編輯</a></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection

@if ($isAdmin)
    @push('scripts')
        <script>
            const calendarMessage = document.getElementById('calendar-message');
            let draggedCourse = null;
            let dragGrabOffset = 0;

            document.querySelectorAll('.course-event[draggable="true"]').forEach((course) => {
                course.addEventListener('dragstart', (event) => {
                    draggedCourse = course;
                    dragGrabOffset = event.clientY - course.getBoundingClientRect().top;
                    course.classList.add('dragging');
                    event.dataTransfer.effectAllowed = 'move';
                });
                course.addEventListener('dragend', () => {
                    course.classList.remove('dragging');
                    draggedCourse = null;
                    document.querySelectorAll('.drag-over').forEach((slot) => slot.classList.remove('drag-over'));
                });
            });

            document.querySelectorAll('.day-timeline').forEach((timeline) => {
                const slots = [...timeline.querySelectorAll('.drop-slot')];

                timeline.addEventListener('dragover', (event) => {
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'move';
                    document.querySelectorAll('.drag-over').forEach((slot) => slot.classList.remove('drag-over'));
                    const offset = Math.max(0, Math.min(timeline.clientHeight - 1, event.clientY - timeline.getBoundingClientRect().top));
                    const slotIndex = Math.floor(Math.max(0, offset - dragGrabOffset) / 60);
                    slots[slotIndex]?.classList.add('drag-over');
                });

                timeline.addEventListener('dragleave', (event) => {
                    if (!timeline.contains(event.relatedTarget)) {
                        slots.forEach((slot) => slot.classList.remove('drag-over'));
                    }
                });

                timeline.addEventListener('drop', async (event) => {
                    event.preventDefault();
                    slots.forEach((slot) => slot.classList.remove('drag-over'));
                    if (!draggedCourse) return;

                    const offset = Math.max(0, Math.min(timeline.clientHeight - 1, event.clientY - timeline.getBoundingClientRect().top));
                    const slotIndex = Math.floor(Math.max(0, offset - dragGrabOffset) / 60);
                    const startMinutes = Number(timeline.dataset.startMinute) + slotIndex * 30;
                    const [oldStartHour, oldStartMinute] = draggedCourse.dataset.start.split(':').map(Number);
                    const [oldEndHour, oldEndMinute] = draggedCourse.dataset.end.split(':').map(Number);
                    const duration = oldEndHour * 60 + oldEndMinute - oldStartHour * 60 - oldStartMinute;
                    const endMinutes = startMinutes + duration;

                    if (startMinutes < Number(timeline.dataset.startMinute) || endMinutes > Number(timeline.dataset.endMinute)) {
                        calendarMessage.textContent = '課程需安排在 08:00–22:00 範圍內。';
                        return;
                    }

                    const timeValue = (minutes) => `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`;
                    try {
                        const response = await fetch(draggedCourse.dataset.moveUrl, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': @json(csrf_token()),
                            },
                            body: JSON.stringify({
                                date: timeline.dataset.date,
                                start_time: timeValue(startMinutes),
                                end_time: timeValue(endMinutes),
                            }),
                        });
                        const result = await response.json();
                        if (!response.ok) {
                            const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : result.message;
                            throw new Error(validationMessage || '無法更新課程時間。');
                        }

                        window.location.reload();
                    } catch (error) {
                        calendarMessage.textContent = error.message || '更新課程時間失敗，請稍後再試。';
                    }
                });
            });
        </script>
    @endpush
@endif