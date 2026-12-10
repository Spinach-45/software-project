<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
    }

    private function fakeGoogle(array $profile = []): void
    {
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'token']),
            'openidconnect.googleapis.com/*' => Http::response($profile + [
                'sub' => 'g-123', 'email' => 'g@gmail.com', 'email_verified' => true, 'name' => 'Google 同學',
            ]),
        ]);
    }

    private function callback()
    {
        return $this->withSession(['google_state' => 'abc'])
            ->get('/auth/google/callback?state=abc&code=xyz');
    }

    public function test_disabled_without_keys(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/login')->assertDontSee('使用 Google 登入');
    }

    public function test_redirects_to_google(): void
    {
        $this->get('/login')->assertSee('使用 Google 登入');

        $response = $this->get('/auth/google/redirect');

        $this->assertStringStartsWith('https://accounts.google.com/', $response->headers->get('Location'));
        $response->assertSessionHas('google_state');
    }

    public function test_wrong_state_is_rejected(): void
    {
        Http::fake();

        $this->withSession(['google_state' => 'abc'])
            ->get('/auth/google/callback?state=wrong&code=xyz')
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        Http::assertNothingSent();
    }

    public function test_new_user_chooses_role_and_waits_for_approval(): void
    {
        $this->fakeGoogle();

        $this->callback()->assertRedirect('/auth/google/register');
        $this->get('/auth/google/register')->assertOk()->assertSee('g@gmail.com');
        $this->post('/auth/google/register', ['name' => 'Google 同學', 'role' => 'teacher'])
            ->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'g@gmail.com', 'google_id' => 'g-123', 'role' => 'teacher',
            'status' => 'pending', 'password' => null,
        ]);
        $this->assertGuest();
    }

    public function test_cannot_register_as_admin_with_google(): void
    {
        $this->withSession(['google_profile' => ['google_id' => 'g-123', 'email' => 'g@gmail.com', 'name' => 'x']])
            ->post('/auth/google/register', ['name' => 'x', 'role' => 'admin'])
            ->assertSessionHasErrors('role');
    }

    public function test_approved_google_user_can_login(): void
    {
        $user = User::factory()->create(['email' => 'g@gmail.com', 'google_id' => 'g-123']);
        $this->fakeGoogle();

        $this->callback()->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_pending_google_user_cannot_login(): void
    {
        User::factory()->create(['google_id' => 'g-123', 'status' => 'pending']);
        $this->fakeGoogle();

        $this->callback()->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_linking_unverified_account_disables_old_password(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'g@gmail.com']);
        $this->fakeGoogle();

        $this->callback()->assertRedirect('/');

        $this->assertSame('g-123', $user->fresh()->google_id);
        $this->assertNull($user->fresh()->password);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->fakeGoogle(['email_verified' => false]);

        $this->callback()->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_account_without_password_cannot_use_password_login(): void
    {
        User::factory()->create(['email' => 'g@gmail.com', 'password' => null]);

        $this->post('/login', ['email' => 'g@gmail.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
