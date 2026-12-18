<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 爬蟲檢查找到的問題 */
class CrawlFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $this->user = User::factory()->create(['role' => 'user', 'status' => 'approved']);
        $this->room = Room::create(['code' => 'M228', 'name' => '一般教室 228', 'is_reservable' => true]);
    }

    public function test_room_form_keeps_reservable_setting(): void
    {
        $this->actingAs($this->admin)->get("/admin/rooms/{$this->room->id}/edit")->assertOk()
            ->assertSee('name="is_reservable" value="1" checked', false)
            ->assertSee('name="equipment[]"', false)
            ->assertSee('name="description"', false);
        $this->get('/admin/rooms/create')->assertOk()->assertSee('name="is_reservable" value="1" checked', false);
    }

    public function test_bad_query_parameters_do_not_crash(): void
    {
        $this->get('/spaces/abc')->assertNotFound();
        $this->get('/spaces/99999999999999999999')->assertNotFound();
        foreach (['/spaces?capacity=abc', '/spaces?capacity=99999999999999999999', '/spaces?keyword[]=a', '/spaces?floor[]=1', '/spaces/usage?date[]=1'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->admin);
        foreach (['/reservations/week?week[]=1', '/reservations/create?date[]=1', '/admin/users?q[]=a', '/admin/users?role[]=a'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_cannot_book_a_time_that_already_passed_today(): void
    {
        $this->travelTo(now()->setTime(14, 10));
        $book = fn (string $start, string $end) => $this->actingAs($this->user)->post('/reservations', [
            'room_id' => $this->room->id, 'date' => now()->toDateString(), 'start_time' => $start, 'end_time' => $end,
        ]);

        $book('14:00', '15:00')->assertSessionHasErrors('start_time');
        $book('14:30', '15:00')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_user_can_cancel_only_own_reservation(): void
    {
        $reservation = Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $this->room->id, 'date' => now()->addWeek()->toDateString(),
            'start_time' => '10:00', 'end_time' => '11:00', 'status' => 'approved',
        ]);

        $this->actingAs($this->admin)->patch("/reservations/{$reservation->id}/cancel")->assertForbidden();
        $this->actingAs($this->user)->get('/reservations')->assertSee("/reservations/{$reservation->id}/cancel");
        $this->patch("/reservations/{$reservation->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $reservation->fresh()->status);

        $reservation->update(['status' => 'checked_out']);
        $this->patch("/reservations/{$reservation->id}/cancel")->assertSessionHasErrors('reservation');
        $this->assertSame('checked_out', $reservation->fresh()->status);
    }

    public function test_courses_cannot_overlap_college_schedule(): void
    {
        config(['services.college_schedule.url' => 'https://college.test/exec']);
        $date = now()->addWeek()->startOfWeek()->toDateString();
        Http::fake(['*' => Http::response(['ok' => true, 'data' => [[
            'date' => $date, 'classroom' => 'R228', 'startTime' => '13:30', 'endTime' => '15:30', 'title' => '非營利組織',
        ]]])]);
        $data = ['name' => '新課', 'room_id' => $this->room->id, 'date' => $date, 'start_time' => '14:00', 'end_time' => '15:00'];

        $this->actingAs($this->admin)->post('/courses', $data)->assertSessionHasErrors('room_id');
        $this->assertDatabaseCount('courses', 0);

        $course = Course::create(['start_time' => '09:00', 'end_time' => '10:00'] + $data);
        $this->put("/courses/{$course->id}", $data)->assertSessionHasErrors('room_id');
        $this->patchJson("/admin/courses/{$course->id}/move", ['date' => $date, 'start_time' => '14:00', 'end_time' => '15:00'])
            ->assertStatus(422);
        $this->assertStringStartsWith('09:00', $course->fresh()->start_time);

        // 時間教室沒動，只改名稱要能存
        $course->update(['start_time' => '14:00', 'end_time' => '15:00']);
        $this->put("/courses/{$course->id}", ['name' => '改名'] + $data)->assertSessionHasNoErrors();
    }
}
