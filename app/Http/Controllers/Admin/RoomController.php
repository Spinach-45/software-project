<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::orderBy('code')->get();

        return view('admin.rooms.index', compact('rooms'));
    }

    public function create()
    {
        return view('admin.rooms.create');
    }

    // 新增教室及照片
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255', 'unique:rooms,code'],
            'name' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'equipment' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'map_x' => ['nullable', 'numeric', 'between:0,100'],
            'map_y' => ['nullable', 'numeric', 'between:0,100'],
            'is_reservable' => ['nullable', 'boolean'],

            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],

            'panorama_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:20480',
            ],
        ]);

        // Automatically save cover image
        if ($request->hasFile('cover_image')) {
            $validated['image_path'] = $request
                ->file('cover_image')
                ->store('room-covers', 'public');
        }

        // Automatically save panorama image
        if ($request->hasFile('panorama_image')) {
            $validated['panorama_path'] = $request
                ->file('panorama_image')
                ->store('panoramas', 'public');
        }

        unset(
            $validated['cover_image'],
            $validated['panorama_image']
        );

        $validated['is_reservable'] =
            $request->boolean('is_reservable');

        Room::create($validated);

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', '教室新增成功！');
    }

    public function edit(Room $room)
    {
        return view('admin.rooms.edit', compact('room'));
    }

    // Update room information and photos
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

            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],

            'panorama_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:20480',
            ],
        ]);

        // Replace cover image only when a new one is uploaded
        if ($request->hasFile('cover_image')) {

            if (
                $room->image_path &&
                str_starts_with($room->image_path, 'room-covers/')
            ) {
                Storage::disk('public')->delete($room->image_path);
            }

            $validated['image_path'] = $request
                ->file('cover_image')
                ->store('room-covers', 'public');
        }

        // Replace panorama only when a new one is uploaded
        if ($request->hasFile('panorama_image')) {

            if (
                $room->panorama_path &&
                str_starts_with($room->panorama_path, 'panoramas/')
            ) {
                Storage::disk('public')->delete($room->panorama_path);
            }

            $validated['panorama_path'] = $request
                ->file('panorama_image')
                ->store('panoramas', 'public');
        }

        unset(
            $validated['cover_image'],
            $validated['panorama_image']
        );

        $validated['is_reservable'] =
            $request->boolean('is_reservable');

        $room->update($validated);

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', '教室資料更新成功！');
    }

    public function destroy(Room $room)
    {
        if ($room->reservations()->exists()) {
            return redirect()
                ->route('admin.rooms.index')
                ->withErrors([
                    'room' => '此教室仍有預約紀錄，無法刪除。'
                ]);
        }

        if ($room->courses()->exists()) {
            return redirect()
                ->route('admin.rooms.index')
                ->withErrors([
                    'room' => '此教室仍有課程使用，無法刪除。'
                ]);
        }

        // Delete uploaded cover
        if (
            $room->image_path &&
            str_starts_with($room->image_path, 'room-covers/')
        ) {
            Storage::disk('public')->delete($room->image_path);
        }

        // Delete uploaded panorama
        if (
            $room->panorama_path &&
            str_starts_with($room->panorama_path, 'panoramas/')
        ) {
            Storage::disk('public')->delete($room->panorama_path);
        }

        $room->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('status', '教室資料刪除成功！');
    }
}
