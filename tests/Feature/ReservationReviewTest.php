<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 模組二：管理員審核、註記借出、確認歸還 */
class ReservationReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private Room $room;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create(['name' => '管理員', 'email' => 'a@example.com', 'password' => 'password', 'role' => 'admin', 'status' => 'approved']);
        $this->user = User::create(['name' => '陳同學', 'email' => 'u@example.com', 'password' => 'password', 'role' => 'user', 'status' => 'approved']);
        $this->room = Room::create(['code' => 'M101', 'name' => '一般教室 101']);
        $this->date = now()->addDays(3)->toDateString();
    }

    private function reservation(string $status = 'pending', string $start = '10:00', string $end = '12:00'): Reservation
    {
        return Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $this->room->id, 'date' => $this->date,
            'start_time' => $start, 'end_time' => $end, 'status' => $status,
        ]);
    }

    public function test_admin_can_approve_with_note(): void
    {
        $r = $this->reservation();

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'approved', 'review_note' => '請準時歸還鑰匙'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame('approved', $r->status);
        $this->assertSame('請準時歸還鑰匙', $r->review_note);
        $this->assertSame($this->admin->id, $r->reviewed_by);
        $this->assertNotNull($r->reviewed_at);
    }

    public function test_admin_can_reject_with_note(): void
    {
        $r = $this->reservation();

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'rejected', 'review_note' => '當天有活動'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $r->fresh()->status);
        $this->assertSame('當天有活動', $r->fresh()->review_note);
    }

    public function test_invalid_decision_is_rejected(): void
    {
        $r = $this->reservation();

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'returned'])
            ->assertSessionHasErrors('decision');

        $this->assertSame('pending', $r->fresh()->status);
    }

    public function test_only_pending_can_be_reviewed(): void
    {
        $r = $this->reservation('checked_out');

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'rejected'])
            ->assertSessionHasErrors();

        $this->assertSame('checked_out', $r->fresh()->status);
    }

    public function test_cannot_approve_when_conflicting_with_approved_reservation(): void
    {
        $this->reservation('approved', '11:00', '13:00');
        $r = $this->reservation('pending');

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');

        $this->assertSame('pending', $r->fresh()->status);
    }

    public function test_cannot_approve_when_conflicting_with_course(): void
    {
        Course::create(['name' => '軟體工程', 'room_id' => $this->room->id, 'date' => $this->date, 'start_time' => '11:30', 'end_time' => '12:30']);
        $r = $this->reservation('pending');

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');
    }

    public function test_cannot_approve_when_items_run_out(): void
    {
        $laptop = Item::create(['name' => '筆電', 'quantity' => 1]);
        $other = Room::create(['code' => 'M102', 'name' => '一般教室 102']);
        $taken = Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $other->id, 'date' => $this->date,
            'start_time' => '10:00', 'end_time' => '11:00', 'status' => 'approved',
        ]);
        $taken->items()->attach($laptop->id, ['quantity' => 1]);
        $r = $this->reservation('pending');
        $r->items()->attach($laptop->id, ['quantity' => 1]);

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');
    }

    public function test_rejecting_ignores_conflicts(): void
    {
        $this->reservation('approved');
        $r = $this->reservation('pending');

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'rejected'])
            ->assertSessionHasNoErrors();
    }

    public function test_checkout_and_return_flow(): void
    {
        $r = $this->reservation('approved');

        $this->actingAs($this->admin)->patch("/admin/reservations/{$r->id}/checkout")->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('checked_out', $r->status);
        $this->assertNotNull($r->checked_out_at);

        $this->actingAs($this->admin)->patch("/admin/reservations/{$r->id}/return")->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('returned', $r->status);
        $this->assertNotNull($r->returned_at);
    }

    public function test_cannot_checkout_unapproved_or_return_unchecked(): void
    {
        $pending = $this->reservation('pending');
        $approved = $this->reservation('approved', '14:00', '15:00');

        $this->actingAs($this->admin)->patch("/admin/reservations/{$pending->id}/checkout")->assertSessionHasErrors();
        $this->actingAs($this->admin)->patch("/admin/reservations/{$approved->id}/return")->assertSessionHasErrors();

        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertSame('approved', $approved->fresh()->status);
    }

    public function test_regular_user_cannot_review(): void
    {
        $r = $this->reservation();

        $this->actingAs($this->user)
            ->patch("/admin/reservations/{$r->id}/review", ['decision' => 'approved'])
            ->assertForbidden();
        $this->actingAs($this->user)->patch("/admin/reservations/{$r->id}/checkout")->assertForbidden();

        $this->assertSame('pending', $r->fresh()->status);
    }

    public function test_admin_list_shows_actions(): void
    {
        $this->reservation('pending');
        $this->reservation('approved', '14:00', '15:00');

        $this->actingAs($this->admin)->get('/admin/reservations')
            ->assertOk()
            ->assertDontSee('TODO(模組二)')
            ->assertSee('通過')
            ->assertSee('退件')
            ->assertSee('註記借出');
    }
}
