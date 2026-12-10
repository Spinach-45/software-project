@extends('layouts.app')

@section('title', '課程時間衝突')

@section('content')
    <h1>課程時間衝突</h1>
    <p><a href="{{ route('admin.courses.index') }}">返回課程管理</a></p>
@endsection