@extends('layouts.app')

@section('title', '找不到頁面')

@section('content')
    <section class="forbidden">
        <h1>找不到這個頁面</h1>
        <p>網址可能打錯了，或這筆資料已經被刪除。</p>
        <div class="actions">
            <a class="button" href="{{ route('home') }}">回首頁</a>
            <a class="button" href="{{ route('spaces.index') }}">空間查詢</a>
        </div>
    </section>
@endsection
