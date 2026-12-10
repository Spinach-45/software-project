<?php

namespace App\Http\Controllers\Reservations;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * 【模組二：空間/物品預約借用】負責人：Ryan Chung
 *
 * 登入才能使用。需求：
 * - 選擇教室，以週為單位列出當週借用狀況
 * - 預約登記（空間、日期、時間區間、借用物品可多項）
 * - 可瀏覽自己的借用紀錄
 * 空間資料用 seeder 建好的測試資料，不須實作教室增刪修改。
 */
class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $reservations = $request->user()->reservations()
            ->with(['room', 'items'])
            ->orderByDesc('date')
            ->get();

        return view('reservations.index', compact('reservations'));
    }

    public function week(Request $request)
    {
        // TODO(模組二)：選擇教室與週次，畫出週借用表（可同時顯示排課模組的課程，見完整款整合）
        return view('todo', ['title' => '教室週借用狀況', 'module' => '模組二']);
    }

    public function create(Request $request)
    {
        $rooms = Room::where('is_reservable', true)->orderBy('code')->get();
        $items = Item::orderBy('name')->get();
        $selectedRoom = $request->integer('room_id') ?: null;
        $selectedDate = $request->query('date');

        return view('reservations.create', compact('rooms', 'items', 'selectedRoom', 'selectedDate'));
    }

    public function store(Request $request)
    {
        // 08:00–22:00，以 30 分鐘為單位
        $start = 'regex:/^(0[89]|1\d|2[01]):(00|30)$/';
        $end = 'regex:/^((0[89]|1\d|2[01]):(00|30)|22:00)$/';

        $validator = Validator::make($request->all(), [
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('is_reservable', true)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', $start],
            'end_time' => ['required', $end, 'after:start_time'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', 'min:0'],
        ], [
            'room_id.required' => '請選擇教室。',
            'room_id.exists' => '這間教室不開放預約。',
            'date.required' => '請選擇日期。',
            'date.after_or_equal' => '不能預約今天以前的日期。',
            'start_time.required' => '請填開始時間。',
            'end_time.required' => '請填結束時間。',
            'start_time.regex' => '開始時間要在 08:00–21:30 之間，以 30 分鐘為單位。',
            'end_time.regex' => '結束時間要在 08:30–22:00 之間，以 30 分鐘為單位。',
            'end_time.after' => '結束時間要晚於開始時間。',
            'items.*.integer' => '物品數量要是整數。',
            'items.*.min' => '物品數量不能是負數。',
        ]);

        // 只留下數量大於 0 的物品：物品 id => 數量
        $items = collect($request->input('items', []))
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn ($qty) => $qty > 0)
            ->all();

        $validator->after(function ($v) use ($request, $items) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            if (Item::whereIn('id', array_keys($items))->count() !== count($items)) {
                $v->errors()->add('items', '選到不存在的物品。');

                return;
            }

            $args = [$request->date, $request->start_time, $request->end_time];

            foreach (Reservation::roomConflicts((int) $request->room_id, ...$args) as $conflict) {
                $v->errors()->add('start_time', "這個時段已被佔用：{$conflict}");
            }
            foreach (Reservation::itemShortages($items, ...$args) as $shortage) {
                $v->errors()->add('items', $shortage);
            }
        });

        $data = $validator->validate();

        DB::transaction(function () use ($request, $data, $items) {
            $reservation = $request->user()->reservations()->create([
                'room_id' => $data['room_id'],
                'date' => $data['date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'purpose' => $data['purpose'] ?? null,
                'status' => 'pending',
            ]);
            $reservation->items()->attach(
                collect($items)->map(fn ($qty) => ['quantity' => $qty])->all()
            );
        });

        return redirect()->route('reservations.index')->with('status', '已送出預約，請等候管理員審核。');
    }
}
