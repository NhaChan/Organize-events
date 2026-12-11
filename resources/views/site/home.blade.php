@extends('layouts.site')

@section('title', $settings['brand_name'].' - Trang trí tiệc và dịch vụ sự kiện')
@section('description', 'Dịch vụ trang trí tiệc, biểu diễn, ẩm thực và giải trí sự kiện của '.$settings['brand_name'].'. Xem hình ảnh thực tế và liên hệ tư vấn nhanh.')
@section("canonical", \App\Support\SeoUrl::route("home"))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home-services.css') }}?v={{ filemtime(public_path('css/home-services.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/home-layout.css') }}?v={{ filemtime(public_path('css/home-layout.css')) }}">
@endpush

@section('content')
@php
    $icons = ['🎈', '🎩', '🤡', '🍭', '🍿', '🌳', '🦫', '🫧', '🎵', '🎤'];
@endphp



<div class="home-page">
@php
    $uploadedBanners = collect($settings['banner_images'])->filter(fn ($banner) => Storage::disk('public')->exists($banner['path']))->values();
@endphp
<div class="home-banner-area">
@if($uploadedBanners->isNotEmpty())
    <x-home-uploaded-banners :banners="$uploadedBanners" />
@else
    <x-home-carousel :events="$carouselEvents" />
@endif
</div>

<section class="party-section services-section home-services" id="dich-vu-noi-bat">
    <div class="section-heading">
        <!-- <span>DỊCH VỤ NỔI BẬT</span>
        <h2>Chọn dịch vụ cho buổi tiệc của bạn</h2> -->
        <!-- <p>Khám phá từng dịch vụ, xem hình ảnh thực tế và những mẫu đã thực hiện trước khi liên hệ tư vấn.</p> -->
    </div>
@if($categories->isNotEmpty())
<nav class="hero-service-strip" aria-label="Dịch vụ nổi bật">
    @foreach($categories->take(4) as $i => $cat)
        <a href="{{ route('category', $cat) }}"><span>{{ $icons[$i] ?? '🎉' }}</span><div><small>Dịch vụ</small><strong>{{ $cat->name }}</strong></div><b>→</b></a>
    @endforeach
</nav>
@endif

    <div class="service-grid home-service-grid">
        @forelse($serviceCategories as $i => $cat)
            @php
                $serviceImage = null;
                $serviceAlt = $cat->name;
                $serviceCaption = null;
                $serviceFit = 'cover';
                $servicePosition = 50;
                if ($cat->page?->service_image) {
                    $serviceImage = Str::contains($cat->page->service_image, '/') ? asset('storage/'.$cat->page->service_image) : asset('uploads/services/'.$cat->page->service_image);
                    $serviceAlt = $cat->page->service_image_alt ?: $cat->name;
                    $serviceCaption = $cat->page->service_image_caption;
                    $serviceFit = $cat->page->service_image_fit ?: 'cover';
                    $servicePosition = $cat->page->service_image_position_y ?? 50;
                } elseif ($cat->page?->banner_image) {
                    $serviceImage = Str::contains($cat->page->banner_image, '/') ? asset('storage/'.$cat->page->banner_image) : asset('uploads/banners/'.$cat->page->banner_image);
                    $serviceAlt = $cat->page->banner_alt ?: $cat->name;
                    $serviceCaption = $cat->page->banner_caption;
                    $serviceFit = $cat->page->banner_image_fit ?: 'cover';
                    $servicePosition = $cat->page->banner_image_position_y ?? 50;
                }
            @endphp
            <a class="home-service-card tone-{{ ($i % 5) + 1 }}" href="{{ route('category', $cat) }}">
                <div class="home-service-visual">
                    @if($serviceImage)<img src="{{ $serviceImage }}" alt="{{ $serviceAlt }}" loading="{{ $i === 0 ? 'eager' : 'lazy' }}" decoding="async" fetchpriority="{{ $i === 0 ? 'high' : 'low' }}" width="640" height="480" style="object-fit:{{ $serviceFit }};object-position:center {{ $servicePosition }}%">@else<span>{{ $icons[$i] ?? '🎉' }}</span>@endif
                    <b>{{ $cat->parent?->name ?: 'Dịch vụ' }}</b>
                    <h3 class="home-service-title">{{ $cat->name }}</h3>
                </div>
                @if($serviceCaption)<small class="image-caption card-image-caption">{{ $serviceCaption }}</small>@endif
            </a>
        @empty
            <div class="empty-state">Các dịch vụ đang được cập nhật. Vui lòng liên hệ để được tư vấn.</div>
        @endforelse
    </div>
    <div class="center"><a class="party-btn outline" href="{{ route('services') }}">Xem toàn bộ dịch vụ</a></div>
