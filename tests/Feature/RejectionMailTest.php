<?php

namespace Tests\Feature;

use App\Mail\AccountRejected;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** 退回註冊要填原因並寄信通知 */
class RejectionMailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $applicant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $this->applicant = User::factory()->create(['name' => '王小華', 'role' => 'user', 'status' => 'pending']);
    }

    private function reject(array $extra = [])
    {
        return $this->actingAs($this->admin)
            ->patch("/admin/users/{$this->applicant->id}", ['status' => 'rejected', 'role' => 'user'] + $extra);
    }

    public function test_reason_is_required_when_rejecting(): void
    {
        Mail::fake();

        $this->reject(['rejection_reason' => ' '])->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $this->applicant->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_rejecting_sends_mail_with_reason(): void
    {
        Mail::fake();

        $this->reject(['rejection_reason' => '請使用學校信箱註冊'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn ($s) => str_contains($s, '已寄退回通知信到'));

        $this->assertSame('請使用學校信箱註冊', $this->applicant->fresh()->rejection_reason);
        Mail::assertSent(AccountRejected::class, function (AccountRejected $mail) {
            return $mail->hasTo($this->applicant->email)
                && str_contains($mail->render(), '請使用學校信箱註冊');
        });

        // 已經退回的帳號再改角色，不用重填原因也不會再寄
        $this->reject(['role' => 'teacher'])->assertSessionHasNoErrors();
        Mail::assertSentCount(1);
        $this->assertSame('請使用學校信箱註冊', $this->applicant->fresh()->rejection_reason);

        // 改回通過就清掉原因
        $this->actingAs($this->admin)->patch("/admin/users/{$this->applicant->id}", ['status' => 'approved', 'role' => 'user']);
        $this->assertNull($this->applicant->fresh()->rejection_reason);
    }

    public function test_without_mail_settings_rejection_still_works(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->reject(['rejection_reason' => '資料不完整'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, '沒有寄出通知信'));
        $this->assertSame('rejected', $this->applicant->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_mail_failure_does_not_break_rejection(): void
    {
        config(['mail.default' => 'gmail', 'services.gmail' => ['client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => 'token']]);
        Http::fake(['*' => Http::response(['error' => 'invalid_grant'], 400)]);

        $this->reject(['rejection_reason' => '資料不完整'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, '寄送失敗'));
        $this->assertSame('rejected', $this->applicant->fresh()->status);
    }

    public function test_gmail_api_transport_sends_raw_message(): void
    {
        config(['mail.default' => 'gmail', 'services.gmail' => ['client_id' => 'id', 'client_secret' => 'secret', 'refresh_token' => 'token']]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'abc', 'expires_in' => 3599]),
            'gmail.googleapis.com/*' => Http::response(['id' => '1']),
        ]);

        $this->reject(['rejection_reason' => '資料不完整'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, '已寄退回通知信到'));

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'gmail.googleapis.com')) {
                return false;
            }
            $raw = base64_decode(strtr($request['raw'], '-_', '+/'));

            return $request->hasHeader('Authorization', 'Bearer abc')
                && str_contains($raw, $this->applicant->email);
        });
    }

    public function test_rejected_user_sees_reason_when_logging_in(): void
    {
        $this->applicant->update(['status' => 'rejected', 'rejection_reason' => '非本院師生', 'password' => 'secret123']);

        $this->post('/login', ['email' => $this->applicant->email, 'password' => 'secret123'])
            ->assertRedirect('/reapply');
        $this->assertGuest();

        $this->get('/reapply')->assertOk()->assertSee('退回原因：非本院師生');
    }
}
