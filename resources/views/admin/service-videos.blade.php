@extends('layouts.admin')
@section('title', 'Video dịch vụ biểu diễn')
@section('subtitle', 'Thêm, xem và xóa video hiển thị trên trang chủ')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-service-videos.css') }}?v={{ filemtime(public_path('css/admin-service-videos.css')) }}">
@endpush
@section('content')
<section class="section-card">
    <div class="section-header"><div><h1 class="section-title">Video biểu diễn trên trang chủ</h1><p class="section-note">Hiển thị sau phần bài viết, mỗi hàng 2 video. Video mới được xếp trước; khách bấm xem mới tải video.</p></div></div>
    <form method="post" action="{{ route('admin.videos.store') }}" enctype="multipart/form-data" data-service-video-upload>
        @csrf
        <div class="form-group"><label class="form-label" for="service-video-title">Tên video *</label><input id="service-video-title" class="form-control-custom" name="title" value="{{ old('title') }}" maxlength="160" required></div>
        <div class="form-row">
            <div class="form-group"><label class="form-label" for="service-video-file">Video *</label><input id="service-video-file" class="form-control-custom" type="file" name="video" accept="video/mp4,video/webm,.mp4,.webm" required data-service-video-file><small class="form-help">MP4 hoặc WebM, tối đa 15 MB. Nên dùng MP4 (H.264), độ phân giải 720p để video nhẹ và phát tốt trên điện thoại.</small></div>
            <p class="form-help">Ảnh bìa được tạo tự động từ khung hình đầu tiên của video khi lưu. Trang chủ chỉ tải ảnh bìa, video chỉ tải khi khách bấm xem.</p>
        </div>
        <div class="service-video-upload-previews"><video data-service-video-upload-preview controls playsinline preload="metadata" hidden aria-label="Xem trước video đã chọn"></video></div>
        <button class="btn-primary-custom" type="submit" data-service-video-upload-submit>Thêm video</button>
        <p class="form-help" data-service-video-upload-status aria-live="polite"></p>
    </form>
</section>
<section class="section-card">
    <h2 class="section-title">Video đã thêm ({{ count($videos) }}/20)</h2>
    @if(count($videos))
        <x-service-videos :videos="$videos" :management="true" />
    @else
        <p class="section-note">Chưa có video. Thêm video phía trên để hiển thị mục này trên trang chủ.</p>
    @endif
</section>
<script src="{{ asset('js/admin-service-videos.js') }}?v={{ filemtime(public_path('js/admin-service-videos.js')) }}" defer></script>
@endsection
