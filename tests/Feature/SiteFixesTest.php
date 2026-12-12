<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 全站檢查找到的問題：審核訊息、首頁排課卡片、中文驗證訊息、週曆漏掉週日 */
class SiteFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create(['name' => $role, 'email' => $email, 'password' => 'password', 'role' => $role, 'status' => 'approved']);
    }

    public function test_review_message_does_not_repeat_prefix(): void
    {
        $admin = $this->makeUser('admin', 'a@example.com');
        $user = $this->makeUser('user', 'u@example.com');
        $room = Room::create(['code' => 'M101', 'name' => '一般教室 101']);

        foreach (['approved' => '已通過：', 'rejected' => '已退件：'] as $decision => $prefix) {
            $r = Reservation::create([
                'user_id' => $user->id, 'room_id' => $room->id, 'date' => now()->addDays(3)->toDateString(),
                'start_time' => $decision === 'approved' ? '10:00' : '13:00', 'end_time' => $decision === 'approved' ? '12:00' : '15:00',
                'status' => 'pending',
            ]);

            $this->actingAs($admin)->patch("/admin/reservations/{$r->id}/review", ['decision' => $decision]);

            $status = session('status');
            $this->assertStringStartsWith($prefix, $status);
            $this->assertStringNotContainsString('已已', $status);
        }
    }

    public function test_home_course_card_for_guest_teacher_and_admin(): void
    {
        // 訪客也看得到入口（標示限老師），一般使用者登入後不顯示
        $this->get('/')->assertOk()->assertSee('志願排課')->assertSee('限老師');
        $this->actingAs($this->makeUser('user', 'u@example.com'))->get('/')->assertDontSee('志願排課');
        $this->actingAs($this->makeUser('teacher', 't@example.com'))->get('/')->assertSee('志願排課');
        $this->actingAs($this->makeUser('admin', 'a@example.com'))->get('/')->assertSee('志願排課');
    }

    public function test_validation_messages_are_chinese(): void
    {
        $admin = $this->makeUser('admin', 'a@example.com');
        Room::create(['code' => 'M101', 'name' => '一般教室 101']);

        $this->actingAs($admin)->post('/admin/rooms', ['code' => 'M101', 'name' => '', 'capacity' => -1, 'map_x' => 150])
            ->assertSessionHasErrors([
                'code' => '教室代碼已經被使用。',
                'name' => '請填寫名稱。',
                'capacity' => '容納人數不能小於 0。',
                'map_x' => '平面圖 X 座標必須介於 0 到 100 之間。',
            ]);
    }

    public function test_controller_custom_messages_still_win(): void
    {
        $teacher = $this->makeUser('teacher', 't@example.com');

        $this->actingAs($teacher)->post('/courses', ['name' => '', 'date' => now()->toDateString(), 'start_time' => '03:00', 'end_time' => '04:00'])
            ->assertSessionHasErrors([
                'name' => '請輸入課程名稱。',
                'start_time' => '開始時間要在 08:00–21:30 之間，以 30 分鐘為單位。',
            ]);
    }

    public function test_calendar_shows_sunday_courses(): void
    {
        $admin = $this->makeUser('admin', 'a@example.com');
        $monday = Carbon::parse('2026-12-07');
        Course::create(['name' => '週一的課', 'date' => $monday, 'start_time' => '09:00', 'end_time' => '10:00']);
        Course::create(['name' => '週日的課', 'date' => $monday->copy()->addDays(6), 'start_time' => '19:00', 'end_time' => '21:00']);
        Course::create(['name' => '下週一的課', 'date' => $monday->copy()->addDays(7), 'start_time' => '09:00', 'end_time' => '10:00']);

        $this->actingAs($admin)->get('/courses/calendar?week=2026-12-07')
            ->assertOk()
            ->assertSee('週一的課')
            ->assertSee('週日的課')
            ->assertDontSee('下週一的課');
    }
}
