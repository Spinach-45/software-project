<?php

namespace App\Http\Controllers\Spaces;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\CollegeSchedule;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SpaceController extends Controller
{
    // 空間查詢：預設顯示樓層平面圖；有搜尋條件或 view=list 時顯示教室列表
    public function index(Request $request)
    {
        $tab = $request->query('view') === 'list'
            || $request->filled('keyword')
            || $request->filled('type')
            || $request->filled('capacity')
            ? 'list' : 'map';

        $query = Room::query();

        // 關鍵字搜尋
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            // 代碼、名稱、設備任一個符合；不分大小寫
            $like = '%' . mb_strtolower($keyword) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('lower(code) like ?', [$like])
                  ->orWhereRaw('lower(name) like ?', [$like])
                  ->orWhereRaw('lower(equipment) like ?', [$like]);
            });
        }

        // 樓層篩選
        if ($request->filled('floor')) {
            $query->where('floor', $request->floor);
        }

        // 類型篩選
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // 最低容納人數
        $capacity = filter_var($request->query('capacity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        if ($capacity !== false) {
            $query->where('capacity', '>=', $capacity);
        }

        $rooms = $query->orderBy('code')->get();

        $floors = Room::whereNotNull('floor')
            ->distinct()
            ->orderBy('floor')
            ->pluck('floor');

        // 側欄各樓層的教室數
        $floorCounts = Room::whereNotNull('floor')
            ->selectRaw('floor, count(*) as total')
            ->groupBy('floor')
            ->pluck('total', 'floor');

        $types = Room::whereNotNull('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        return view('spaces.index', array_merge(
            compact('tab', 'rooms', 'floors', 'floorCounts', 'types'),
            $this->floorPlan($request)
        ));
    }

    // 教室詳細資訊
    public function show(Room $room)
    {
        return view('spaces.show', compact('room'));
    }

    // 各教室使用情況：某一天、每間教室、每個時段（本網站預約＋排課＋管院課表）
    // 不須登入，所以借用紀錄只顯示「已借用」，不顯示借用人與事由
    public function usage(Request $request, CollegeSchedule $college)
    {
        try {
            $date = Carbon::parse($request->query('date') ?: 'today')->startOfDay();
        } catch (InvalidFormatException) {
            $date = Carbon::today();
        }

        $rooms = Room::orderBy('code')->get();
        $events = [];

        $reservations = Reservation::whereDate('date', $date)
            ->whereIn('status', [...Reservation::OCCUPYING, 'pending'])
            ->get();
        foreach ($reservations as $r) {
            $pending = $r->status === 'pending';
            $events[$r->room_id][] = $this->usageBlock(
                $r->start_time, $r->end_time,
                $pending ? '借用待審核' : '已借用',
                $pending ? 'pending' : 'booking'
            );
        }

        foreach (Course::whereDate('date', $date)->get() as $c) {
            $events[$c->room_id][] = $this->usageBlock($c->start_time, $c->end_time, $c->name, 'course');
        }

        $collegeEvents = $college->forDate($date);
        $roomsByCode = $rooms->keyBy(fn ($room) => self::planCode($room->code));
        foreach ($collegeEvents ?? [] as $e) {
            if ($room = $roomsByCode->get($e['code'])) {
                $events[$room->id][] = $this->usageBlock($e['start'], $e['end'], $e['title'], 'college', $e['type']);
            }
        }

        // 不開放借用、當天也沒人用的教室（例如實驗室）不列出
        $rooms = $rooms->filter(fn ($room) => $room->is_reservable || isset($events[$room->id]));
        $floors = $rooms->pluck('floor')->filter()->unique()
            ->sortBy(fn ($f) => str_starts_with($f, 'B') ? '0' . $f : '1' . $f)->values();
        $floor = $floors->contains($request->query('floor')) ? $request->query('floor') : null;
        if ($floor) {
            $rooms = $rooms->where('floor', $floor);
        }

        return view('spaces.usage', [
            'date' => $date,
            'rooms' => $rooms->values(),
            'events' => $events,
            'floors' => $floors,
            'floor' => $floor,
            'collegeFailed' => $collegeEvents === null,
        ]);
    }

    /** 一筆使用紀錄在時間軸上的位置（百分比，08:00～22:00） */
    private function usageBlock(string $start, string $end, string $title, string $source, string $type = ''): array
    {
        $total = (Reservation::CLOSE_HOUR - Reservation::OPEN_HOUR) * 60;
        $minute = function (string $time) use ($total) {
            [$h, $m] = array_map('intval', explode(':', $time));

            return max(0, min($total, ($h - Reservation::OPEN_HOUR) * 60 + $m));
        };
        $from = $minute($start);
        $to = max($minute($end), $from);
        $time = Reservation::hhmm($start) . '–' . Reservation::hhmm($end);

        return [
            'left' => round($from / $total * 100, 3),
            'width' => round(($to - $from) / $total * 100, 3),
            'time' => $time,
            'title' => $title,
            'source' => $source,
            'label' => trim("{$time} {$title}" . ($type ? "（{$type}）" : '')),
        ];
    }

    // 舊網址：樓層平面圖已併入空間查詢頁
    public function map(Request $request)
    {
        return redirect()->route('spaces.index', $request->only('floor'));
    }

    /**
     * 平面圖資料：目前樓層、圖上的房間方塊（對得到教室資料的才可點），
     * 以及這一層裡平面圖上找不到對應方塊的教室（列在圖下方）。
     */
    private function floorPlan(Request $request): array
    {
        $plans = config('floorplans.floors', []);

        $planFloor = strtoupper(str_replace(' ', '', (string) $request->query('floor')));
        if (!array_key_exists($planFloor, $plans)) {
            $planFloor = array_key_exists('1F', $plans) ? '1F' : array_key_first($plans);
        }

        $allRooms = Room::orderBy('code')->get();
        $roomsByCode = $allRooms->keyBy(fn ($room) => self::planCode($room->code));

        $planRooms = [];
        $linked = [];
        foreach ($plans[$planFloor]['rooms'] ?? [] as $spot) {
            $spot['room'] = null;
            foreach ($spot['codes'] as $code) {
                if ($room = $roomsByCode->get(self::planCode($code))) {
                    $spot['room'] = $room;
                    $linked[$room->id] = true;
                    break;
                }
            }
            $planRooms[] = $spot;
        }

        $otherRooms = $allRooms->filter(fn ($room) =>
            !isset($linked[$room->id])
            && strtoupper(str_replace(' ', '', (string) $room->floor)) === $planFloor
        );

        return [
            'plans' => $plans,
            'planFloor' => $planFloor,
            'plan' => $plans[$planFloor] ?? null,
            'planRooms' => $planRooms,
            'otherRooms' => $otherRooms->values(),
        ];
    }

    /**
     * 把房號統一成平面圖上的寫法，例如 M115 → 115、m b11 → B11，
     * 讓圖上的 115 可以對到資料庫裡的 115 或 M115。
     */
    public static function planCode(?string $code): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', (string) $code));

        return preg_replace('/^M(?=B?\d)/', '', $code);
    }
}
