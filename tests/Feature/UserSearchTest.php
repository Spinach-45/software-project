<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 帳號審核頁的搜尋 */
class UserSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => '管理員', 'role' => 'admin', 'status' => 'approved']);
        User::factory()->create(['name' => '林小明', 'email' => 'Ming@example.com', 'phone' => '0912-345-678', 'role' => 'user', 'status' => 'approved']);
        User::factory()->create(['name' => '陳老師', 'email' => 'chen@example.com', 'role' => 'teacher', 'status' => 'pending']);
    }

    /** 回傳搜尋結果裡的姓名 */
    private function search(string $query): array
    {
        $response = $this->actingAs($this->admin)->get('/admin/users?' . $query)->assertOk();

        return $response->viewData('pending')->concat($response->viewData('others'))->pluck('name')->sort()->values()->all();
    }

    public function test_search_by_name_email_or_phone(): void
    {
        $this->assertSame(['林小明'], $this->search('q=' . urlencode('小明')));
        $this->assertSame(['林小明'], $this->search('q=ming@'));
        $this->assertSame(['林小明'], $this->search('q=0912345'));
        $this->assertSame(['陳老師'], $this->search('q=CHEN'));
    }

    public function test_filter_by_role_and_wildcards_are_literal(): void
    {
        $this->assertSame(['陳老師'], $this->search('role=teacher'));
        $this->assertSame([], $this->search('q=%25'));
        $this->assertSame([], $this->search('q=_'));
        $this->assertCount(3, $this->search('q=&role=unknown'));
    }
}
