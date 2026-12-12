<?php

namespace Tests\Feature;

use App\Mail\AccountRejected;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

/** 退回後重新申請、管理員封鎖帳號、寄信設定檢查 */
class AccountReapplyBlockTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        config(['services.google' => [
            'client_id' => 'test-id',
            'client_secret' => 'test-secret',
            'redirect' => 'http://localhost/auth/google/callback',
        ]]);
    }

    private function fakeGoogle(string $id = 'g-123', string $email = 'g@gmail.com'): void
    {
        $user = (new GoogleUser)
            ->setRaw(['email_verified' => true])
            ->map(['id' => $id, 'email' => $email, 'name' => 'Google 同學']);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    private function rejected(array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'status' => 'rejected', 'role' => 'user', 'rejection_reason' => '請用學校信箱', 'password' => 'secret123',
        ]);
    }

    private function profile(array $extra = []): array
    {
        return $extra + ['name' => '王小華', 'phone' => '0912-345-678', 'role' => 'teacher'];
    }

    public function test_rejected_user_can_reapply_after_password_login(): void
    {
        $user = $this->rejected();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect('/reapply');
        $this->get('/reapply')->assertOk()->assertSee('請用學校信箱')->assertSee('重新送出申請');

        $this->post('/reapply', $this->profile())
            ->assertRedirect('/login')
            ->assertSessionHas('status', fn ($s) => str_contains($s, '已重新送出申請'));

        $user->refresh();
        $this->assertSame('pending', $user->status);
        $this->assertSame('teacher', $user->role);
        $this->assertSame('0912-345-678', $user->phone);
        $this->assertNull($user->rejection_reason);
        $this->assertNotNull($user->reapplied_at);
        $this->assertGuest();

        // 送出後就不能再進重新申請頁，登入會顯示待審核
        $this->get('/reapply')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors(['email' => '你的帳號尚未通過審核，請等待管理員審核']);

        // 管理員看得到是重新申請
        $this->actingAs($this->admin)->get('/admin/users')->assertSee('退回後重新申請');
    }

    public function test_rejected_google_user_is_sent_to_reapply(): void
    {
        $user = $this->rejected(['email' => 'g@gmail.com', 'google_id' => 'g-123']);
        $this->fakeGoogle();

        $this->get('/auth/google/callback?code=xyz&state=abc')->assertRedirect('/reapply');
        $this->assertGuest();
        $this->post('/reapply', $this->profile(['role' => 'user']))->assertRedirect('/login');
        $this->assertSame('pending', $user->fresh()->status);
    }

    public function test_reapply_needs_login_and_cannot_become_admin(): void
    {
        $user = $this->rejected();

        $this->get('/reapply')->assertRedirect('/login');
        $this->post('/reapply', $this->profile())->assertRedirect('/login');
        $this->assertSame('rejected', $user->fresh()->status);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $this->post('/reapply', $this->profile(['role' => 'admin']))->assertSessionHasErrors('role');
        $this->assertSame('rejected', $user->fresh()->status);
    }

    public function test_blocked_while_on_reapply_page_cannot_submit(): void
    {
        $user = $this->rejected();
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $user->update(['status' => 'blocked']);

        $this->post('/reapply', $this->profile())->assertRedirect('/login');
        $this->assertSame('blocked', $user->fresh()->status);
    }

    public function test_admin_can_block_and_unblock(): void
    {
        $user = User::factory()->create(['status' => 'pending', 'role' => 'user', 'password' => 'secret123']);

        $this->actingAs($this->admin)
            ->patch("/admin/users/{$user->id}", ['status' => 'blocked', 'role' => 'user'])
            ->assertSessionHasNoErrors();
        $this->assertSame('blocked', $user->fresh()->status);
        $this->post('/logout');

        // 不能登入，也不會進重新申請頁
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect()
            ->assertSessionHasErrors(['email' => '這個帳號已被管理員封鎖，無法登入或重新申請']);
        $this->assertGuest();
        $this->get('/reapply')->assertRedirect('/login');

        // 解除封鎖
        $this->actingAs($this->admin)
            ->patch("/admin/users/{$user->id}", ['status' => 'approved', 'role' => 'user'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_cannot_block_self(): void
    {
        $this->actingAs($this->admin)
            ->patch("/admin/users/{$this->admin->id}", ['status' => 'blocked', 'role' => 'admin'])
            ->assertSessionHasErrors('user');
        $this->assertSame('approved', $this->admin->fresh()->status);
    }

    public function test_blocked_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create(['status' => 'approved', 'role' => 'user']);
        $this->actingAs($user)->get('/reservations')->assertOk();

        $user->update(['status' => 'blocked']);

        $this->get('/reservations')->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_blocked_google_account_cannot_login_or_register_again(): void
    {
        User::factory()->create(['email' => 'g@gmail.com', 'google_id' => 'g-123', 'status' => 'blocked']);

        // 同一個 Google 帳號
        $this->fakeGoogle();
        $this->get('/auth/google/callback?code=xyz&state=abc')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => '這個帳號已被管理員封鎖，無法登入或重新申請']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_blocked_email_cannot_register_with_another_google_account(): void
    {
        User::factory()->create(['email' => 'g@gmail.com', 'google_id' => 'old-id', 'status' => 'blocked']);

        $this->fakeGoogle('new-id', 'G@gmail.com');
        $this->get('/auth/google/callback?code=xyz&state=abc')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => '這個帳號已被管理員封鎖，無法登入或重新申請']);
        $this->assertDatabaseCount('users', 2);

        // 直接送註冊表單也擋
        $this->withSession(['google_profile' => ['google_id' => 'new-id', 'email' => 'g@gmail.com', 'name' => 'x']])
            ->post('/auth/google/register', $this->profile())
            ->assertSessionHasErrors(['email' => '這個帳號已被管理員封鎖，無法登入或重新申請']);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_blocked_password_account_cannot_be_reclaimed_with_google(): void
    {
        User::factory()->create(['email' => 'g@gmail.com', 'google_id' => null, 'status' => 'blocked']);

        $this->fakeGoogle();
        $this->get('/auth/google/callback?code=xyz&state=abc')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_changing_reason_resends_rejection_mail(): void
    {
        Mail::fake();
        $user = $this->rejected();

        $this->actingAs($this->admin)
            ->patch("/admin/users/{$user->id}", ['status' => 'rejected', 'role' => 'user', 'rejection_reason' => '請用學校信箱'])
            ->assertSessionHasNoErrors();
        Mail::assertNothingSent();

        $this->actingAs($this->admin)
            ->patch("/admin/users/{$user->id}", ['status' => 'rejected', 'role' => 'user', 'rejection_reason' => '請改用 @ncnu.edu.tw 信箱'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, '已寄退回通知信到'));
        Mail::assertSent(AccountRejected::class, 1);
    }

    public function test_admin_page_shows_missing_mail_settings(): void
    {
        config(['mail.default' => 'gmail', 'services.gmail' => ['client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => null]]);

        $this->actingAs($this->admin)->get('/admin/users')
            ->assertSee('退回通知信目前寄不出去')
            ->assertSee('GMAIL_REFRESH_TOKEN');

        $this->actingAs($this->admin)->post('/admin/users/mail-test')
            ->assertSessionHasErrors(['mail' => '無法寄測試信：伺服器尚未設定 GMAIL_REFRESH_TOKEN，設定方式見 docs/寄信設定.md']);
    }

    public function test_mail_test_reports_expired_token(): void
    {
        config(['mail.default' => 'gmail', 'services.gmail' => ['client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => 'token']]);
        Http::fake(['*' => Http::response(['error' => 'invalid_grant', 'error_description' => 'Token has been expired or revoked.'], 400)]);

        $this->actingAs($this->admin)->get('/admin/users')->assertDontSee('退回通知信目前寄不出去');
        $this->actingAs($this->admin)->post('/admin/users/mail-test')->assertSessionHasErrors('mail');
        $this->assertStringContainsString('GMAIL_REFRESH_TOKEN 已失效', session('errors')->first('mail'));
    }

    public function test_mail_test_sends_to_admin(): void
    {
        config(['mail.default' => 'gmail', 'services.gmail' => ['client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => 'token']]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'abc']),
            'gmail.googleapis.com/*' => Http::response(['id' => '1']),
        ]);

        $this->actingAs($this->admin)->post('/admin/users/mail-test')
            ->assertSessionHas('status', fn ($s) => str_contains($s, $this->admin->email));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'gmail.googleapis.com')
            && str_contains(base64_decode(strtr($r['raw'], '-_', '+/')), $this->admin->email));
    }

    public function test_mail_test_goes_to_typed_address(): void
    {
        config(['mail.default' => 'gmail', 'services.gmail' => ['client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => 'token']]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'abc']),
            'gmail.googleapis.com/*' => Http::response(['id' => '1']),
        ]);

        $this->actingAs($this->admin)->post('/admin/users/mail-test', ['to' => 'me@gmail.com'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'me@gmail.com'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'gmail.googleapis.com')
            && str_contains(base64_decode(strtr($r['raw'], '-_', '+/')), 'To: me@gmail.com'));

        $this->actingAs($this->admin)->post('/admin/users/mail-test', ['to' => 'not-an-email'])->assertSessionHasErrors('to');
    }

    public function test_rejection_mail_goes_to_rejected_user_not_admin(): void
    {
        config(['mail.default' => 'gmail', 'services.gmail' => ['client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => 'token']]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'abc']),
            'gmail.googleapis.com/*' => Http::response(['id' => '1']),
        ]);
        $this->admin->update(['email' => 'admin@example.com']);
        $user = User::factory()->create(['email' => 'student@gmail.com', 'status' => 'pending', 'role' => 'user']);

        $this->actingAs($this->admin)
            ->patch("/admin/users/{$user->id}", ['status' => 'rejected', 'role' => 'user', 'rejection_reason' => '資料不完整'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, '已寄退回通知信到 student@gmail.com'));

        Http::assertSent(function ($r) {
            if (! str_contains($r->url(), 'gmail.googleapis.com')) {
                return false;
            }
            $raw = base64_decode(strtr($r['raw'], '-_', '+/'));

            return (bool) preg_match('/^To: .*student@gmail\.com/m', $raw) && ! str_contains($raw, 'admin@example.com');
        });
    }
}
