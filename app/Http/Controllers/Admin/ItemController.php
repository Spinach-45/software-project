<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * 模組二：可借用設備（遙控器、投影筆、鑰匙…）與每項的總數量。
 * 同一個時段所有教室借走的數量加起來，不能超過這裡設定的總數。
 */
class ItemController extends Controller
{
    public function index()
    {
        $items = Item::orderBy('name')->get();

        // 目前還有效的預約（待審核、已核准、已借出）各借了幾個，給管理員參考
        $held = Reservation::whereIn('status', Reservation::HOLDING_ITEMS)
            ->whereDate('date', '>=', now()->toDateString())
            ->with('items')
            ->get()
            ->flatMap(fn ($r) => $r->items)
            ->groupBy('id')
            ->map(fn ($rows) => $rows->count());

        return view('admin.items.index', compact('items', 'held'));
    }

    public function store(Request $request)
    {
        Item::create($this->validated($request));

        return back()->with('status', '設備已新增。');
    }

    public function update(Request $request, Item $item)
    {
        $item->update($this->validated($request, $item));

        return back()->with('status', "「{$item->name}」已更新，總數 {$item->quantity} 個。");
    }

    public function destroy(Item $item)
    {
        $inUse = Reservation::whereIn('status', Reservation::HOLDING_ITEMS)
            ->whereHas('items', fn ($q) => $q->whereKey($item->id))
            ->exists();

        if ($inUse) {
            return back()->withErrors(['item' => "「{$item->name}」還有待審核、已核准或借出中的預約，不能刪除。"]);
        }

        $item->delete();

        return back()->with('status', "「{$item->name}」已刪除。");
    }

    private function validated(Request $request, ?Item $item = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('items', 'name')->ignore($item?->id)],
            'quantity' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.required' => '請填設備名稱。',
            'name.unique' => '已經有這個設備了。',
            'quantity.required' => '請填總數量。',
            'quantity.integer' => '總數量要是整數。',
            'quantity.min' => '總數量不能是負數。',
            'quantity.max' => '總數量不能超過 9999。',
        ]);
    }
}
