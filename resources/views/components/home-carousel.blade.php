@props(['events'])

@if($events->isNotEmpty())
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/home-carousel.css') }}?v={{ filemtime(public_path('css/home-carousel.css')) }}">
    @endpush

    <section class="home-carousel" data-home-carousel role="region" aria-roledescription="băng chuyền" aria-label="Hình ảnh sự kiện nổi bật" tabindex="0">
        @php
            $photos = $events->map(fn ($event) => [
                'src' => Str::startsWith($event->thumbnail, 'thumbnails/') ? asset('storage/'.$event->thumbnail) : asset('uploads/thumbnails/'.$event->thumbnail),
                'alt' => $event->thumbnail_alt ?: $event->title,
                'href' => route('event', $event),
            ])->values();
        @endphp
        <div class="home-carousel-stage" data-banner-grid data-photo-count="{{ min(4, $photos->count()) }}">
            @foreach($photos->take(4) as $photo)
                <a class="home-banner-tile" href="{{ $photo['href'] }}" data-banner-tile>
                    <img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" width="1200" height="900" loading="eager" fetchpriority="{{ $loop->first ? 'high' : 'low' }}" decoding="async">
                </a>
            @endforeach
        </div>
        <script type="application/json" data-banner-photos>@json($photos)</script>

        @if($events->count() > 1)
            <div class="home-carousel-controls" data-carousel-controls hidden>
                <button class="home-carousel-arrow" type="button" data-carousel-previous aria-label="Ảnh trước"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
                <button class="home-carousel-arrow" type="button" data-carousel-next aria-label="Ảnh tiếp theo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
                <button class="home-carousel-pause" type="button" data-carousel-pause aria-label="Tạm dừng chuyển ảnh" aria-pressed="false"><span data-carousel-pause-icon aria-hidden="true">Ⅱ</span></button>
            </div>
        @endif
    </section>
    <script src="{{ asset('js/home-carousel.js') }}?v={{ filemtime(public_path('js/home-carousel.js')) }}" defer></script>
@endif
