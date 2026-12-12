<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\CollegeSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 各教室使用情況總覽 */
class RoomUsageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.college_schedule.url' => 'https://college.test/exec']);
    }

    private function room(): Room
    {
        return Room::create(['code' => 'M228', 'name' => '一般教室 228', 'floor' => '2F']);
    }

    public function test_shows_college_courses_and_hides_borrower(): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'data' => [[
            'date' => '2026-12-14', 'classroom' => 'R228', 'startTime' => '13:30', 'endTime' => '15:30',
            'title' => '非營利組織', 'useType' => '管院課程', 'operator' => '某某承辦人',
        ]]])]);
        $user = User::factory()->create(['name' => '王小明', 'role' => 'user', 'status' => 'approved']);
        Reservation::create([
            'user_id' => $user->id, 'room_id' => $this->room()->id, 'date' => '2026-12-14',
            'start_time' => '09:00', 'end_time' => '10:00', 'purpose' => '私人讀書會', 'status' => 'approved',
        ]);

        $this->get('/spaces/usage?date=2026-12-14')
            ->assertOk()
            ->assertSee('非營利組織')
            ->assertSee('已借用')
            ->assertDontSee('王小明')
            ->assertDontSee('私人讀書會')
            ->assertDontSee('某某承辦人');
    }

    public function test_page_still_works_when_college_system_is_down(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);
        $this->room();

        $this->get('/spaces/usage?date=2026-12-14')
            ->assertOk()
            ->assertSee('管院課表暫時讀不到')
            ->assertSee('M228');
    }

    public function test_room_code_matching(): void
    {
        $this->assertSame('228', CollegeSchedule::roomCode('R228'));
        $this->assertSame('255', CollegeSchedule::roomCode('R255會議室'));
        $this->assertSame('B11', CollegeSchedule::roomCode('B11'));
        $this->assertSame('352', CollegeSchedule::roomCode('默契咖啡'));
        $this->assertNull(CollegeSchedule::roomCode('練舞區'));
    }
}
