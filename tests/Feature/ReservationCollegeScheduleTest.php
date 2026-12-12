<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 借用要配合管院課表 */
class ReservationCollegeScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Room $room;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.college_schedule.url' => 'https://college.test/exec']);
        $this->user = User::factory()->create(['role' => 'user', 'status' => 'approved']);
        $this->room = Room::create(['code' => 'M228', 'name' => '一般教室 228']);
        $this->date = now()->addWeek()->startOfWeek()->toDateString();
    }

    private function fakeCourse(): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'data' => [[
            'date' => $this->date, 'classroom' => 'R228', 'startTime' => '13:30', 'endTime' => '15:30', 'title' => '非營利組織',
        ]]])]);
    }

    private function book(string $start, string $end)
    {
        return $this->actingAs($this->user)->post('/reservations', [
            'room_id' => $this->room->id, 'date' => $this->date, 'start_time' => $start, 'end_time' => $end,
        ]);
    }

    public function test_cannot_book_during_college_course(): void
    {
        $this->fakeCourse();

        $this->book('15:00', '16:00')->assertSessionHasErrors('start_time');
        $this->assertDatabaseCount('reservations', 0);

        $this->book('15:30', '16:30')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_week_view_shows_college_course(): void
    {
        $this->fakeCourse();

        $this->actingAs($this->user)->get('/reservations/week?room_id=' . $this->room->id . '&week=' . $this->date)
            ->assertOk()
            ->assertSee('管院課表・非營利組織');
    }

    public function test_admin_cannot_approve_over_college_course(): void
    {
        $this->fakeCourse();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $reservation = Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $this->room->id, 'date' => $this->date,
            'start_time' => '14:00', 'end_time' => '15:00', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->patch("/admin/reservations/{$reservation->id}/review", ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');

        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_booking_still_works_when_college_system_is_down(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);

        $this->book('14:00', '15:00')->assertSessionHas('status', fn ($s) => str_contains($s, '管院課表暫時讀不到'));
        $this->assertDatabaseCount('reservations', 1);
    }
}
