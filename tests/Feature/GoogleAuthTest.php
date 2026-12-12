<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google' => [
            'client_id' => 'test-id',
            'client_secret' => 'test-secret',
            'redirect' => 'http://localhost/auth/google/callback',
        ]]);
    }

    /** 假裝 Google 回傳了這個使用者 */
    private function fakeGoogle(bool $verified = true, string $email = 'g@gmail.com'): void
    {
        $user = (new GoogleUser)
            ->setRaw(['email_verified' => $verified])
            ->map(['id' => 'g-123', 'email' => $email, 'name' => 'Google 同學']);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    private function googleCallback()
    {
        return $this->get('/auth/google/callback?code=xyz&state=abc');
    }

    public function test_redirects_to_google_with_callback_url(): void
    {
        $this->get('/login')->assertSee('使用 Google 登入');

        $location = $this->get('/auth/google')->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString(urlencode('http://localhost/auth/google/callback'), $location);
    }

    public function test_disabled_without_keys(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google')->assertNotFound();
        $this->get('/login')->assertDontSee('使用 Google 登入');
    }

    public function test_password_registration_is_closed(): void
    {
        $this->get('/register')->assertOk()->assertSee('使用 Google 註冊')->assertDontSee('name="password"', false);

        $this->post('/register', [
            'name' => 'x', 'email' => 'x@example.com', 'role' => 'user',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertMethodNotAllowed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_new_user_chooses_role_and_waits_for_approval(): void
    {
        $this->fakeGoogle();

        $this->googleCallback()->assertRedirect('/auth/google/register');
        $this->get('/auth/google/register')->assertOk()->assertSee('g@gmail.com');
        $this->post('/auth/google/register', ['name' => 'Google 同學', 'phone' => '0912-345-678', 'role' => 'teacher'])
            ->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'g@gmail.com', 'google_id' => 'g-123', 'role' => 'teacher', 'phone' => '0912-345-678',
            'status' => 'pending', 'password' => null,
        ]);
        $this->assertGuest();
    }

    public function test_cannot_register_without_google_verification(): void
    {
        $this->post('/auth/google/register', ['name' => 'x', 'role' => 'user'])->assertRedirect('/register');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_phone_is_required_and_must_look_like_a_number(): void
    {
        $session = ['google_profile' => ['google_id' => 'g-123', 'email' => 'g@gmail.com', 'name' => 'x']];

        foreach (['', 'abc', '123', '09-1234-abcd'] as $phone) {
            $this->withSession($session)
                ->post('/auth/google/register', ['name' => 'x', 'role' => 'user', 'phone' => $phone])
                ->assertSessionHasErrors('phone');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_cannot_register_as_admin(): void
    {
        $this->withSession(['google_profile' => ['google_id' => 'g-123', 'email' => 'g@gmail.com', 'name' => 'x']])
            ->post('/auth/google/register', ['name' => 'x', 'phone' => '0912345678', 'role' => 'admin'])
            ->assertSessionHasErrors('role');
    }

    public function test_approved_google_user_can_login(): void
    {
        $user = User::factory()->create(['email' => 'g@gmail.com', 'google_id' => 'g-123']);
        $this->fakeGoogle();

        $this->googleCallback()->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_pending_google_user_cannot_login(): void
    {
        User::factory()->create(['google_id' => 'g-123', 'status' => 'pending']);
        $this->fakeGoogle();

        $this->googleCallback()->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_existing_account_is_linked_by_email_and_old_password_disabled(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'G@gmail.com']);
        $this->fakeGoogle();

        $this->googleCallback()->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-123', $user->fresh()->google_id);
        $this->assertNull($user->fresh()->password);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_email_linked_to_another_google_account_is_rejected(): void
    {
        User::factory()->create(['email' => 'g@gmail.com', 'google_id' => 'someone-else']);
        $this->fakeGoogle();

        $this->googleCallback()->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->fakeGoogle(verified: false);

        $this->googleCallback()->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_google_error_returns_to_login(): void
    {
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->andReturn($driver);

        $this->googleCallback()->assertRedirect('/login')->assertSessionHasErrors('email');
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
