<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** 教室照片與 360 全景 */
class RoomPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_without_panorama_shows_photos_but_no_panorama_section(): void
    {
        $room = Room::create(['code' => 'M115', 'name' => '一般教室 115']);

        $this->get('/spaces/' . $room->id)
            ->assertOk()
            ->assertSee('images/rooms/115-1.webp')
            ->assertDontSee('360 全景照片')
            ->assertDontSee('pannellum');
    }

    public function test_room_with_uploaded_panorama_shows_it(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('panoramas/m101.webp', 'x');
        $room = Room::create(['code' => 'M101', 'name' => '一般教室 101', 'panorama_path' => 'panoramas/m101.webp']);

        $this->get('/spaces/' . $room->id)
            ->assertOk()
            ->assertSee('360 全景照片')
            ->assertSee('m101.webp')
            ->assertSee('目前沒有這間教室的照片');
    }
}
