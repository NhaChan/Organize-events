@props(['banners'])
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home-carousel.css') }}?v={{ filemtime(public_path('css/home-carousel.css')) }}">
@endpush
@php
    $photos = $banners->map(fn ($banner) => ['src' => asset('storage/'.$banner['path']), 'alt' => $banner['alt'], 'href' => null])->values();
@endphp
<section class="home-carousel home-uploaded-banners" data-home-carousel role="region" aria-roledescription="băng chuyền" aria-label="Banner trang chủ" tabindex="0">
    <div class="home-carousel-stage">
        <div class="home-banner-tile" data-banner-tile><img src="{{ $photos->first()['src'] }}" alt="{{ $photos->first()['alt'] }}" fetchpriority="high" decoding="async"></div>
    </div>
    <script type="application/json" data-banner-photos>@json($photos)</script>
    @if($photos->count() > 1)
        <div class="home-carousel-controls" data-carousel-controls hidden>
            <button class="home-carousel-arrow" type="button" data-carousel-previous aria-label="Banner trước"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
            <button class="home-carousel-arrow" type="button" data-carousel-next aria-label="Banner tiếp theo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
            <button class="home-carousel-pause" type="button" data-carousel-pause aria-label="Tạm dừng chuyển ảnh" aria-pressed="false"><span data-carousel-pause-icon aria-hidden="true">Ⅱ</span></button>
        </div>
    @endif
</section>
<script src="{{ asset('js/home-carousel.js') }}?v={{ filemtime(public_path('js/home-carousel.js')) }}" defer></script>
