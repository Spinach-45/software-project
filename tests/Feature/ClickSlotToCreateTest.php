<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** 週借用表、排課週日曆：點空白格子直接新增，帶入教室、日期、時段 */
class ClickSlotToCreateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $teacher;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 10:10:00'); // 星期三

        $this->user = User::create(['name' => '陳同學', 'email' => 'u@example.com', 'password' => 'password', 'role' => 'user', 'status' => 'approved']);
        $this->teacher = User::create(['name' => '王老師', 'email' => 't@example.com', 'password' => 'password', 'role' => 'teacher', 'status' => 'approved']);
        $this->room = Room::create(['code' => 'M101', 'name' => '一般教室 101']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function bookUrl(string $date, string $start, string $end): string
    {
        return e(route('reservations.create', ['room_id' => $this->room->id, 'date' => $date, 'start_time' => $start, 'end_time' => $end]));
    }

    public function test_week_free_cells_link_to_create_form_with_room_date_and_time(): void
    {
        Reservation::create(['user_id' => $this->user->id, 'room_id' => $this->room->id, 'date' => '2026-12-17',
            'start_time' => '13:00', 'end_time' => '15:00', 'status' => 'approved']);

        $page = $this->actingAs($this->user)->get('/reservations/week?room_id='.$this->room->id.'&week=2026-12-16')->assertOk();

        // 空白格子：預設一小時
        $page->assertSee($this->bookUrl('2026-12-18', '09:00', '10:00'), false);
        // 下一格被佔用：只借 30 分鐘
        $page->assertSee($this->bookUrl('2026-12-17', '12:30', '13:00'), false);
        // 被佔用的格子不能點
        $page->assertDontSee($this->bookUrl('2026-12-17', '13:00', '14:00'), false);
        $page->assertDontSee($this->bookUrl('2026-12-17', '14:00', '15:00'), false);
        $page->assertSee($this->bookUrl('2026-12-17', '15:00', '16:00'), false);
        // 已經過去的日子和今天已過的時段不能點；21:30 只能借到 22:00
        $page->assertDontSee($this->bookUrl('2026-12-15', '09:00', '10:00'), false);
        $page->assertDontSee($this->bookUrl('2026-12-16', '10:00', '11:00'), false);
        $page->assertSee($this->bookUrl('2026-12-16', '10:30', '11:30'), false);
        $page->assertSee($this->bookUrl('2026-12-16', '21:30', '22:00'), false);
    }

    public function test_create_form_is_prefilled_from_query_and_ignores_bad_times(): void
    {
        $this->actingAs($this->user)
            ->get('/reservations/create?room_id='.$this->room->id.'&date=2026-12-18&start_time=14:30&end_time=15:30')
            ->assertOk()
            ->assertSee('value="2026-12-18"', false)
            ->assertSee('<option value="14:30" selected>', false)
            ->assertSee('<option value="15:30" selected>', false);

        $this->actingAs($this->user)
            ->get('/reservations/create?start_time=07:15&end_time=<b>')
            ->assertOk()
            ->assertSee('<option value="10:00" selected>', false)
            ->assertSee('<option value="12:00" selected>', false);
    }

    public function test_prefilled_booking_still_checks_conflicts(): void
    {
        Course::create(['name' => '軟體工程', 'room_id' => $this->room->id, 'date' => '2026-12-18', 'start_time' => '09:00', 'end_time' => '12:00']);

        $this->actingAs($this->user)
            ->post('/reservations', ['room_id' => $this->room->id, 'date' => '2026-12-18', 'start_time' => '11:00', 'end_time' => '12:00'])
            ->assertSessionHasErrors('start_time');
    }

    public function test_course_calendar_free_slots_link_to_create_with_room_when_selected(): void
    {
        Course::create(['name' => '軟體工程', 'room_id' => $this->room->id, 'teacher_id' => $this->teacher->id,
            'date' => '2026-12-18', 'start_time' => '09:00', 'end_time' => '12:00']);

        // 全部教室：只帶日期與時段，課程所在格子在別的教室仍可排
        $this->actingAs($this->teacher)->get('/courses/calendar?week=2026-12-16')->assertOk()
            ->assertSee(e(route('courses.create', ['date' => '2026-12-18', 'start_time' => '09:00', 'end_time' => '10:00'])), false);

        // 選了教室：帶入教室，這間教室有課的格子不能點
        $url = fn ($date, $s, $e) => e(route('courses.create', ['room_id' => $this->room->id, 'date' => $date, 'start_time' => $s, 'end_time' => $e]));
        $this->actingAs($this->teacher)->get('/courses/calendar?week=2026-12-16&room_id='.$this->room->id)->assertOk()
            ->assertSee('軟體工程')
            ->assertSee($url('2026-12-18', '08:00', '09:00'), false)
            ->assertSee($url('2026-12-18', '08:30', '09:00'), false)
            ->assertDontSee($url('2026-12-18', '09:00', '10:00'), false)
            ->assertDontSee($url('2026-12-18', '11:30', '12:00'), false)
            ->assertSee($url('2026-12-18', '12:00', '13:00'), false)
            ->assertDontSee($url('2026-12-15', '12:00', '13:00'), false);
    }

    public function test_course_create_form_is_prefilled_from_query(): void
    {
        $this->actingAs($this->teacher)
            ->get('/courses/create?room_id='.$this->room->id.'&date=2026-12-18&start_time=13:00&end_time=14:00')
            ->assertOk()
            ->assertSee('value="2026-12-18"', false)
            ->assertSeeInOrder(['<option value="'.$this->room->id.'"', 'selected'], false)
            ->assertSee('<option value="13:00" selected>', false)
            ->assertSee('<option value="14:00" selected>', false);
    }

    public function test_plain_user_cannot_open_course_create_even_with_prefill(): void
    {
        $this->actingAs($this->user)
            ->get('/courses/create?room_id='.$this->room->id.'&date=2026-12-18&start_time=13:00&end_time=14:00')
            ->assertForbidden();
    }
}
