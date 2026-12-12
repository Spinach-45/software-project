<?php

namespace App\Http\Controllers\Spaces;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;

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

            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'ilike', "%{$keyword}%")
                  ->orWhere('name', 'ilike', "%{$keyword}%");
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
        if ($request->filled('capacity')) {
            $query->where('capacity', '>=', $request->capacity);
        }

        $rooms = $query->orderBy('code')->get();

        $floors = Room::whereNotNull('floor')
            ->distinct()
            ->orderBy('floor')
            ->pluck('floor');

        $types = Room::whereNotNull('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        return view('spaces.index', array_merge(
            compact('tab', 'rooms', 'floors', 'types'),
            $this->floorPlan($request)
        ));
    }

    // 教室詳細資訊
    public function show(Room $room)
    {
        return view('spaces.show', compact('room'));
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
