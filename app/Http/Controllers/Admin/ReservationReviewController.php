<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\CollegeSchedule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * 【模組二：空間/物品預約借用】管理員審核、借出、歸還
 * 狀態流程：待審核 → 通過／退件；通過 → 已領用 → 已歸還
 */
class ReservationReviewController extends Controller
{
    public function index()
    {
        $reservations = Reservation::with(['user', 'room', 'items'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('date')
            ->get();

        return view('admin.reservations.index', compact('reservations'));
    }

    public function review(Request $request, Reservation $reservation, CollegeSchedule $college)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'decision.required' => '請選擇通過或退件。',
            'decision.in' => '審核結果只能是通過或退件。',
        ]);

        $this->ensureStatus($reservation, 'pending', '只有待審核的預約可以審核。');

        $collegeUnknown = false;

        // 核准前再檢查一次：可能已經核准了別人重疊的預約，或排課模組新增了課程
        if ($data['decision'] === 'approved') {
            $args = [$reservation->date->toDateString(), $reservation->start_time, $reservation->end_time, $reservation->id];
            $items = $reservation->items->mapWithKeys(fn ($i) => [$i->id => $i->pivot->quantity])->all();
            $collegeConflicts = $college->conflicts($reservation->room, ...array_slice($args, 0, 3));
            $collegeUnknown = $collegeConflicts === null;
            $problems = Reservation::roomConflicts($reservation->room_id, ...$args)
                ->concat($collegeConflicts ?? [])
                ->concat(Reservation::itemShortages($items, ...$args, statuses: ['approved', 'checked_out']));

            if ($problems->isNotEmpty()) {
                throw ValidationException::withMessages(['decision' => $problems->prepend('無法核准：')->join(' ')]);
            }
        }

        $reservation->update([
            'status' => $data['decision'],
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        // STATUSES 的文字本身就是「已通過」「已退件」，前面不用再加「已」
        $message = Reservation::STATUSES[$data['decision']].'：'.$this->label($reservation);
        if ($collegeUnknown) {
            $message .= '（管院課表暫時讀不到，請自行確認沒有衝堂。）';
        }

        return back()->with('status', $message);
    }

    public function checkout(Reservation $reservation)
    {
        $this->ensureStatus($reservation, 'approved', '只有已通過的預約可以註記借出。');

        $reservation->update(['status' => 'checked_out', 'checked_out_at' => now()]);

        return back()->with('status', '已註記借出：'.$this->label($reservation));
    }

    public function return(Reservation $reservation)
    {
        $this->ensureStatus($reservation, 'checked_out', '只有已領用的預約可以確認歸還。');

        $reservation->update(['status' => 'returned', 'returned_at' => now()]);

        return back()->with('status', '已確認歸還：'.$this->label($reservation));
    }

    private function ensureStatus(Reservation $reservation, string $expected, string $message): void
    {
        if ($reservation->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    private function label(Reservation $reservation): string
    {
        return $reservation->room->code.' '.$reservation->date->format('m/d').' '
            .Reservation::hhmm($reservation->start_time).'–'.Reservation::hhmm($reservation->end_time)
            .'（'.$reservation->user->name.'）';
    }
}
