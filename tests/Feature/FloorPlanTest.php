<?php

namespace Tests\Feature;

use App\Http\Controllers\Spaces\SpaceController;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 空間查詢頁預設顯示樓層平面圖，圖上有教室資料的房間可以點 */
class FloorPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_floor_plan_is_the_default_view(): void
    {
        $this->get('/spaces')
            ->assertOk()
            ->assertSee('images/floorplans/1f.webp')
            ->assertSee('1F 一樓');
    }

    public function test_room_on_plan_links_to_room_page(): void
    {
        $room = Room::create(['code' => 'M115', 'name' => '一般教室 115', 'floor' => '1F']);

        $this->get('/spaces?floor=1F')
            ->assertOk()
            ->assertSee('<a class="plan-spot" href="' . route('spaces.show', $room) . '"', false)
            ->assertSee('title="115 一般教室（點擊查看教室資訊）"', false);
    }

    public function test_floor_plan_has_zoom_and_display_mode_controls(): void
    {
        $this->get('/spaces?floor=1F')
            ->assertOk()
            ->assertSee('data-zoom="1"', false)
            ->assertSee('全螢幕')
            ->assertSee('data-mode="image"', false)
            ->assertSee('只顯示圖片')
            ->assertSee('圖例＋空間一覽')
            ->assertSee('<div class="plan-info">', false);
    }

    public function test_room_without_data_is_not_clickable(): void
    {
        $this->get('/spaces?floor=1F')
            ->assertOk()
            ->assertSee('data-label="116 育成中心培育室"', false)
            ->assertSee('這一層目前還沒有可查詢的教室資料');
    }

    public function test_every_floor_has_a_plan_image(): void
    {
        foreach (config('floorplans.floors') as $key => $plan) {
            $this->assertFileExists(public_path($plan['image']), $key);
            $this->get('/spaces?floor=' . $key)->assertOk()->assertSee($plan['image']);
        }
    }

    public function test_search_shows_room_list(): void
    {
        Room::create(['code' => 'M115', 'name' => '一般教室 115', 'floor' => '1F', 'type' => '一般教室']);
        Room::create(['code' => 'M268', 'name' => '會議室 268', 'floor' => '2F', 'type' => '會議室']);

        // 關鍵字搜尋用 PostgreSQL 的 ilike，測試用的 SQLite 不支援，所以用類型篩選
        $this->get('/spaces?type=' . urlencode('一般教室'))
            ->assertOk()
            ->assertSee('共 1 間教室')
            ->assertDontSee('images/floorplans/');
    }

    public function test_old_map_url_redirects(): void
    {
        $this->get('/spaces/map?floor=3F')->assertRedirect('/spaces?floor=3F');
    }

    public function test_plan_code_matching(): void
    {
        $this->assertSame('115', SpaceController::planCode('M115'));
        $this->assertSame('115', SpaceController::planCode(' m115 '));
        $this->assertSame('B11', SpaceController::planCode('MB11'));
        $this->assertSame('110-1', SpaceController::planCode('110-1'));
    }
}
