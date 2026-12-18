<?php

namespace App\Http\Controllers\Reservations;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Spaces\SpaceController;
use App\Models\Course;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\CollegeSchedule;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

    public function week(Request $request, CollegeSchedule $college)
    {
        $rooms = Room::where('is_reservable', true)->orderBy('code')->get();
        $room = $rooms->firstWhere('id', $request->integer('room_id')) ?? $rooms->first();

        try {
            $monday = Carbon::parse($request->query('week', 'today'))->startOfWeek();
        } catch (InvalidFormatException) {
            $monday = Carbon::today()->startOfWeek();
        }
        $sunday = $monday->copy()->endOfWeek();
        $days = collect(range(0, 6))->map(fn ($i) => $monday->copy()->addDays($i));

        $events = collect();
        $collegeFailed = false;
        if ($room) {
            $reservations = $room->reservations()
                ->whereDate('date', '>=', $monday)->whereDate('date', '<=', $sunday)
                ->whereNotIn('status', ['rejected', 'cancelled'])
                ->with('user')
                ->get()
                ->map(fn (Reservation $r) => $this->event($monday, $r->date, $r->start_time, $r->end_time,
                    Reservation::STATUSES[$r->status].'・'.$r->user->name, 'status-'.$r->status));

            // 完整款整合：同時顯示排課模組的課程
            $courses = $room->courses()
                ->whereDate('date', '>=', $monday)->whereDate('date', '<=', $sunday)
                ->get()
                ->map(fn (Course $c) => $this->event($monday, $c->date, $c->start_time, $c->end_time,
                    '課程・'.$c->name, 'course'));

            $events = $reservations->concat($courses);

            // 管院課表：這些時段不能借用
            $code = SpaceController::planCode($room->code);
            foreach ($days as $day) {
                $collegeEvents = $college->forDate($day);
                if ($collegeEvents === null) {
                    $collegeFailed = true;
                    break;
                }
                foreach ($collegeEvents as $e) {
                    if ($e['code'] === $code) {
                        $events->push($this->event($monday, $day, $e['start'], $e['end'], '管院課表・'.$e['title'], 'college'));
                    }
                }
            }
        }

        $events = $this->sideBySide($events);

        return view('reservations.week', compact('rooms', 'room', 'monday', 'days', 'events', 'collegeFailed'));
    }

    /**
     * 同一天時間重疊的格子改成左右並排，才不會互相蓋住。
     * 每個格子加上 lane（第幾欄，從 0 開始）和 lanes（這一群重疊的格子共分幾欄）。
     */
    private function sideBySide(Collection $events): Collection
    {
        $result = collect();

        foreach ($events->groupBy('day') as $dayEvents) {
            $group = [];
            $laneEnds = [];
            $flush = function () use (&$group, &$laneEnds, $result) {
                foreach ($group as $event) {
                    $result->push($event + ['lanes' => count($laneEnds)]);
                }
                $group = [];
                $laneEnds = [];
            };

            foreach ($dayEvents->sortBy([['from', 'asc'], ['to', 'asc']]) as $event) {
                // 和前面這一群完全沒有重疊，就另起一群
                if ($group !== [] && $event['from'] >= max($laneEnds)) {
                    $flush();
                }
                $lane = 0;
                while (isset($laneEnds[$lane]) && $laneEnds[$lane] > $event['from']) {
                    $lane++;
                }
                $laneEnds[$lane] = $event['to'];
                $group[] = $event + ['lane' => $lane];
            }
            $flush();
        }

        return $result;
    }

    /** 把一筆預約或課程轉成週表上的一格（第幾天、從第幾列到第幾列，每列 30 分鐘） */
    private function event(Carbon $monday, Carbon $date, string $start, string $end, string $title, string $class): array
    {
        $row = function (string $time) {
            [$h, $m] = array_map('intval', explode(':', $time));
            $slot = intdiv(($h - Reservation::OPEN_HOUR) * 60 + $m, 30);

            return max(0, min($slot, (Reservation::CLOSE_HOUR - Reservation::OPEN_HOUR) * 2));
        };

        return [
            'day' => (int) $monday->diffInDays($date),
            'from' => $row($start),
            'to' => max($row($end), $row($start) + 1),
            'time' => Reservation::hhmm($start).'–'.Reservation::hhmm($end),
            'title' => $title,
            'class' => $class,
        ];
    }

    public function create(Request $request)
    {
        $rooms = Room::where('is_reservable', true)->orderBy('code')->get();
        $items = Item::orderBy('name')->get();
        $selectedRoom = $request->integer('room_id') ?: null;
        $selectedDate = $request->query('date');

        return view('reservations.create', compact('rooms', 'items', 'selectedRoom', 'selectedDate'));
    }

    /** 預約表單用：選好的日期、時段裡，各設備還剩幾個（JSON：物品 id => 剩餘數量） */
    public function itemsLeft(Request $request)
    {
        $data = Validator::make($request->query(), [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ])->validate();

        return response()->json(
            Reservation::itemsLeft($data['date'], $data['start_time'], $data['end_time'])
        );
    }

    public function store(Request $request, CollegeSchedule $college)
    {
        // 08:00–22:00，以 30 分鐘為單位
        $start = 'regex:/^(0[89]|1\d|2[01]):(00|30)$/';
        $end = 'regex:/^((0[89]|1\d|2[01]):(00|30)|22:00)$/';

        $validator = Validator::make($request->all(), [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('is_reservable', true)],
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

        $collegeUnknown = false;

        $validator->after(function ($v) use ($request, $items, $college, &$collegeUnknown) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            // 今天已經開始的時段不能再預約（日期格式是 Y-m-d，時間是 H:i，可以直接比字串）
            if ($request->date === now()->toDateString() && $request->start_time < now()->format('H:i')) {
                $v->errors()->add('start_time', '這個時段已經過了，請選晚一點的時間。');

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
            $collegeConflicts = $college->conflicts(Room::findOrFail($request->room_id), ...$args);
            $collegeUnknown = $collegeConflicts === null;
            foreach ($collegeConflicts ?? [] as $conflict) {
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

        $message = '已送出預約，請等候管理員審核。';
        if ($collegeUnknown) {
            $message .= '（管院課表暫時讀不到，尚未確認是否和課表衝突。）';
        }

        return redirect()->route('reservations.index')->with('status', $message);
    }

    /** 取消自己的預約 */
    public function cancel(Request $request, Reservation $reservation)
    {
        abort_unless($reservation->user_id === $request->user()->id, 403, '只能取消自己的預約');

        if (! $reservation->canCancel()) {
            return back()->withErrors(['reservation' => '這筆預約已經不能取消。']);
        }

        $reservation->update(['status' => 'cancelled']);

        return back()->with('status', '已取消預約。');
    }
}
