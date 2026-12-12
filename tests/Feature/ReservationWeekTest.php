<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** 模組二：教室週借用表 */
class ReservationWeekTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Room $room;

    private Room $other;

    private Carbon $monday;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create(['name' => '陳同學', 'email' => 'u@example.com', 'password' => 'password', 'role' => 'user', 'status' => 'approved']);
        $this->room = Room::create(['code' => 'M101', 'name' => '一般教室 101']);
        $this->other = Room::create(['code' => 'M102', 'name' => '一般教室 102']);
        $this->monday = Carbon::parse('2026-12-14'); // 星期一
    }

    private function reserve(Room $room, Carbon $date, string $start, string $end, string $status): void
    {
        Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $room->id, 'date' => $date,
            'start_time' => $start, 'end_time' => $end, 'status' => $status,
        ]);
    }

    public function test_week_shows_reservations_and_courses_of_selected_room_and_week(): void
    {
        $this->reserve($this->room, $this->monday->copy()->addDays(2), '13:00', '15:00', 'approved');
        $this->reserve($this->room, $this->monday->copy()->addDays(3), '09:30', '10:30', 'pending');
        $this->reserve($this->room, $this->monday->copy()->addDays(4), '16:00', '17:00', 'rejected');
        $this->reserve($this->other, $this->monday, '18:00', '19:00', 'approved');
        $this->reserve($this->room, $this->monday->copy()->addWeek(), '20:00', '21:00', 'approved');
        Course::create(['name' => '軟體工程', 'room_id' => $this->room->id, 'date' => $this->monday, 'start_time' => '09:00', 'end_time' => '12:00']);
        Course::create(['name' => '別間的課', 'room_id' => $this->other->id, 'date' => $this->monday, 'start_time' => '09:00', 'end_time' => '12:00']);

        $this->actingAs($this->user)
            ->get('/reservations/week?room_id='.$this->room->id.'&week=2026-12-16')
            ->assertOk()
            ->assertDontSee('這個頁面還沒做')
            ->assertSee('2026-12-14')
            ->assertSee('2026-12-20')
            ->assertSee('13:00–15:00')
            ->assertSee('09:30–10:30')
            ->assertSee('軟體工程')
            ->assertDontSee('16:00–17:00')   // 退件不顯示
            ->assertDontSee('18:00–19:00')   // 別間教室
            ->assertDontSee('20:00–21:00')   // 下一週
            ->assertDontSee('別間的課');
    }

    public function test_week_links_to_previous_and_next_week(): void
    {
        $this->actingAs($this->user)
            ->get('/reservations/week?room_id='.$this->room->id.'&week=2026-12-14')
            ->assertOk()
            ->assertSee('week=2026-12-07', false)
            ->assertSee('week=2026-12-21', false);
    }

    public function test_week_defaults_to_first_room_and_this_week(): void
    {
        $this->actingAs($this->user)->get('/reservations/week')
            ->assertOk()
            ->assertSee(now()->startOfWeek()->toDateString())
            ->assertSee('M101');
    }

    public function test_invalid_week_falls_back_to_this_week(): void
    {
        $this->actingAs($this->user)->get('/reservations/week?week=abc')
            ->assertOk()
            ->assertSee(now()->startOfWeek()->toDateString());
    }

    public function test_overlapping_events_are_shown_side_by_side(): void
    {
        // 兩筆待審核重疊、一筆緊接在後面（不算重疊）
        $this->reserve($this->room, $this->monday, '10:00', '12:00', 'pending');
        $this->reserve($this->room, $this->monday, '11:00', '13:00', 'pending');
        $this->reserve($this->room, $this->monday, '13:00', '14:00', 'pending');

        $events = $this->actingAs($this->user)
            ->get('/reservations/week?room_id='.$this->room->id.'&week=2026-12-14')
            ->assertOk()
            ->viewData('events')
            ->keyBy('time');

        $this->assertSame([0, 2], [$events['10:00–12:00']['lane'], $events['10:00–12:00']['lanes']]);
        $this->assertSame([1, 2], [$events['11:00–13:00']['lane'], $events['11:00–13:00']['lanes']]);
        $this->assertSame([0, 1], [$events['13:00–14:00']['lane'], $events['13:00–14:00']['lanes']]);
    }
}
