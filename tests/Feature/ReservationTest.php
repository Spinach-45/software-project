<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 模組二：使用者預約借用 */
class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Room $room;

    private Item $laptop;

    private Item $key;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create(['name' => '陳同學', 'email' => 'u@example.com', 'password' => 'password', 'role' => 'user', 'status' => 'approved']);
        $this->room = Room::create(['code' => 'M101', 'name' => '一般教室 101']);
        $this->laptop = Item::create(['name' => '筆電', 'quantity' => 3]);
        $this->key = Item::create(['name' => '教室鑰匙', 'quantity' => 10]);
        $this->date = now()->addDays(3)->toDateString();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'room_id' => $this->room->id,
            'date' => $this->date,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'purpose' => '專題討論',
            'items' => [],
        ], $overrides);
    }

    private function existing(string $status, string $start = '10:00', string $end = '12:00', array $items = []): Reservation
    {
        $r = Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $this->room->id, 'date' => $this->date,
            'start_time' => $start, 'end_time' => $end, 'status' => $status,
        ]);
        $r->items()->attach($items);

        return $r;
    }

    public function test_form_lists_rooms_and_items(): void
    {
        $this->actingAs($this->user)->get('/reservations/create')
            ->assertOk()
            ->assertSee('M101')
            ->assertSee('筆電')
            ->assertDontSee('這個頁面還沒做');
    }

    public function test_form_preselects_room_from_query(): void
    {
        $this->actingAs($this->user)->get('/reservations/create?room_id='.$this->room->id)
            ->assertOk()
            ->assertSee('value="'.$this->room->id.'" selected', false);
    }

    public function test_user_can_reserve_room_with_multiple_items(): void
    {
        $this->actingAs($this->user)
            ->post('/reservations', $this->payload([
                'items' => [$this->laptop->id => 2, $this->key->id => 1],
            ]))
            ->assertRedirect('/reservations')
            ->assertSessionHasNoErrors();

        $r = Reservation::sole();
        $this->assertSame('pending', $r->status);
        $this->assertSame($this->user->id, $r->user_id);
        $this->assertSame('專題討論', $r->purpose);
        $this->assertEquals(2, $r->items->firstWhere('id', $this->laptop->id)->pivot->quantity);
        $this->assertEquals(1, $r->items->firstWhere('id', $this->key->id)->pivot->quantity);
    }

    public function test_items_with_zero_quantity_are_ignored(): void
    {
        $this->actingAs($this->user)
            ->post('/reservations', $this->payload(['items' => [$this->laptop->id => 0, $this->key->id => 1]]))
            ->assertSessionHasNoErrors();

        $this->assertSame([$this->key->id], Reservation::sole()->items->pluck('id')->all());
    }

    public function test_overlapping_approved_reservation_is_rejected(): void
    {
        $this->existing('approved', '11:00', '13:00');

        $this->actingAs($this->user)->post('/reservations', $this->payload())
            ->assertSessionHasErrors('start_time');

        $this->assertSame(1, Reservation::count());
    }

    public function test_overlapping_pending_reservation_is_allowed(): void
    {
        $this->existing('pending');

        $this->actingAs($this->user)->post('/reservations', $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Reservation::count());
    }

    public function test_rejected_or_cancelled_reservations_do_not_block(): void
    {
        $this->existing('rejected');
        $this->existing('cancelled');

        $this->actingAs($this->user)->post('/reservations', $this->payload())
            ->assertSessionHasNoErrors();
    }

    public function test_back_to_back_slots_do_not_conflict(): void
    {
        $this->existing('approved', '08:00', '10:00');
        $this->existing('approved', '12:00', '14:00');

        $this->actingAs($this->user)->post('/reservations', $this->payload())
            ->assertSessionHasNoErrors();
    }

    public function test_overlapping_course_is_rejected(): void
    {
        Course::create(['name' => '軟體工程', 'room_id' => $this->room->id, 'date' => $this->date, 'start_time' => '09:00', 'end_time' => '10:30']);

        $this->actingAs($this->user)->post('/reservations', $this->payload())
            ->assertSessionHasErrors('start_time');
    }

    public function test_item_quantity_cannot_exceed_remaining_stock(): void
    {
        $other = Room::create(['code' => 'M102', 'name' => '一般教室 102']);
        $r = Reservation::create([
            'user_id' => $this->user->id, 'room_id' => $other->id, 'date' => $this->date,
            'start_time' => '11:00', 'end_time' => '12:00', 'status' => 'checked_out',
        ]);
        $r->items()->attach($this->laptop->id, ['quantity' => 2]);

        $this->actingAs($this->user)
            ->post('/reservations', $this->payload(['items' => [$this->laptop->id => 2]]))
            ->assertSessionHasErrors('items');

        $this->actingAs($this->user)
            ->post('/reservations', $this->payload(['items' => [$this->laptop->id => 1]]))
            ->assertSessionHasNoErrors();
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->user);

        $this->post('/reservations', $this->payload(['end_time' => '09:00']))->assertSessionHasErrors('end_time');
        $this->post('/reservations', $this->payload(['date' => now()->subDay()->toDateString()]))->assertSessionHasErrors('date');
        $this->post('/reservations', $this->payload(['start_time' => '07:00']))->assertSessionHasErrors('start_time');
        $this->post('/reservations', $this->payload(['end_time' => '22:30']))->assertSessionHasErrors('end_time');
        $this->post('/reservations', $this->payload(['start_time' => '10:15']))->assertSessionHasErrors('start_time');
        $this->post('/reservations', $this->payload(['items' => [$this->laptop->id => 4]]))->assertSessionHasErrors('items');
        $this->post('/reservations', $this->payload(['items' => [999 => 1]]))->assertSessionHasErrors('items');

        $this->assertSame(0, Reservation::count());
    }

    public function test_non_reservable_room_is_rejected(): void
    {
        $this->room->update(['is_reservable' => false]);

        $this->actingAs($this->user)->post('/reservations', $this->payload())
            ->assertSessionHasErrors('room_id');
    }

    public function test_index_shows_only_own_reservations(): void
    {
        $other = User::create(['name' => '別人', 'email' => 'o@example.com', 'password' => 'password', 'role' => 'user', 'status' => 'approved']);
        Reservation::create(['user_id' => $other->id, 'room_id' => $this->room->id, 'date' => $this->date, 'start_time' => '10:00', 'end_time' => '11:00', 'purpose' => '別人的用途']);
        Reservation::create(['user_id' => $this->user->id, 'room_id' => $this->room->id, 'date' => $this->date, 'start_time' => '10:00', 'end_time' => '11:00', 'purpose' => '我的用途']);

        $this->actingAs($this->user)->get('/reservations')
            ->assertOk()
            ->assertSee('我的用途')
            ->assertDontSee('別人的用途');
    }
}
