@extends('layouts.admin')

@section('title', 'Cấu hình website & bảo mật')
@section('subtitle', 'Quản lý ảnh banner, thông tin liên hệ và tài khoản')

@section('content')
<div class="admin-page-head"><div><span class="admin-kicker">CẤU HÌNH</span><h1>Website và tài khoản</h1><p>Thông tin công khai được tách riêng với email bảo mật của quản trị viên.</p></div></div>

<link rel="stylesheet" href="{{ asset('css/admin-banner-images.css') }}?v={{ filemtime(public_path('css/admin-banner-images.css')) }}">
<section class="section-card banner-images-settings" id="banner-images">
    <div class="section-header"><div><h2 class="section-title">Ảnh banner trang chủ</h2><p class="section-note">Banner có khoảng đệm cân đối với nội dung trang. Khung máy tính dùng tỉ lệ 12:5 (ảnh đề xuất 1920 × 800 px); điện thoại dùng khung 16:9. Nên đặt nội dung quan trọng ở giữa ảnh để tránh bị cắt khi màn hình thay đổi.</p></div></div>
    <form method="post" action="{{ route('admin.settings.banner-images.save') }}" enctype="multipart/form-data" data-banner-upload-form>
        @csrf
        <div class="form-group">
            <label class="form-label" for="banner-images-file">Thêm ảnh banner</label>
            <input id="banner-images-file" class="form-control-custom" type="file" name="banner_images[]" accept="image/jpeg,image/png,image/webp" multiple required data-banner-images-file>
            <small class="form-help">JPG, PNG hoặc WebP; tối đa 5 ảnh mỗi lần, 4 MB mỗi ảnh và 10 banner tổng cộng. Ảnh được tối ưu khi lưu, giữ đúng tỉ lệ và cắt bớt phần rìa nếu cần để phủ kín khung.</small>
        </div>
        <div class="banner-upload-previews" data-banner-previews></div>
        <button class="btn-primary-custom" type="submit" data-banner-upload-submit>Thêm ảnh banner</button>
        <p class="form-help" data-banner-upload-status aria-live="polite"></p>
    </form>
    @if(count($settings['banner_images']))
        <form id="banner-order-form" method="post" action="{{ route('admin.settings.banner-images.order') }}">@csrf</form>
        <ol class="banner-image-list" data-banner-list>
            @foreach($settings['banner_images'] as $banner)
                <li class="banner-image-row" data-banner-row>
                    <img src="{{ asset('storage/'.$banner['path']) }}" alt="{{ $banner['alt'] }}" width="480" height="270" loading="lazy" decoding="async">
                    <div class="banner-image-fields">
                        <strong>Banner <span data-banner-number>{{ $loop->iteration }}</span></strong>
                        <input type="hidden" name="order[]" value="{{ $banner['id'] }}" form="banner-order-form">
                        <label class="form-label" for="banner-alt-{{ $banner['id'] }}">Mô tả ảnh (Alt)</label>
                        <input id="banner-alt-{{ $banner['id'] }}" class="form-control-custom" name="alts[{{ $banner['id'] }}]" value="{{ $banner['alt'] }}" maxlength="255" form="banner-order-form">
                        <div class="banner-image-actions">
                            <button class="btn-reset-filter" type="button" data-banner-move="up" aria-label="Đưa banner lên trước" @disabled($loop->first)>↑ Lên</button>
                            <button class="btn-reset-filter" type="button" data-banner-move="down" aria-label="Đưa banner xuống sau" @disabled($loop->last)>↓ Xuống</button>
                            <form method="post" action="{{ route('admin.settings.banner-images.delete', $banner['id']) }}" data-confirm="Xóa ảnh banner này khỏi trang chủ?" data-confirm-title="Xóa banner">
                                @csrf @method('delete')<button class="btn-reset-filter" type="submit">Xóa ảnh</button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
        <button class="btn-primary-custom" type="submit" form="banner-order-form">Lưu thứ tự &amp; mô tả ảnh</button>
        <p class="form-help">Ảnh đầu tiên sẽ hiển thị trước. Trang chủ tự chuyển ảnh mỗi 5 giây. Xóa hết ảnh để dùng lại cụm ảnh từ bài viết.</p>
    @else
        <p class="form-help">Chưa có ảnh tải lên. Trang chủ đang dùng cụm ảnh từ bài viết.</p>
    @endif
