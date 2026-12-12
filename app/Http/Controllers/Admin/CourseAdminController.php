<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Courses\ChecksCollegeSchedule;
use App\Models\Course;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * 【模組三：志願排課】管理員功能
 * - 列出所有老師的課程、指派課程給老師
 * - 列出時間衝突的課程
 * - 週日曆 drag & drop 移動課程
 */
class CourseAdminController extends Controller
{
    use ChecksCollegeSchedule;

    public function index()
    {
        $courses = Course::with(['teacher', 'room'])->orderBy('date')->orderBy('start_time')->get();

        return view('admin.courses.index', compact('courses'));
    }

    public function conflicts()
    {
        $roomConflicts = $this->findConflicts('room_id');
        $teacherConflicts = $this->findConflicts('teacher_id');

        return view('admin.courses.conflicts', compact('roomConflicts', 'teacherConflicts'));
    }

    public function move(Request $request, Course $course)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'regex:/^(0[89]|1\d|2[01]):(00|30)$/'],
            'end_time' => ['required', 'regex:/^((0[89]|1\d|2[01]):(00|30)|22:00)$/', 'after:start_time'],
        ], [
            'date.required' => '請提供課程日期。',
            'date.date_format' => '課程日期格式不正確。',
            'start_time.required' => '請提供開始時間。',
            'start_time.regex' => '開始時間要在 08:00–21:30 之間，以 30 分鐘為單位。',
            'end_time.required' => '請提供結束時間。',
            'end_time.regex' => '結束時間要在 08:30–22:00 之間，以 30 分鐘為單位。',
            'end_time.after' => '結束時間必須晚於開始時間。',
        ]);

        $this->ensureNoReservationConflict($course, $data);
        $warning = $this->ensureNoCollegeConflict($course->room_id, $data, 'course', $course);
        $course->update($data);

        // 拖拉完成後網頁會重新整理，提醒要放在下一頁顯示
        if ($warning !== '') {
            $request->session()->flash('status', '課程時間已更新。'.$warning);
        }

        return response()->json(['message' => '課程時間已更新。']);
    }

    private function ensureNoReservationConflict(Course $course, array $data): void
    {
        if ($course->room_id === null) {
            return;
        }

        $conflict = Reservation::query()
            ->where('room_id', $course->room_id)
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
                'course' => '此教室時段已有已通過的預約（'.Reservation::hhmm($conflict->start_time).'–'.Reservation::hhmm($conflict->end_time).'），課程無法移至此時段。',
            ]);
        }
    }

    /** @return Collection<int, Collection<int, Course>> */
    private function findConflicts(string $field): Collection
    {
        $courses = Course::with(['teacher', 'room'])
            ->whereNotNull($field)
            ->orderBy($field)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $groups = collect();
        $byResourceAndDate = $courses->groupBy(fn (Course $course) => implode('|', [
            $course->getAttribute($field),
            $course->date->toDateString(),
        ]));

        foreach ($byResourceAndDate as $sameResourceAndDate) {
            $group = collect();
            $groupEnd = null;

            foreach ($sameResourceAndDate as $course) {
                $start = $this->timeToMinutes($course->start_time);
                $end = $this->timeToMinutes($course->end_time);

                if ($group->isNotEmpty() && $start >= $groupEnd) {
                    if ($group->count() > 1) {
                        $groups->push($group);
                    }

                    $group = collect();
                    $groupEnd = null;
                }

                $group->push($course);
                $groupEnd = max($groupEnd ?? $end, $end);
            }

            if ($group->count() > 1) {
                $groups->push($group);
            }
        }

        return $groups;
    }

    private function timeToMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
