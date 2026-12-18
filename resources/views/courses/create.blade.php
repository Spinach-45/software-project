@extends('layouts.app')

@section('title', '新增課程')

@section('content')
    <h1>新增課程</h1>
    @php
        $timeOptions = [];
        for ($minute = 8 * 60; $minute <= 22 * 60; $minute += 30) {
            $timeOptions[] = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
        }
    @endphp
    <form method="POST" action="{{ route('courses.store') }}" class="form">
        @csrf
        <label>
            課程名稱
            <input type="text" name="name" value="{{ old('name') }}" required maxlength="255">
        </label>

        @if (auth()->user()->isAdmin())
            <label>
                指派老師
                <select name="teacher_id">
                    <option value="">未指派</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>
                            {{ $teacher->name }}（{{ $teacher->email }}）
                        </option>
                    @endforeach
                </select>
            </label>
        @endif

        <label>
            希望教室
            <select name="room_id">
                <option value="">未指定</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected((string) old('room_id', $prefill['room_id'] ?? null) === (string) $room->id)>
                        {{ $room->code }} - {{ $room->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>日期<input type="date" name="date" value="{{ old('date', $prefill['date'] ?? null) }}" required></label>
        <label>開始時間
            <select name="start_time" required>
                @foreach (array_slice($timeOptions, 0, -1) as $time)
                    <option value="{{ $time }}" @selected(old('start_time', $prefill['start_time'] ?? '08:00') === $time)>{{ $time }}</option>
                @endforeach
            </select>
        </label>
        <label>結束時間
            <select name="end_time" required>
                @foreach (array_slice($timeOptions, 1) as $time)
                    <option value="{{ $time }}" @selected(old('end_time', $prefill['end_time'] ?? '08:30') === $time)>{{ $time }}</option>
                @endforeach
            </select>
        </label>
        @include('courses._room-schedule')
        <label>備註<textarea name="note" rows="3">{{ old('note') }}</textarea></label>
        <div>
            <button type="submit">新增課程</button>
            <a href="{{ auth()->user()->isAdmin() ? route('admin.courses.index') : route('courses.index') }}">取消</a>
        </div>
    </form>
@endsection
