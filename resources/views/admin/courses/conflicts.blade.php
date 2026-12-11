@extends('layouts.app')

@section('title', '課程時間衝突')

@push('head')
    <style>
        .course-navigation { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 16px; }
        .course-navigation .navigation-button { display: inline-block; padding: 8px 12px; color: #fff; background: var(--primary); border-radius: 4px; }
        .course-navigation .navigation-button:hover { color: #fff; background: var(--primary-dark); text-decoration: none; }
    </style>
@endpush

@section('content')
    <h1>課程時間衝突</h1>
    <nav class="course-navigation" aria-label="課程導覽">
        <a class="navigation-button" href="{{ route('admin.courses.index') }}">返回課程管理</a>
    </nav>

    <h2>教室衝突</h2>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>衝突教室</th><th>日期</th><th>衝突課程</th><th>課程數</th></tr></thead>
            <tbody>
                @forelse ($roomConflicts as $group)
                    @php($firstCourse = $group->first())
                    <tr>
                        <td>{{ $firstCourse->room?->code ?? '未指定教室' }}</td>
                        <td>{{ $firstCourse->date->format('Y-m-d') }}</td>
                        <td>
                            <ul>
                                @foreach ($group as $course)
                                    <li><strong>{{ $course->name }}</strong> {{ substr($course->start_time, 0, 5) }}–{{ substr($course->end_time, 0, 5) }} · {{ $course->teacher?->name ?? '未指派' }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td>{{ $group->count() }} 堂課</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">沒有教室時間衝突</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2>老師衝突</h2>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>衝突老師</th><th>日期</th><th>衝突課程</th><th>課程數</th></tr></thead>
            <tbody>
                @forelse ($teacherConflicts as $group)
                    @php($firstCourse = $group->first())
                    <tr>
                        <td>{{ $firstCourse->teacher?->name ?? '未指派' }}</td>
                        <td>{{ $firstCourse->date->format('Y-m-d') }}</td>
                        <td>
                            <ul>
                                @foreach ($group as $course)
                                    <li><strong>{{ $course->name }}</strong> {{ substr($course->start_time, 0, 5) }}–{{ substr($course->end_time, 0, 5) }} · {{ $course->room?->code ?? '未指定教室' }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td>{{ $group->count() }} 堂課</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">沒有老師時間衝突</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection