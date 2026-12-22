<?php

namespace App\Http\Controllers\Courses;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Spaces\SpaceController;
use App\Models\Course;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\CollegeSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * 【模組三：志願排課】負責人：shawn-tsai
 *
 * 登入才能使用，限老師與管理員。需求：
 * - 老師登記想排課的時段（課程、日期、區間、希望的教室），新增/修改/刪除
 * - 清單列出自己的課程，只能調整自己的課程
 * - 週日曆檢視所有排課狀態
 */
class CourseController extends Controller
{
    use ChecksCollegeSchedule;

    public function index(Request $request)
    {
        $query = Course::query()->with(['room', 'teacher']);
        if (! $request->user()->isAdmin()) {
            $query->where('teacher_id', $request->user()->id);
        }

        $courses = $query->orderBy('date')->orderBy('start_time')->get();
        $isAdmin = $request->user()->isAdmin();

        return view('courses.index', compact('courses', 'isAdmin'));
    }

    public function calendar(Request $request)
    {
        $validated = $request->validate([
            'week' => ['nullable', 'date_format:Y-m-d'],
            'room_id' => ['nullable', 'integer'],
        ]);
        $rooms = Room::orderBy('code')->get();
        // 選了教室就只看這間教室的課，點空白格子新增時也會帶入這間教室
        $room = $rooms->firstWhere('id', (int) ($validated['room_id'] ?? 0));
        $weekStart = Carbon::parse($validated['week'] ?? now()->toDateString())->startOfWeek();
        $weekEnd = $weekStart->copy()->endOfWeek();
        $days = collect(range(0, 6))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));
        $courses = Course::with(['teacher', 'room'])
            // 用 whereDate：SQLite 會把日期存成「Y-m-d 00:00:00」，whereBetween 會漏掉週日
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->when($room, fn ($query, Room $room) => $query->where('room_id', $room->id))
            ->orderBy('start_time')
            ->get();

        $startMinute = Reservation::OPEN_HOUR * 60;
        $endMinute = Reservation::CLOSE_HOUR * 60;

        $slots = [];
        for ($minute = $startMinute; $minute < $endMinute; $minute += 30) {
            $slots[] = [
                'start' => $this->formatMinutes($minute),
                'end' => $this->formatMinutes(min($minute + 30, $endMinute)),
            ];
        }

        $dayEvents = [];
        $outsideCourses = [];
        foreach ($courses as $course) {
            $start = $this->timeToMinutes($course->start_time);
            $end = $this->timeToMinutes($course->end_time);
            $day = $course->date->format('Y-m-d');

            if ($start < $startMinute || $end > $endMinute) {
                $outsideCourses[] = $course;

                continue;
            }

            $dayEvents[$day][] = [
                'course' => $course,
                'top' => ($start - $startMinute) * 2,
                'height' => ($end - $start) * 2,
                'start' => $start,
                'end' => $end,
            ];
        }

        $coursesByDay = [];
        foreach ($dayEvents as $day => $events) {
            usort($events, fn (array $first, array $second) => $first['start'] <=> $second['start']);
            $clusters = [];

            foreach ($events as $event) {
                $lastCluster = count($clusters) - 1;
                if ($lastCluster < 0 || $event['start'] >= $clusters[$lastCluster]['end']) {
                    $clusters[] = ['end' => $event['end'], 'events' => [$event]];
                } else {
                    $clusters[$lastCluster]['events'][] = $event;
                    $clusters[$lastCluster]['end'] = max($clusters[$lastCluster]['end'], $event['end']);
                }
            }

            foreach ($clusters as $cluster) {
                $laneEnds = [];
                $clusterEvents = [];
                foreach ($cluster['events'] as $event) {
                    $lane = 0;
                    while (isset($laneEnds[$lane]) && $laneEnds[$lane] > $event['start']) {
                        $lane++;
                    }
                    $laneEnds[$lane] = $event['end'];
                    $event['lane'] = $lane;
                    $clusterEvents[] = $event;
                }

                $laneCount = count($laneEnds);
                foreach ($clusterEvents as $event) {
                    $event['left'] = 100 * $event['lane'] / $laneCount;
                    $event['width'] = 100 / $laneCount;
                    $coursesByDay[$day][] = $event;
                }
            }
        }

        $isAdmin = $request->user()->isAdmin();
        $freeSlots = $this->freeSlots($days, $slots, $coursesByDay, $room !== null);

        return view('courses.calendar', compact(
            'courses',
            'rooms',
            'room',
            'freeSlots',
            'coursesByDay',
            'days',
            'isAdmin',
            'startMinute',
            'endMinute',
            'outsideCourses',
            'slots',
            'weekStart',
        ));
    }

    /**
     * 週日曆上可以直接點來新增課程的格子：[日期][第幾格] => [開始時間, 預設結束時間]。
     * 已過去的時段不能點；選了教室時，這間教室已有課的格子也不能點。
     * 預設排一小時；下一格已被佔用或到了 22:00，就只排 30 分鐘。
     */
    private function freeSlots($days, array $slots, array $coursesByDay, bool $oneRoom): array
    {
        $now = now();
        $free = [];
        foreach ($days as $day) {
            $key = $day->toDateString();
            if ($key < $now->toDateString()) {
                continue;
            }
            $busy = function (int $index) use ($oneRoom, $coursesByDay, $key, $slots) {
                if (! $oneRoom) {
                    return false;
                }
                $start = $this->timeToMinutes($slots[$index]['start']);
                foreach ($coursesByDay[$key] ?? [] as $event) {
                    if ($event['start'] < $start + 30 && $start < $event['end']) {
                        return true;
                    }
                }

                return false;
            };
            foreach ($slots as $index => $slot) {
                if ($busy($index) || ($key === $now->toDateString() && $slot['start'] < $now->format('H:i'))) {
                    continue;
                }
                $end = isset($slots[$index + 1]) && ! $busy($index + 1) ? $slots[$index + 1]['end'] : $slot['end'];
                $free[$key][$index] = [$slot['start'], $end];
            }
        }

        return $free;
    }

    /**
     * 排課表單用：某間教室某一天已經被誰用掉（管院課表、借用、其他排課），回傳 JSON。
     * 管院課表和已通過的借用會擋排課；待審核的借用和其他排課只提醒。
     */
    public function roomSchedule(Request $request, CollegeSchedule $college)
    {
        // 這是給排課頁用的 JSON 查詢，參數錯誤時回 422 JSON，不要跳轉（否則錯誤訊息會跑到下一個頁面）
        $validator = \Illuminate\Support\Facades\Validator::make($request->query(), [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'course' => ['nullable', 'integer'],
            'teacher' => ['nullable', 'integer'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }
        $data = $validator->validated();
        $room = Room::findOrFail($data['room_id']);
        // 這門課要排給誰：老師就是自己，管理員則是表單上指派的老師
        $applicantId = $request->user()->isAdmin() ? (int) ($data['teacher'] ?? 0) : $request->user()->id;
        $events = [];

        $collegeEvents = $college->forDate(Carbon::parse($data['date']));
        $code = SpaceController::planCode($room->code);
        foreach ($collegeEvents ?? [] as $e) {
            if ($e['code'] === $code) {
                $events[] = $this->scheduleEvent($e['start'], $e['end'], '管院課表', $e['title'], 'college', true);
            }
        }

        $room->reservations()
            ->whereDate('date', $data['date'])
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->get()
            ->each(function (Reservation $r) use (&$events) {
                $blocking = in_array($r->status, Reservation::OCCUPYING, true);
                $events[] = $this->scheduleEvent($r->start_time, $r->end_time,
                    '借用（'.Reservation::STATUSES[$r->status].'）', $r->purpose ?: '空間借用', 'reservation', $blocking);
            });

        $room->courses()
            ->with('teacher')
            ->whereDate('date', $data['date'])
            ->when($data['course'] ?? null, fn ($query, $id) => $query->whereKeyNot($id))
            ->get()
            ->each(function (Course $c) use (&$events, $applicantId) {
                $events[] = $this->scheduleEvent($c->start_time, $c->end_time,
                    '其他排課', $c->name.($c->teacher ? '・'.$c->teacher->name : ''), 'course', false)
                    // 同一位老師自己的課不用聯絡
                    + ['contact' => $c->teacher_id === $applicantId ? null : $c->teacherContact()];
            });

        usort($events, fn (array $a, array $b) => [$a['start'], $a['end']] <=> [$b['start'], $b['end']]);

        return response()->json([
            'room' => $room->code.' '.$room->name,
            'college_failed' => $collegeEvents === null,
            'week_url' => $room->is_reservable
                ? route('reservations.week', ['room_id' => $room->id, 'week' => $data['date']])
                : null,
            'events' => $events,
        ]);
    }

    private function scheduleEvent(string $start, string $end, string $label, string $title, string $kind, bool $blocking): array
    {
        return [
            'start' => Reservation::hhmm($start),
            'end' => Reservation::hhmm($end),
            'label' => $label,
            'title' => $title,
            'kind' => $kind,
            'blocking' => $blocking,
        ];
    }

    public function create(Request $request)
    {
        $rooms = Room::orderBy('code')->get();
        $teachers = $request->user()->isAdmin()
            ? $this->availableTeachers()
            : collect();
        // 從排課週日曆點空白格子進來時，會帶上教室、日期和時段（格式不對的就忽略）
        $prefill = array_filter([
            'room_id' => $rooms->contains('id', $request->integer('room_id')) ? (string) $request->integer('room_id') : null,
            'date' => $this->validDate($request->query('date')),
            'start_time' => $this->halfHour($request->query('start_time')),
            'end_time' => $this->halfHour($request->query('end_time')),
        ]);
        $course = new Course;

        return view('courses.create', compact('course', 'rooms', 'teachers', 'prefill'));
    }

    private function validDate(mixed $date): ?string
    {
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return checkdate($m, $d, $y) ? $date : null;
    }

    private function halfHour(mixed $time): ?string
    {
        return is_string($time) && preg_match('/^((0[89]|1\d|2[01]):(00|30)|22:00)$/', $time) ? $time : null;
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->courseRules($request), $this->validationMessages());
        $this->ensureNoReservationConflict($data);
        $warning = $this->ensureNoCollegeConflict((int) ($data['room_id'] ?? 0), $data, 'room_id');
        $data['teacher_id'] = $request->user()->isAdmin()
            ? ($data['teacher_id'] ?? null)
            : $request->user()->id;

        $course = Course::create($data);

        return redirect($this->courseListUrl($request))
            ->with('status', '課程已新增。'.$warning)
            ->with('course_conflicts', $this->otherTeachersConflicts($course));
    }

    public function edit(Request $request, Course $course)
    {
        $this->authorizeOwner($request, $course);
        $rooms = Room::orderBy('code')->get();
        $teachers = $request->user()->isAdmin()
            ? $this->availableTeachers($course->teacher_id)
            : collect();

        return view('courses.edit', compact('course', 'rooms', 'teachers'));
    }

    public function update(Request $request, Course $course)
    {
        $this->authorizeOwner($request, $course);
        $data = $request->validate($this->courseRules($request, $course->teacher_id), $this->validationMessages());
        $this->ensureNoReservationConflict($data);
        $warning = $this->ensureNoCollegeConflict((int) ($data['room_id'] ?? 0), $data, 'room_id', $course);
        if (! $request->user()->isAdmin()) {
            $data['teacher_id'] = $request->user()->id;
        }

        $course->update($data);

        return redirect($this->courseListUrl($request))
            ->with('status', '課程已更新。'.$warning)
            ->with('course_conflicts', $this->otherTeachersConflicts($course));
    }

    public function destroy(Request $request, Course $course)
    {
        $this->authorizeOwner($request, $course);
        $course->delete();

        return redirect($this->courseListUrl($request))->with('status', '課程已刪除。');
    }

    private function courseRules(Request $request, ?int $includeTeacherId = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'regex:/^(0[89]|1\d|2[01]):(00|30)$/'],
            'end_time' => ['required', 'regex:/^((0[89]|1\d|2[01]):(00|30)|22:00)$/', 'after:start_time'],
            'note' => ['nullable', 'string'],
        ];

        if ($request->user()->isAdmin()) {
            $rules['teacher_id'] = [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($includeTeacherId) {
                    $query->where(function ($teacherQuery) {
                        $teacherQuery->where('role', 'teacher')->where('status', 'approved');
                    });
                    if ($includeTeacherId !== null) {
                        $query->orWhere('id', $includeTeacherId);
                    }
                }),
            ];
        }

        return $rules;
    }

    private function validationMessages(): array
    {
        return [
            'name.required' => '請輸入課程名稱。',
            'name.string' => '課程名稱格式不正確。',
            'name.max' => '課程名稱不可超過 255 個字。',
            'room_id.integer' => '請選擇有效的教室。',
            'room_id.exists' => '選擇的教室不存在。',
            'date.required' => '請選擇課程日期。',
            'date.date_format' => '課程日期格式不正確。',
            'start_time.required' => '請選擇開始時間。',
            'start_time.date_format' => '開始時間格式不正確。',
            'start_time.regex' => '開始時間要在 08:00–21:30 之間，以 30 分鐘為單位。',
            'end_time.required' => '請選擇結束時間。',
            'end_time.date_format' => '結束時間格式不正確。',
            'end_time.regex' => '結束時間要在 08:30–22:00 之間，以 30 分鐘為單位。',
            'end_time.after' => '結束時間必須晚於開始時間。',
            'teacher_id.integer' => '請選擇有效的老師。',
            'teacher_id.exists' => '選擇的老師帳號無效。',
        ];
    }

    private function availableTeachers(?int $includeTeacherId = null)
    {
        return User::query()
            ->where(function ($query) use ($includeTeacherId) {
                $query->where(function ($teacherQuery) {
                    $teacherQuery->where('role', 'teacher')->where('status', 'approved');
                });
                if ($includeTeacherId !== null) {
                    $query->orWhereKey($includeTeacherId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function ensureNoReservationConflict(array $data): void
    {
        if (empty($data['room_id'])) {
            return;
        }

        $conflict = Reservation::query()
            ->where('room_id', $data['room_id'])
            ->whereDate('date', $data['date'])
            ->whereIn('status', Reservation::OCCUPYING)
            ->get()
            ->first(fn (Reservation $reservation) => Reservation::overlaps(
                $reservation->start_time,
                $reservation->end_time,
                $data['start_time'],
                $data['end_time'],
            ));

        if ($conflict !== null) {
            throw ValidationException::withMessages([
                'room_id' => '此教室時段已有已通過的預約（'.Reservation::hhmm($conflict->start_time).'–'.Reservation::hhmm($conflict->end_time).'），請調整課程時間或教室。',
            ]);
        }
    }

    /**
     * 同教室、同日期、時段重疊的其他老師課程。志願可以重疊所以不擋，只列出聯絡資訊請老師自行協調。
     *
     * @return list<array{course: string, start: string, end: string, contact: array{name: string, email: string, phone: ?string}}>
     */
    private function otherTeachersConflicts(Course $course): array
    {
        if ($course->room_id === null) {
            return [];
        }

        return Course::with('teacher')
            ->whereKeyNot($course->id)
            ->where('room_id', $course->room_id)
            ->whereDate('date', $course->date->toDateString())
            ->whereNotNull('teacher_id')
            ->when($course->teacher_id, fn ($query, $id) => $query->where('teacher_id', '!=', $id))
            ->orderBy('start_time')
            ->get()
            ->filter(fn (Course $other) => Reservation::overlaps(
                $other->start_time, $other->end_time, $course->start_time, $course->end_time,
            ))
            ->map(fn (Course $other) => [
                'course' => $other->name,
                'start' => Reservation::hhmm($other->start_time),
                'end' => Reservation::hhmm($other->end_time),
                'contact' => $other->teacherContact(),
            ])
            ->values()
            ->all();
    }

    private function courseListUrl(Request $request): string
    {
        return $request->user()->isAdmin()
            ? route('admin.courses.index')
            : route('courses.index');
    }

    private function timeToMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }

    private function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** 老師只能調整自己的課程；管理員可調整全部 */
    private function authorizeOwner(Request $request, Course $course): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $course->teacher_id === $user->id, 403, '只能調整自己的課程');
    }
}
