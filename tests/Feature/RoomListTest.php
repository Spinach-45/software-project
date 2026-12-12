<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 教室列表與設備 */
class RoomListTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_and_detail_show_equipment(): void
    {
        $room = Room::create(['code' => 'M115', 'name' => '一般教室 115', 'equipment' => '投影機、投影螢幕、無線網路、白板、有線麥克風']);

        $this->get('/spaces?view=list')->assertOk()->assertSee('投影螢幕')->assertSee('等 5 項');
        $this->get('/spaces/' . $room->id)->assertOk()->assertSee('有線麥克風');
    }

    public function test_keyword_also_matches_equipment(): void
    {
        Room::create(['code' => 'M115', 'name' => '甲教室', 'equipment' => '投影機']);
        Room::create(['code' => 'M352', 'name' => '默契咖啡', 'equipment' => '咖啡機、沙發']);

        $this->get('/spaces?view=list&keyword=' . urlencode('咖啡機'))
            ->assertOk()->assertSee('默契咖啡')->assertDontSee('甲教室');
    }

    public function test_equipment_migration_fills_only_blank_rooms(): void
    {
        $blank = Room::create(['code' => 'M115', 'name' => 'a']);
        $filled = Room::create(['code' => 'M112', 'name' => 'b', 'equipment' => '自訂']);

        (require database_path('migrations/2026_12_12_000004_fill_room_equipment.php'))->up();

        $this->assertContains('投影機', $blank->fresh()->equipmentList());
        $this->assertSame('自訂', $filled->fresh()->equipment);
    }
}
