@extends('layouts.app')

@section('title', '排課週日曆')

@push('head')
    <style>
        .calendar-scroll { overflow-x: auto; }
        .course-calendar { display: grid; grid-template-columns: 90px repeat(7, minmax(140px, 1fr)); min-width: 1070px; }
        .calendar-column { display: grid; grid-template-rows: 44px 1440px; min-width: 0; }
        .calendar-header { padding: 10px 6px; background: #eef2f7; border-bottom: 1px solid #d9e2ec; font-weight: 600; text-align: center; }
        .calendar-time-labels { display: grid; grid-template-rows: repeat(24, 60px); }
        .calendar-time-slot { padding: 4px; border-bottom: 1px solid #e4e7eb; font-size: 12px; white-space: nowrap; }
        .day-timeline { position: relative; height: 1440px; overflow: hidden; border-left: 1px solid #e4e7eb; background: #fff; }
        .drop-slot { position: absolute; right: 0; left: 0; height: 60px; border-bottom: 1px solid #e4e7eb; }
        .course-event { position: absolute; z-index: 1; box-sizing: border-box; padding: 5px 7px; overflow: auto; background: #e8f0fe; border: 1px solid #9db8ed; border-left: 3px solid #1d4ed8; border-radius: 4px; font-size: 12px; }
        .course-event[draggable="true"] { cursor: grab; }
        .course-event.dragging { opacity: .45; }
        .drop-slot.drag-over { background: #e3f9e5; z-index: 2; }
        .calendar-message { min-height: 24px; }
        .course-navigation { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 16px; }
        .course-navigation .navigation-button { display: inline-block; padding: 8px 12px; color: #fff; background: #1d4ed8; border-radius: 4px; }
        .course-navigation .navigation-button:hover { background: #1e40af; text-decoration: none; }
    </style>
@endpush

@section('content')
@endsection

@if ($isAdmin)
@endif