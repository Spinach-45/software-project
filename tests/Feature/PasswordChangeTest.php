<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** 修改密碼 */
class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'approved', 'password' => 'password']);
    }

    public function test_password_account_can_change_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/')->assertSee('修改密碼');
        $this->actingAs($admin)->get('/password')->assertOk();

        $this->actingAs($admin)->put('/password', [
            'current_password' => 'password',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect('/')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-123', $admin->fresh()->password));
    }

    public function test_wrong_current_password_or_short_password_is_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->from('/password')->put('/password', [
            'current_password' => 'wrong',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($admin)->from('/password')->put('/password', [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_google_account_and_guest_cannot_use_it(): void
    {
        $google = User::factory()->create(['status' => 'approved', 'google_id' => 'g-1']);

        $this->actingAs($google)->get('/')->assertDontSee('修改密碼');
        $this->actingAs($google)->get('/password')->assertForbidden();

        auth()->logout();
        $this->get('/password')->assertRedirect('/login');
    }
}
