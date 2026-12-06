<?php

namespace App\Http\Controllers\Spaces;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;

class SpaceController extends Controller
{
    // 教室列表、搜尋與篩選
    public function index(Request $request)
    {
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

        return view('spaces.index', compact(
            'rooms',
            'floors',
            'types'
        ));
    }

    // 教室詳細資訊
    public function show(Room $room)
    {
        return view('spaces.show', compact('room'));
    }

    // 樓層平面圖
    public function map(Request $request)
    {
        $floors = Room::whereNotNull('floor')
            ->distinct()
            ->orderBy('floor')
            ->pluck('floor');

        $selectedFloor = $request->query('floor');

        if (!$floors->contains($selectedFloor)) {
            $selectedFloor = $floors->first();
        }

        $rooms = $selectedFloor
            ? Room::where('floor', $selectedFloor)
                ->orderBy('code')
                ->get()
            : collect();

        $mappedRooms = $rooms->filter(function ($room) {
            return $room->map_x !== null
                && $room->map_y !== null;
        });

        // 樓層圖片路徑，例如 2F.png、3F.png、4F.png
        $floorImage = null;

        if ($selectedFloor) {
            $floorFileName = strtolower(
                str_replace(' ', '', $selectedFloor)
            );

            $floorImage = 'images/floorplans/' .
                $floorFileName . '.png';
        }

        $floorImageExists = $floorImage !== null
            && file_exists(public_path($floorImage));

        return view('spaces.map', compact(
            'floors',
            'selectedFloor',
            'rooms',
            'mappedRooms',
            'floorImage',
            'floorImageExists'
        ));
    }
}
