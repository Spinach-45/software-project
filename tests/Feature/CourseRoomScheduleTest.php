<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 排課頁顯示教室當天的管院課表、借用和其他排課 */
class CourseRoomScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_schedule_lists_college_reservations_and_courses(): void
    {
        config(['services.college_schedule.url' => 'https://college.test/exec']);
        $date = now()->addWeek()->startOfWeek()->toDateString();
        Http::fake(['*' => Http::response(['ok' => true, 'data' => [
            ['date' => $date, 'classroom' => 'R228', 'startTime' => '13:30', 'endTime' => '15:30', 'title' => '非營利組織'],
            ['date' => $date, 'classroom' => 'R229', 'startTime' => '08:00', 'endTime' => '09:00', 'title' => '別間教室'],
        ]])]);

        $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'approved', 'name' => '陳老師']);
        $room = Room::create(['code' => 'M228', 'name' => '一般教室 228', 'is_reservable' => true]);
        Reservation::create(['user_id' => $teacher->id, 'room_id' => $room->id, 'date' => $date,
            'start_time' => '10:00', 'end_time' => '12:00', 'purpose' => '讀書會', 'status' => 'approved']);
        Reservation::create(['user_id' => $teacher->id, 'room_id' => $room->id, 'date' => $date,
            'start_time' => '16:00', 'end_time' => '17:00', 'status' => 'rejected']);
        $mine = Course::create(['name' => '自己這門', 'room_id' => $room->id, 'teacher_id' => $teacher->id,
            'date' => $date, 'start_time' => '08:00', 'end_time' => '09:00']);
        Course::create(['name' => '統計學', 'room_id' => $room->id, 'teacher_id' => $teacher->id,
            'date' => $date, 'start_time' => '18:00', 'end_time' => '20:00']);

        $json = $this->actingAs($teacher)
            ->getJson("/courses/room-schedule?room_id={$room->id}&date={$date}&course={$mine->id}")
            ->assertOk()
            ->assertJsonPath('college_failed', false)
            ->json();

        $this->assertSame([
            ['10:00', '12:00', 'reservation', true],
            ['13:30', '15:30', 'college', true],
            ['18:00', '20:00', 'course', false],
        ], array_map(fn ($e) => [$e['start'], $e['end'], $e['kind'], $e['blocking']], $json['events']));
        $this->assertSame('非營利組織', $json['events'][1]['title']);
        $this->assertNotNull($json['week_url']);
    }

    public function test_course_forms_show_room_schedule_panel_and_only_teachers_can_query(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'approved']);
        $user = User::factory()->create(['role' => 'user', 'status' => 'approved']);
        $room = Room::create(['code' => 'M228', 'name' => '一般教室 228', 'is_reservable' => true]);

        $this->actingAs($teacher)->get('/courses/create')->assertOk()->assertSee('id="room-schedule"', false);
        $this->getJson('/courses/room-schedule?room_id=999&date=2026-01-01')->assertStatus(422);
        $this->actingAs($user)->getJson("/courses/room-schedule?room_id={$room->id}&date=2026-01-01")->assertForbidden();
    }
}
