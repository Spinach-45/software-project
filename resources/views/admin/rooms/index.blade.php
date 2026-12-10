
@extends('layouts.app')

@section('title', '教室管理')

@section('content')
<div class="container mt-4">

    {{-- 標題 --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>教室管理</h2>
            <p class="text-muted">管理管院教室資料</p>
        </div>

        <a href="{{ route('admin.rooms.create') }}"
           class="btn btn-success">
            + 新增教室
        </a>
    </div>

    {{-- 成功訊息 --}}
    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    {{-- 錯誤訊息 --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- 教室列表 --}}
    <div class="card">
        <div class="card-body">

            <h5 class="mb-3">教室列表</h5>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>教室代碼</th>
                            <th>教室名稱</th>
                            <th>樓層</th>
                            <th>類型</th>
                            <th>容納人數</th>
                            <th>360° 全景</th>
                            <th style="width: 170px;">操作</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($rooms as $room)

                            <tr>
                                <td>{{ $room->code }}</td>
                                <td>{{ $room->name }}</td>
                                <td>{{ $room->floor ?? '-' }}</td>
                                <td>{{ $room->type ?? '-' }}</td>
                                <td>{{ $room->capacity ?? '-' }}</td>

                                <td>
                                    @if ($room->panorama_path)
                                        <span class="badge bg-success">
                                            已上傳
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            未上傳
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex gap-2">

                                        {{-- 編輯 --}}
                                        <a href="{{ route('admin.rooms.edit', $room) }}"
                                           class="btn btn-primary btn-sm">
                                            編輯
                                        </a>

                                        {{-- 刪除 --}}
                                        <form
                                            action="{{ route('admin.rooms.destroy', $room) }}"
                                            method="POST"
                                            onsubmit="return confirm('確定要刪除此教室嗎？此操作無法復原。');">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-danger btn-sm">
                                                刪除
                                            </button>

                                        </form>

                                    </div>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted">
                                    目前沒有教室資料
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>
        </div>
    </div>

</div>
@endsection
