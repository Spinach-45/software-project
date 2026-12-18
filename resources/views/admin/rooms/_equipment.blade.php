{{-- 設備：只能從固定選項勾選（選項在 App\Models\Room::EQUIPMENT_OPTIONS） --}}
@php($checkedEquipment = old('_token') ? (array) old('equipment', []) : ($room ?? null)?->equipmentList() ?? [])
<div class="mb-3">
    <label class="form-label">設備（勾選這間教室有的設備）</label>
    <div class="equipment-options">
        @foreach ($equipmentChoices as $item)
            <label>
                <input type="checkbox" name="equipment[]" value="{{ $item }}" @checked(in_array($item, $checkedEquipment, true))>
                {{ $item }}
            </label>
        @endforeach
    </div>
    @error('equipment')
        <small class="text-danger">{{ $message }}</small>
    @enderror
    @error('equipment.*')
        <small class="text-danger">{{ $message }}</small>
    @enderror
</div>
