
@extends('layouts.app')

@section('title', '新增教室')

@section('content')
<div class="container mt-4">
    <h2>新增教室資料</h2>

    <form action="{{ route('admin.rooms.store') }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf

        <div class="mb-3">
            <label class="form-label">教室編號</label>
            <input type="text" name="code" class="form-control"
                   value="{{ old('code') }}" required>
            @error('code')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">教室名稱</label>
            <input type="text" name="name" class="form-control"
                   value="{{ old('name') }}" required>
            @error('name')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">樓層</label>
            <input type="text" name="floor" class="form-control"
                   value="{{ old('floor') }}">
        </div>

        <div class="mb-3">
            <label class="form-label">教室類型</label>
            <input type="text" name="type" class="form-control"
                   value="{{ old('type') }}">
        </div>

        <div class="mb-3">
            <label class="form-label">容納人數</label>
            <input type="number" name="capacity" class="form-control"
                   value="{{ old('capacity') }}" min="0">
        </div>

        <div class="mb-3">
            <label class="form-label">設備（用「、」分隔）</label>
            <textarea name="equipment" class="form-control" rows="2">{{ old('equipment') }}</textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">說明</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">
                <input type="checkbox" name="is_reservable" value="1" @checked(old('_token') ? old('is_reservable') : true)>
                開放借用
            </label>
        </div>

        <hr>

        <h4>360° 全景照片</h4>

        <div class="mb-3">
            <label class="form-label">上傳 360° 全景圖片</label>
            <input type="file"
                   name="panorama_image"
                   class="form-control"
                   accept="image/jpeg,image/png,image/webp">

            <small class="text-muted">
                請上傳 2:1 比例的 Equirectangular 全景圖片，最大 20MB。
                上傳的圖片在網站重新部署後會消失；要長期保存，請把圖檔命名為「房號panorama.webp」（例如 115panorama.webp）放進 public/images/panoramas/。
            </small>

            @error('panorama_image')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <hr>

        <button type="submit" class="btn btn-primary">
            新增教室
        </button>

        <a href="{{ route('admin.rooms.index') }}"
           class="btn btn-secondary">
            返回
        </a>
    </form>
</div>
@endsection
