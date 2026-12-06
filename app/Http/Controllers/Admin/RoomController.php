<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class RoomController extends Controller
{
    // 顯示所有教室
    public function index()
    {
        $rooms = Room::orderBy('code')->get();

        return view('admin.rooms.index', compact('rooms'));
    }

    // 顯示新增教室表單
    public function create()
    {
        return view('admin.rooms.create');
    }

    // 新增教室 + 上傳 360 全景照片
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:255',
                'unique:rooms,code',
            ],
            'name' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'equipment' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'map_x' => ['nullable', 'numeric', 'between:0,100'],
            'map_y' => ['nullable', 'numeric', 'between:0,100'],
            'is_reservable' => ['nullable', 'boolean'],
            'panorama_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:20480',
            ],
        ]);

        // 儲存照片
        if ($request->hasFile('panorama_image')) {
            $validated['panorama_path'] = $request
                ->file('panorama_image')
                ->store('panoramas', 'public');
        }

        unset($validated['panorama_image']);

        $validated['is_reservable'] =
            $request->boolean('is_reservable');

        Room::create($validated);

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', '教室新增成功！');
    }

    // 顯示編輯教室表單
    public function edit(Room $room)
    {
        return view('admin.rooms.edit', compact('room'));
    }

    // 更新教室資料 + 更換 360 全景照片
    public function update(Request $request, Room $room)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('rooms', 'code')->ignore($room->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'equipment' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'map_x' => ['nullable', 'numeric', 'between:0,100'],
            'map_y' => ['nullable', 'numeric', 'between:0,100'],
            'is_reservable' => ['nullable', 'boolean'],
            'panorama_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:20480',
            ],
        ]);

        // 更換照片時刪除舊照片
        if ($request->hasFile('panorama_image')) {
            if (
                $room->panorama_path &&
                Storage::disk('public')->exists($room->panorama_path)
            ) {
                Storage::disk('public')->delete($room->panorama_path);
            }

            $validated['panorama_path'] = $request
                ->file('panorama_image')
                ->store('panoramas', 'public');
        }

        unset($validated['panorama_image']);

        $validated['is_reservable'] =
            $request->boolean('is_reservable');

        $room->update($validated);

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', '教室資料更新成功！');
    }

    // 刪除教室
    public function destroy(Room $room)
    {
        // 檢查預約紀錄
        if ($room->reservations()->exists()) {
            return redirect()
                ->route('admin.rooms.index')
                ->withErrors([
                    'room' => '此教室仍有預約紀錄，無法刪除。',
                ]);
        }

        // 檢查課程紀錄
        if ($room->courses()->exists()) {
            return redirect()
                ->route('admin.rooms.index')
                ->withErrors([
                    'room' => '此教室仍有課程使用，無法刪除。',
                ]);
        }

        // 刪除照片
        if (
            $room->panorama_path &&
            Storage::disk('public')->exists($room->panorama_path)
        ) {
            Storage::disk('public')->delete($room->panorama_path);
        }

        // 刪除資料
        $room->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', '教室資料刪除成功！');
    }
}
