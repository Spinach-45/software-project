<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 上傳前檢查修正的問題 */
class FinalFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_page_shows_chinese_404(): void
    {
        $this->get('/nonexistent')->assertNotFound()->assertSee('找不到這個頁面');
        $this->get('/spaces/99999')->assertNotFound()->assertSee('找不到這個頁面');
    }

    public function test_room_schedule_with_bad_parameters_returns_json_error_without_redirect(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'approved']);

        $this->actingAs($teacher)
            ->get('/courses/room-schedule?room_id=abc&date=x')
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['room_id', 'date']]);

        // 錯誤訊息不會跑到下一個頁面
        $this->actingAs($teacher)->get('/courses')->assertOk()->assertDontSee('必須是整數');
    }

    public function test_too_many_login_attempts_are_blocked(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'status' => 'approved']);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => 'a@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertStatus(429);
    }
}
