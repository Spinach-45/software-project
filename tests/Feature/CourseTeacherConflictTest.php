<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 同教室同時段已有其他老師選擇時，顯示對方聯絡資訊（志願可重疊，不擋下） */
class CourseTeacherConflictTest extends TestCase
{
    use RefreshDatabase;

    private User $wang;

    private User $li;

    private Room $room;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wang = $this->account('teacher', '王老師', 'wang@example.com', '0912-345-678');
        $this->li = $this->account('teacher', '李老師', 'li@example.com', '0922-000-111');
        $this->room = Room::create(['code' => 'M228', 'name' => '一般教室 228', 'is_reservable' => true]);
        $this->date = now()->addWeek()->startOfWeek()->toDateString();
    }

    private function account(string $role, string $name, string $email, ?string $phone): User
    {
        return User::factory()->create(compact('role', 'name', 'email', 'phone') + ['status' => 'approved']);
    }

    private function course(?User $teacher, string $start, string $end, array $extra = []): Course
    {
        return Course::create($extra + ['name' => '統計學', 'teacher_id' => $teacher?->id, 'room_id' => $this->room->id,
            'date' => $this->date, 'start_time' => $start, 'end_time' => $end]);
    }

    private function form(string $start, string $end, array $extra = []): array
    {
        return $extra + ['name' => '會計學', 'room_id' => $this->room->id, 'date' => $this->date,
            'start_time' => $start, 'end_time' => $end];
    }

    public function test_overlapping_course_is_saved_and_shows_other_teachers_contact(): void
    {
        $this->course($this->wang, '09:00', '11:00');

        $this->actingAs($this->li)->followingRedirects()
            ->post('/courses', $this->form('10:00', '12:00'))
            ->assertOk()
            ->assertSee('請自行聯絡對方協調')
            ->assertSee('王老師')->assertSee('wang@example.com')->assertSee('0912-345-678');

        $this->assertDatabaseHas('courses', ['name' => '會計學', 'teacher_id' => $this->li->id]);
        // 只提醒一次，重新整理就不再顯示
        $this->get('/courses')->assertOk()->assertDontSee('wang@example.com');
    }

    public function test_updating_into_an_occupied_slot_shows_contact(): void
    {
        $this->course($this->wang, '09:00', '11:00');
        $mine = $this->course($this->li, '14:00', '15:00');

        $this->actingAs($this->li)->put("/courses/{$mine->id}", $this->form('10:00', '11:00'))
            ->assertRedirect('/courses')
            ->assertSessionHas('course_conflicts', [[
                'course' => '統計學', 'start' => '09:00', 'end' => '11:00',
                'contact' => ['name' => '王老師', 'email' => 'wang@example.com', 'phone' => '0912-345-678'],
            ]]);
    }

    public function test_no_notice_without_a_real_conflict_with_another_teacher(): void
    {
        $otherRoom = Room::create(['code' => 'M229', 'name' => '一般教室 229', 'is_reservable' => true]);
        $this->course($this->wang, '08:00', '09:00'); // 剛好接在前面，不算重疊
        $this->course($this->wang, '09:00', '10:00', ['room_id' => $otherRoom->id]);
        $this->course($this->wang, '09:00', '10:00', ['date' => now()->addWeeks(2)->startOfWeek()->toDateString()]);
        $this->course($this->li, '09:00', '10:00'); // 自己的課
        $this->course(null, '09:00', '10:00'); // 還沒指派老師

        $this->actingAs($this->li)->post('/courses', $this->form('09:00', '10:00'))
            ->assertRedirect('/courses')
            ->assertSessionHas('course_conflicts', []);
        // 沒選教室就沒有衝突
        $this->post('/courses', $this->form('09:00', '10:00', ['room_id' => null]))
            ->assertSessionHas('course_conflicts', []);
    }

    public function test_admin_sees_contact_of_teachers_other_than_the_assigned_one(): void
    {
        $admin = $this->account('admin', '管理員', 'admin@example.com', null);
        $this->course($this->wang, '09:00', '10:00');
        $this->course($this->li, '09:00', '10:00');

        $this->actingAs($admin)->followingRedirects()
            ->post('/courses', $this->form('09:00', '10:00', ['teacher_id' => $this->li->id]))
            ->assertOk()->assertSee('wang@example.com')->assertDontSee('li@example.com');

        $url = "/courses/room-schedule?room_id={$this->room->id}&date={$this->date}";
        $contacts = array_column($this->getJson("{$url}&teacher={$this->li->id}")->assertOk()->json('events'), 'contact');
        $this->assertSame(['王老師'], array_column(array_filter($contacts), 'name'));
    }

    public function test_room_schedule_returns_only_name_email_and_phone(): void
    {
        $this->wang->update(['phone' => null]);
        $this->course($this->wang, '09:00', '10:00');
        $this->course($this->li, '10:00', '11:00');

        $events = $this->actingAs($this->li)
            ->getJson("/courses/room-schedule?room_id={$this->room->id}&date={$this->date}")
            ->assertOk()->json('events');

        $this->assertSame(['name' => '王老師', 'email' => 'wang@example.com', 'phone' => null], $events[0]['contact']);
        $this->assertNull($events[1]['contact']);
    }

    public function test_guests_and_general_users_cannot_get_contacts(): void
    {
        $this->course($this->wang, '09:00', '10:00');
        $url = "/courses/room-schedule?room_id={$this->room->id}&date={$this->date}";

        $this->getJson($url)->assertUnauthorized();
        $this->get('/spaces/usage?date='.$this->date)->assertDontSee('wang@example.com')->assertDontSee('0912-345-678');
        $this->actingAs($this->account('user', '同學', 'user@example.com', null))->getJson($url)->assertForbidden();
    }
}
