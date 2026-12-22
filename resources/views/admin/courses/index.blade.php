@extends('layouts.app')

@section('title', '課程管理')

@push('head')
    <style>
        .course-navigation { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 16px; }
        .course-navigation .navigation-button { display: inline-block; padding: 8px 12px; color: #fff; background: var(--primary); border-radius: 4px; }
        .course-navigation .navigation-button:hover { color: #fff; background: var(--primary-dark); text-decoration: none; }
    </style>
@endpush

@section('content')
    <h1>課程管理</h1>
    @include('courses._conflict-notice')
    <nav class="course-navigation" aria-label="課程管理導覽">
        <a class="navigation-button" href="{{ url('/courses') }}">所有課程</a>
        <a class="navigation-button" href="{{ route('courses.create') }}">＋ 新增課程</a>
        <a class="navigation-button" href="{{ route('admin.courses.conflicts') }}">查看時間衝突</a>
        <a class="navigation-button" href="{{ route('courses.calendar') }}">週日曆</a>
    </nav>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>課程</th><th>老師</th><th>日期</th><th>時間</th><th>教室</th><th>操作</th></tr></thead>
            <tbody>
            @forelse ($courses as $course)
                <tr>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->teacher?->name ?? '未指派' }}</td>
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
                <tr><td colspan="6" class="muted">沒有課程</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
