<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 訪客看得到「排課」入口：點了先登入（提示限老師），登入後回到排課頁；一般使用者進入排課頁有清楚的無權限提示 */
class GuestCourseEntryTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create(['name' => $role, 'email' => $email, 'password' => 'password', 'role' => $role, 'status' => 'approved']);
    }

    public function test_guest_sees_course_link_in_nav_and_home(): void
    {
        $this->get('/')->assertOk()
            ->assertSee(route('courses.index'), false)
            ->assertSee('（限老師）')
            ->assertSee(route('reservations.index'), false);
    }

    public function test_guest_is_sent_to_login_with_teacher_only_notice(): void
    {
        $this->get('/courses')->assertRedirect('/login');

        $this->get('/login')->assertOk()->assertSee('志願排課限老師');
    }

    public function test_login_page_has_no_course_notice_by_default(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('志願排課限老師');
    }

    public function test_teacher_returns_to_courses_after_login(): void
    {
        $this->makeUser('teacher', 't@example.com');

        $this->get('/courses')->assertRedirect('/login');
        $this->post('/login', ['email' => 't@example.com', 'password' => 'password'])
            ->assertRedirect(route('courses.index'));
    }

    public function test_student_sees_clear_forbidden_page_on_courses(): void
    {
        $this->actingAs($this->makeUser('user', 'u@example.com'))->get('/courses')
            ->assertForbidden()
            ->assertSee('志願排課限')
            ->assertSee('一般使用者')
            ->assertSee('回首頁');
    }

    public function test_student_nav_hides_course_link(): void
    {
        $this->actingAs($this->makeUser('user', 'u@example.com'))->get('/')
            ->assertOk()->assertDontSee(route('courses.index'), false);
    }

    public function test_other_forbidden_pages_keep_generic_message(): void
    {
        $this->actingAs($this->makeUser('user', 'u@example.com'))->get('/admin/users')
            ->assertForbidden()->assertSee('你沒有權限使用這個功能')->assertDontSee('志願排課限');
    }
}
