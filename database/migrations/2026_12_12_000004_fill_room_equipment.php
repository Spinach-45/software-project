<?php

use App\Http\Controllers\Spaces\SpaceController;
use App\Models\Room;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // 依 config/room_equipment.php 補上教室設備；已經有填的不覆蓋
    public function up(): void
    {
        $equipment = config('room_equipment');

        foreach (Room::all() as $room) {
            $list = $equipment[SpaceController::planCode($room->code)] ?? null;

            if ($list !== null && blank($room->equipment)) {
                $room->update(['equipment' => $list]);
            }
        }
    }

    public function down(): void
    {
        // 補上的資料保留，避免刪掉管理員之後改過的內容
    }
};
