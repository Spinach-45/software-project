<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 設備總數上限：同時段所有教室借走的數量加起來不能超過總數；管理員可設定總數 */
class ItemLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private Item $remote;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $this->user = User::factory()->create(['role' => 'user', 'status' => 'approved']);
        $this->remote = Item::create(['name' => '遙控器', 'quantity' => 10]);
        $this->date = now()->addDays(3)->toDateString();
    }

    private function borrow(string $code, int $qty, string $status = 'pending', string $start = '10:00', string $end = '12:00'): Reservation
    {
        $room = Room::firstOrCreate(['code' => $code], ['name' => "教室 {$code}"]);
        $r = Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $room->id, 'date' => $this->date,
            'start_time' => $start, 'end_time' => $end, 'status' => $status,
        ]);
        $r->items()->attach($this->remote->id, ['quantity' => $qty]);

        return $r;
    }

    private function request(int $qty, string $start = '10:00', string $end = '12:00')
    {
        $room = Room::firstOrCreate(['code' => 'M999'], ['name' => '申請的教室', 'is_reservable' => true]);

        return $this->actingAs($this->user)->post('/reservations', [
            'room_id' => $room->id, 'date' => $this->date, 'start_time' => $start, 'end_time' => $end,
            'items' => [$this->remote->id => $qty],
        ]);
    }

    public function test_other_rooms_borrowing_all_blocks_new_request(): void
    {
        $this->borrow('M101', 6, 'approved');
        $this->borrow('M102', 4, 'pending');

        $this->request(1)->assertSessionHasErrors(['items' => '「遙控器」這個時段已經全部借出（共 10 個），不能再借。']);
        $this->assertSame(2, Reservation::count());
    }

    public function test_request_within_remaining_is_accepted(): void
    {
        $this->borrow('M101', 7, 'checked_out');

        $this->request(4)->assertSessionHasErrors(['items' => '「遙控器」這個時段只剩 3 個（共 10 個）。']);
        $this->request(3)->assertSessionHasNoErrors();
    }

    public function test_returned_cancelled_and_other_times_do_not_count(): void
    {
        $this->borrow('M101', 10, 'returned');
        $this->borrow('M102', 10, 'cancelled');
        $this->borrow('M103', 10, 'rejected');
        $this->borrow('M104', 10, 'approved', '13:00', '15:00');

        $this->request(10)->assertSessionHasNoErrors();
    }

    public function test_items_left_endpoint(): void
    {
        $this->borrow('M101', 6, 'approved', '09:00', '11:00');

        $this->actingAs($this->user)
            ->getJson("/reservations/items-left?date={$this->date}&start_time=10:00&end_time=12:00")
            ->assertOk()->assertExactJson([(string) $this->remote->id => 4]);

        $this->getJson("/reservations/items-left?date={$this->date}&start_time=11:00&end_time=12:00")
            ->assertExactJson([(string) $this->remote->id => 10]);

        $this->getJson('/reservations/items-left?date=abc')->assertStatus(422);
    }

    public function test_approval_ignores_other_pending_requests(): void
    {
        $this->borrow('M101', 8, 'pending');
        $mine = $this->borrow('M102', 2, 'pending');

        $this->actingAs($this->admin)
            ->patch("/admin/reservations/{$mine->id}/review", ['decision' => 'approved'])
            ->assertSessionHasNoErrors();

        $this->assertSame('approved', $mine->fresh()->status);
    }

    public function test_admin_manages_item_totals(): void
    {
        $this->actingAs($this->admin)->get('/admin/items')->assertOk()->assertSee('遙控器');

        $this->post('/admin/items', ['name' => '投影筆', 'quantity' => 5])->assertSessionHasNoErrors();
        $this->assertSame(5, Item::where('name', '投影筆')->value('quantity'));

        $this->post('/admin/items', ['name' => '遙控器', 'quantity' => 1])->assertSessionHasErrors('name');
        $this->post('/admin/items', ['name' => '延長線', 'quantity' => -1])->assertSessionHasErrors('quantity');

        $this->put("/admin/items/{$this->remote->id}", ['name' => '遙控器', 'quantity' => 12])->assertSessionHasNoErrors();
        $this->assertSame(12, $this->remote->fresh()->quantity);
    }

    public function test_item_in_use_cannot_be_deleted(): void
    {
        $r = $this->borrow('M101', 1, 'approved');

        $this->actingAs($this->admin)->delete("/admin/items/{$this->remote->id}")->assertSessionHasErrors('item');
        $this->assertModelExists($this->remote);

        $r->update(['status' => 'returned']);
        $this->delete("/admin/items/{$this->remote->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($this->remote);
    }

    public function test_only_admin_can_manage_items(): void
    {
        $this->actingAs($this->user)->get('/admin/items')->assertForbidden();
        $this->post('/admin/items', ['name' => 'x', 'quantity' => 1])->assertForbidden();
    }
}