</section>
<script src="{{ asset('js/admin-banner-images.js') }}?v={{ filemtime(public_path('js/admin-banner-images.js')) }}" defer></script>

<div class="admin-grid">
<section class="section-card settings-card">
    <div class="section-header"><div><h2 class="section-title">Thông tin hiển thị trên website</h2><p class="section-note">Khách hàng dùng các thông tin này để gọi điện hoặc liên hệ mạng xã hội.</p></div></div>
    <form method="post" action="{{ route('admin.settings.save') }}" data-confirm="Xác nhận cập nhật thông tin công khai trên website?" data-confirm-title="Cập nhật website">
        @csrf
        <div class="form-row"><div class="form-group"><label class="form-label">Tên thương hiệu *</label><input class="form-control-custom" name="brand_name" value="{{ old('brand_name', $settings['brand_name']) }}" required></div><div class="form-group"><label class="form-label">Số điện thoại *</label><input class="form-control-custom" name="phone" value="{{ old('phone', $settings['phone']) }}" required></div></div>
        <div class="form-group"><label class="form-label">Câu giới thiệu</label><input class="form-control-custom" name="tagline" value="{{ old('tagline', $settings['tagline']) }}"></div>
        <div class="form-row"><div class="form-group"><label class="form-label">Facebook cá nhân</label><input type="url" class="form-control-custom" name="facebook" value="{{ old('facebook', $settings['facebook']) }}"></div><div class="form-group"><label class="form-label">Fanpage</label><input type="url" class="form-control-custom" name="fanpage" value="{{ old('fanpage', $settings['fanpage']) }}"></div></div>
        <div class="form-group"><label class="form-label">Trang Zalo</label><input type="url" class="form-control-custom" name="zalo" value="{{ old('zalo', $settings['zalo'] ?? '') }}" placeholder="https://zalo.me/0777760812"><small class="form-help">Để trống sẽ tự mở Zalo theo số điện thoại phía trên.</small></div>
        <div class="form-group"><label class="form-label">Địa chỉ / khu vực phục vụ</label><input class="form-control-custom" name="address" value="{{ old('address', $settings['address']) }}"></div>
        <div class="form-group"><label class="form-label">Giới thiệu ngắn</label><textarea class="form-control-custom textarea" name="about" rows="5">{{ old('about', $settings['about']) }}</textarea></div>
        @include('admin.partials.seo-settings')
        <button class="btn-primary-custom">Lưu thông tin</button>
    </form>
</section>

<aside>
<!-- <section class="section-card security-card">
    <div class="form-card-icon">📧</div><h2 class="section-title">Email bảo mật</h2><p class="form-help">Email này không hiển thị ngoài website. Link đặt lại mật khẩu chỉ được gửi về đây.</p>
    @if(Str::endsWith(auth('admin')->user()->email, '.local'))<div class="security-warning">Email hiện tại là email mẫu, chưa thể nhận thư thật. Hãy đổi thành Gmail hoặc email doanh nghiệp.</div>@endif
    <form method="post" action="{{ route('admin.account.email.update') }}" data-confirm="Bạn chắc chắn muốn thay đổi email nhận liên kết khôi phục tài khoản?" data-confirm-title="Đổi email bảo mật">
        @csrf
        <div class="form-group"><label class="form-label">Email nhận thư</label><input type="email" class="form-control-custom" name="email" value="{{ old('email', auth('admin')->user()->email) }}" required autocomplete="email"></div>
        <div class="form-group"><label class="form-label">Mật khẩu hiện tại để xác nhận</label><input type="password" class="form-control-custom" name="current_password" required autocomplete="current-password"></div>
        <button class="btn-primary-custom">Cập nhật email</button>
    </form>
</section> -->

<section class="section-card security-card">
    <div class="form-card-icon">🔐</div><h2 class="section-title">Đổi mật khẩu qua email</h2><p class="form-help">Hệ thống gửi liên kết bảo mật có hiệu lực 30 phút. Không đổi mật khẩu trực tiếp trong trang admin.</p>
    <form method="post" action="{{ route('admin.password.email') }}" data-confirm="Gửi liên kết đặt lại mật khẩu đến {{ auth('admin')->user()->email }}?" data-confirm-title="Gửi email bảo mật">
        @csrf<input type="hidden" name="email" value="{{ auth('admin')->user()->email }}">
        <button class="btn-security-mail">✉ Gửi link đổi mật khẩu</button>
    </form>
</section>
</aside>
</div>
@endsection
