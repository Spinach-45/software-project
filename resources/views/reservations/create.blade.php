@extends('layouts.app')

@section('title', '預約借用')

@section('content')
    <h1>預約借用</h1>
    <p class="muted">送出後由管理員審核。開放時間 08:00–22:00，以 30 分鐘為單位。管院課表上已有課或活動的時段不能借用。
        想先看哪些時段有空？<a href="{{ route('reservations.week') }}">查看教室週借用狀況</a></p>

    @php
        $times = [];
        for ($h = \App\Models\Reservation::OPEN_HOUR; $h <= \App\Models\Reservation::CLOSE_HOUR; $h++) {
            $times[] = sprintf('%02d:00', $h);
            if ($h < \App\Models\Reservation::CLOSE_HOUR) {
                $times[] = sprintf('%02d:30', $h);
            }
        }
        $roomId = (int) old('room_id', $selectedRoom);
    @endphp

    <form method="POST" action="{{ route('reservations.store') }}" class="form">
        @csrf
        <label>教室
            <select name="room_id" required>
                <option value="">請選擇</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected($roomId === $room->id)>{{ $room->code }} {{ $room->name }}（{{ $room->capacity ?? '—' }} 人）</option>
                @endforeach
            </select>
        </label>

        <label>日期
            <input type="date" id="reservation-date" name="date" value="{{ old('date', $selectedDate) }}" min="{{ now()->toDateString() }}" placeholder="點一下選日期，或輸入 {{ now()->toDateString() }}" required>
        </label>

        <div class="form-row">
            <label>開始時間
                <select name="start_time" required>
                    @foreach (array_slice($times, 0, -1) as $t)
                        <option value="{{ $t }}" @selected(old('start_time', '10:00') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </label>
            <label>結束時間
                <select name="end_time" required>
                    @foreach (array_slice($times, 1) as $t)
                        <option value="{{ $t }}" @selected(old('end_time', '12:00') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <label>用途
            <input type="text" name="purpose" value="{{ old('purpose') }}" maxlength="255" placeholder="例如：專題討論、社團會議">
        </label>

        <fieldset>
            <legend>借用物品（不需要就填 0）</legend>
            <div class="item-grid">
                @foreach ($items as $item)
                    <label class="inline">
                        <span>{{ $item->name }}</span>
                        <input type="number" name="items[{{ $item->id }}]" value="{{ old('items.'.$item->id, 0) }}" min="0" max="{{ $item->quantity }}">
                        <span class="muted">共 {{ $item->quantity }} 個</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div><button type="submit">送出預約</button></div>
    </form>
@endsection

{{-- 日期欄位：可以點月曆挑，也可以自己輸入。套件載入失敗時會退回瀏覽器內建的日期欄位 --}}
@push('head')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <style>
        .flatpickr-day.selected, .flatpickr-day.selected:hover { background: var(--primary); border-color: var(--primary); }
        .flatpickr-day.today { border-color: var(--accent); }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/zh-tw.js"></script>
    <script>
        if (window.flatpickr) {
            flatpickr('#reservation-date', {
                locale: 'zh_tw',
                dateFormat: 'Y-m-d',
                minDate: @json(now()->toDateString()),
                allowInput: true,
                disableMobile: true,
            });
        }
    </script>
@endpush
