<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * 【模組三：志願排課】管理員功能
 * - 列出所有老師的課程、指派課程給老師
 * - 列出時間衝突的課程
 * - 週日曆 drag & drop 移動課程
 */
class CourseAdminController extends Controller
{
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
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $course->update($data);

        return response()->json(['message' => '課程時間已更新。']);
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
