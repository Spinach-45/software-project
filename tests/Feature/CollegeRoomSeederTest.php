<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Database\Seeders\CollegeRoomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 匯入管院與資管系教室 */
class CollegeRoomSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_rooms_without_overwriting_existing_ones(): void
    {
        Room::create(['code' => 'M115', 'name' => '原本的名稱', 'capacity' => 50]);
        Room::create(['code' => 'M268', 'name' => '會議廳 268', 'capacity' => 60]);

        $this->seed(CollegeRoomSeeder::class);
        $this->seed(CollegeRoomSeeder::class); // 重複執行不會多出資料

        $this->assertSame(29, Room::count());
        $this->assertSame(22, Room::where('is_reservable', true)->count());
        $this->assertSame('原本的名稱', Room::firstWhere('code', 'M115')->name);
        $this->assertSame(270, Room::firstWhere('code', 'M268')->capacity);
    }

    public function test_labs_cannot_be_borrowed(): void
    {
        $this->seed(CollegeRoomSeeder::class);
        $user = User::factory()->create(['role' => 'user', 'status' => 'approved']);
        $lab = Room::firstWhere('code', 'M103');

        $this->actingAs($user)->post('/reservations', [
            'room_id' => $lab->id, 'date' => now()->addDay()->toDateString(),
            'start_time' => '10:00', 'end_time' => '11:00', 'purpose' => '測試',
        ])->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('reservations', 0);
    }
}
