
@extends('layouts.app')

@section('title', '編輯教室')

@section('content')
<div class="container mt-4 mb-5">

    <h2 class="mb-4">編輯教室資料</h2>

    @if ($errors->any())
        <div class="alert alert-danger">
            請檢查以下資料：
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.rooms.update', $room->id) }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf
        @method('PUT')

        <div class="mb-3">
            <label class="form-label">教室編號</label>
            <input type="text" name="code"
                   class="form-control"
                   value="{{ old('code', $room->code) }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">教室名稱</label>
            <input type="text" name="name"
                   class="form-control"
                   value="{{ old('name', $room->name) }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">樓層</label>
            <input type="text" name="floor"
                   class="form-control"
                   value="{{ old('floor', $room->floor) }}">
        </div>

        <div class="mb-3">
            <label class="form-label">教室類型</label>
            <input type="text" name="type"
                   class="form-control"
                   value="{{ old('type', $room->type) }}">
        </div>

        <div class="mb-3">
            <label class="form-label">容納人數</label>
            <input type="number" name="capacity"
                   class="form-control"
                   value="{{ old('capacity', $room->capacity) }}" min="0">
        </div>

        <hr>

        <h4>教室封面照片</h4>

        @if($room->image_path)
            @php
                $coverUrl = str_starts_with($room->image_path, 'room-covers/')
                    ? asset('storage/' . $room->image_path)
                    : asset($room->image_path);
            @endphp

            <div class="mb-3">
                <label class="form-label">目前的封面照片</label>
                <div>
                    <img src="{{ $coverUrl }}"
                         alt="教室封面"
                         class="img-fluid rounded"
                         style="max-height:220px; object-fit:cover;">
                </div>
            </div>
        @else
            <p class="text-muted">目前尚未上傳封面照片。</p>
        @endif

        <div class="mb-3">
            <label class="form-label">更換封面照片</label>

            <input type="file"
                   name="cover_image"
                   id="cover_image"
                   class="form-control"
                   accept=".jpg,.jpeg,.png,.webp">

            <small class="text-muted">
                不選擇新圖片，將保留目前的封面照片。
            </small>

            <div class="mt-3">
                <img id="coverPreview"
                     src=""
                     alt="New cover preview"
                     style="display:none; max-width:300px; max-height:200px; object-fit:cover;"
                     class="rounded">
            </div>

            @error('cover_image')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <hr>

        <h4>360° 全景照片</h4>

        @if($room->panorama_path)
            <div class="mb-3">
                <label class="form-label">目前的全景照片</label>

                <div>
                    <img src="{{ asset('storage/' . $room->panorama_path) }}"
                         alt="360 全景照片"
                         class="img-fluid rounded"
                         style="max-height:220px;">
                </div>
            </div>
        @else
            <p class="text-muted">目前尚未上傳全景照片。</p>
        @endif

        <div class="mb-3">
            <label class="form-label">更換 360° 全景照片</label>

            <input type="file"
                   name="panorama_image"
                   id="panorama_image"
                   class="form-control"
                   accept=".jpg,.jpeg,.png,.webp">

            <small class="text-muted">
                不選擇新圖片，將保留目前的全景照片。
                建議使用 2:1 比例的 Equirectangular 圖片。
            </small>

            <div class="mt-3">
                <img id="panoramaPreview"
                     src=""
                     alt="New panorama preview"
                     style="display:none; max-width:300px; max-height:200px; object-fit:contain;"
                     class="rounded">
            </div>

            @error('panorama_image')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>

        <hr>

        <button type="submit" class="btn btn-primary">
            儲存修改
        </button>

        <a href="{{ route('admin.rooms.index') }}"
           class="btn btn-secondary">
            返回
        </a>

    </form>
</div>

<script>
function previewImage(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);

    input.addEventListener('change', function () {
        const file = this.files[0];

        if (file) {
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        } else {
            preview.src = '';
            preview.style.display = 'none';
        }
    });
}

previewImage('cover_image', 'coverPreview');
previewImage('panorama_image', 'panoramaPreview');
</script>

@endsection
