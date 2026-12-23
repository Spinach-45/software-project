@extends('layouts.app')

@section('title', $isAdmin ? '所有課程' : '我的課程')

@push('head')
    <style>
        .course-navigation { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 16px; }
        .course-navigation .navigation-button { display: inline-block; padding: 8px 12px; color: #fff; background: var(--primary); border-radius: 4px; }
        .course-navigation .navigation-button:hover { color: #fff; background: var(--primary-dark); text-decoration: none; }
    </style>
@endpush

@section('content')
    <h1>{{ $isAdmin ? '所有課程' : '我的課程' }}</h1>
    @include('courses._conflict-notice')
    <nav class="course-navigation" aria-label="課程導覽">
        <a class="navigation-button" href="{{ route('courses.calendar') }}">查看排課週日曆</a>
        @if (auth()->user()->isTeacher())
            <a class="navigation-button" href="{{ route('courses.create') }}">＋ 登記課程</a>
        @endif
        @if ($isAdmin)
            <a class="navigation-button" href="{{ route('admin.courses.index') }}">課程管理</a>
        @endif
    </nav>
    <table>
        <thead>
            <tr>
                <th>課程</th>
                @if ($isAdmin)<th>老師</th>@endif
                <th>日期</th><th>時間</th><th>希望教室</th><th>操作</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($courses as $course)
            <tr>
                <td>{{ $course->name }}</td>
                @if ($isAdmin)<td>{{ $course->teacher?->name ?? '未指派' }}</td>@endif
                <td>{{ $course->date->format('Y-m-d') }}</td>
                <td>{{ substr($course->start_time, 0, 5) }}–{{ substr($course->end_time, 0, 5) }}</td>
                <td>{{ $course->room?->code ?? '—' }}</td>
                <td>
                    <a href="{{ route('courses.edit', $course) }}">編輯</a>
                    <form method="POST" action="{{ route('courses.destroy', $course) }}" style="display:inline" onsubmit="return confirm('確定刪除此課程？')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="danger">刪除</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $isAdmin ? 6 : 5 }}" class="muted">還沒有登記課程</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
