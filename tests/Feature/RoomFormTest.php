<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 管理員教室表單：設備只能從固定選項勾選、新增時可從平面圖選教室 */
class RoomFormTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    }

    public function test_create_form_shows_fixed_equipment_checkboxes(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/rooms/create')->assertOk();

        foreach (Room::EQUIPMENT_OPTIONS as $item) {
            $response->assertSee('name="equipment[]" value="' . $item . '"', false);
        }
        $response->assertDontSee('<textarea name="equipment"', false);
    }

    public function test_store_saves_checked_equipment_in_fixed_order(): void
    {
        $this->actingAs($this->admin)->post('/admin/rooms', [
            'code' => 'M206', 'name' => '一般教室（國企系）',
            'equipment' => ['白板', '投影機'],
        ])->assertRedirect('/admin/rooms');

        $this->assertSame('投影機、白板', Room::where('code', 'M206')->value('equipment'));
    }

    public function test_store_rejects_equipment_outside_fixed_options(): void
    {
        $this->actingAs($this->admin)->post('/admin/rooms', [
            'code' => 'M206', 'name' => '教室', 'equipment' => ['投影機', '雷射砲'],
        ])->assertSessionHasErrors('equipment.1');

        $this->assertDatabaseMissing('rooms', ['code' => 'M206']);
    }

    public function test_no_equipment_checked_saves_null(): void
    {
        $this->actingAs($this->admin)->post('/admin/rooms', ['code' => 'M206', 'name' => '教室'])
            ->assertRedirect('/admin/rooms');

        $this->assertNull(Room::where('code', 'M206')->value('equipment'));
    }

    public function test_edit_keeps_old_equipment_not_in_fixed_options(): void
    {
        $room = Room::create(['code' => 'M999', 'name' => '舊教室', 'equipment' => '投影機、自訂設備']);

        $this->actingAs($this->admin)->get("/admin/rooms/{$room->id}/edit")->assertOk()
            ->assertSee('name="equipment[]" value="投影機" checked', false)
            ->assertSee('name="equipment[]" value="自訂設備" checked', false)
            ->assertSee('name="equipment[]" value="白板"', false);

        $this->put("/admin/rooms/{$room->id}", [
            'code' => 'M999', 'name' => '舊教室', 'equipment' => ['自訂設備', '白板'],
        ])->assertRedirect('/admin/rooms');

        $this->assertSame('白板、自訂設備', $room->fresh()->equipment);
    }

    public function test_create_form_shows_floor_plan_picker_and_marks_existing_rooms(): void
    {
        Room::create(['code' => 'M115', 'name' => '一般教室 115']);

        $response = $this->actingAs($this->admin)->get('/admin/rooms/create')->assertOk()
            ->assertSee('從平面圖選擇教室')
            ->assertSee('images/floorplans/1f.webp', false)
            ->assertSee('name="map_x"', false)
            ->assertSee('aria-label="放大平面圖"', false)
            ->assertSee('全螢幕');

        $html = $response->getContent();
        // 115 已經有資料：方塊是灰的、不能點
        $this->assertMatchesRegularExpression('/class="room-picker-spot taken"[^>]*data-code="M115"[^>]*disabled/s', $html);
        // 112 還沒有資料：可以點
        $this->assertMatchesRegularExpression('/class="room-picker-spot"[^>]*data-code="M112" data-name="一般教室" data-floor="1F"/s', $html);
    }

    public function test_store_saves_map_position_from_picker(): void
    {
        $this->actingAs($this->admin)->post('/admin/rooms', [
            'code' => 'M112', 'name' => '一般教室', 'floor' => '1F', 'map_x' => 65.65, 'map_y' => 50.52,
        ])->assertRedirect('/admin/rooms');

        $room = Room::where('code', 'M112')->first();
        $this->assertEquals(65.65, (float) $room->map_x);
        $this->assertEquals(50.52, (float) $room->map_y);
    }
}