</section>

<section class="party-section home-real-photo">
    <div class="real-photo-copy">
        <img class="real-photo-chibi" src="{{ asset('images/chibi-clown-magician-web.webp') }}?v={{ filemtime(public_path('images/chibi-clown-magician-web.webp')) }}" alt="Chú hề và ảo thuật gia chibi biểu diễn với thỏ và đũa phép" width="720" height="720" loading="lazy" decoding="async">
        <span class="eyebrow">Ảnh thực tế</span>
        <h2>Không gian tiệc được chăm chút từ những chi tiết nhỏ</h2>
        <div class="collage-rating"><b aria-hidden="true">♥</b><span><strong>Tận tâm & sáng tạo</strong><small>Cho từng khoảnh khắc đáng nhớ</small></span></div>
    </div>
    @if($collagePhotos->isNotEmpty())
        <div class="real-photo-collage" data-photo-collage>
            @foreach($collagePhotos->take(4) as $index => $photo)
                <a class="collage-tile" href="{{ $photo['href'] }}" data-collage-tile data-photo-index="{{ $index }}">
                    <img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" width="640" height="640" loading="lazy" decoding="async" style="object-fit:{{ $photo['fit'] }};object-position:center {{ $photo['position'] }}%">
                </a>
            @endforeach
            <script type="application/json" data-collage-photos>@json($collagePhotos)</script>
        </div>
        <script src="{{ asset('js/home-photo-collage.js') }}?v={{ filemtime(public_path('js/home-photo-collage.js')) }}" defer></script>
    @else
        <div class="hero-image-fallback">🎈</div>
    @endif
</section>

<section class="party-section posts-section"><div class="section-heading"><span>HÌNH ẢNH & BÀI VIẾT</span><h2>Các sự kiện và mẫu mới nhất</h2></div><div class="post-grid">@forelse($latest->take(8) as $event)<x-event-card :event="$event"/>@empty<div class="empty-state">Chưa có bài viết. Admin hãy đăng bài đầu tiên để nội dung xuất hiện ở đây.</div>@endforelse</div><div class="center"><a class="party-btn outline" href="{{ route('events') }}">Xem tất cả bài viết</a></div></section>

<x-service-videos :videos="$settings['service_videos']" />

<section class="party-section why-section">
    <div class="why-photo"><div class="photo-placeholder">🎊<span>Niềm vui của khách hàng<br>là điều quan trọng nhất</span></div></div>
    <div class="why-copy"><span class="eyebrow">VÌ SAO CHỌN CHÚNG TÔI?</span><h1>Dịch vụ linh hoạt cho từng dịp đặc biệt</h1><p>{{ $settings['tagline'] }}. Bạn chỉ cần xem các mẫu đã thực hiện, chọn dịch vụ quan tâm rồi gọi điện hoặc nhắn Facebook.</p><div class="benefit-list"><div><b>01</b><span><strong>Nhiều nhóm dịch vụ</strong><small>Trang trí, biểu diễn, ăn uống và âm nhạc.</small></span></div><div><b>02</b><span><strong>Xem hình ảnh thực tế</strong><small>Bài đăng từ admin hiển thị trực tiếp cho khách.</small></span></div><div><b>03</b><span><strong>Tư vấn trực tiếp</strong><small>Không cần tạo tài khoản hoặc đặt lịch online.</small></span></div></div></div>
</section>

<section class="contact-banner"><div><span class="text-red-500">BẠN ĐANG CHUẨN BỊ MỘT NGÀY VUI?</span><h2>Liên hệ để được tư vấn dịch vụ phù hợp</h2><p>Trao đổi trực tiếp qua điện thoại, Facebook hoặc fanpage để chọn dịch vụ phù hợp.</p></div><div class="contact-actions"><a href="tel:{{ preg_replace('/\s+/', '', $settings['phone']) }}">☎ {{ $settings['phone'] }}</a>@if($settings['facebook'])<a href="{{ $settings['facebook'] }}" target="_blank" rel="noopener">Facebook</a>@endif @if($settings['fanpage'])<a href="{{ $settings['fanpage'] }}" target="_blank" rel="noopener">Fanpage</a>@endif</div></section>
</div>
@endsection
