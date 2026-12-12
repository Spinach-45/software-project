<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 教室照片與 360 全景 */
class RoomPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_page_shows_photos_and_placeholder_panorama(): void
    {
        $room = Room::create(['code' => 'M115', 'name' => '一般教室 115']);

        $this->get('/spaces/' . $room->id)
            ->assertOk()
            ->assertSee('images/rooms/115-1.webp')
            ->assertSee('示意用的 360 全景')
            ->assertSee('201panorama.webp');
    }

    public function test_room_with_own_panorama_has_no_placeholder_notice(): void
    {
        $room = Room::create(['code' => 'M101', 'name' => '一般教室 101']);

        $this->get('/spaces/' . $room->id)
            ->assertOk()
            ->assertSee('101panorama.webp')
            ->assertDontSee('示意用的 360 全景')
            ->assertSee('目前沒有這間教室的照片');
    }
}
