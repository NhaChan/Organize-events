@props(['videos', 'management' => false])
@if(count($videos))
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/service-videos.css') }}?v={{ filemtime(public_path('css/service-videos.css')) }}">
    @endpush
    <section class="party-section service-videos-section" aria-labelledby="service-videos-heading" data-service-videos>
        <div class="section-heading"><span>VIDEO DỊCH VỤ</span><h2 id="service-videos-heading">Các dịch vụ biểu diễn</h2></div>
        <div class="service-video-grid">
            @foreach($videos as $item)
                <div class="service-video-entry">
                <button class="service-video-card" type="button" data-service-video-src="{{ asset('storage/'.$item['path']) }}" data-service-video-title="{{ $item['title'] }}" data-service-video-poster="{{ filled($item['poster']) ? asset('storage/'.$item['poster']) : '' }}" aria-label="Xem video: {{ $item['title'] }}" aria-haspopup="dialog">
                    <span class="service-video-cover">
                        @if(filled($item['poster']))<img src="{{ asset('storage/'.$item['poster']) }}" alt="{{ $item['title'] }}" width="960" height="540" loading="lazy" decoding="async">@endif
                        <span class="service-video-play" aria-hidden="true">▶</span>
                    </span>
                    <span class="service-video-title">{{ $item['title'] }}</span>
                </button>
                @if($management)
                    <form class="service-video-delete" method="post" action="{{ route('admin.videos.destroy', $item['id']) }}" data-confirm="Xóa video này khỏi trang chủ?" data-confirm-title="Xóa video biểu diễn">
                        @csrf @method('delete')<button class="btn-reset-filter" type="submit">Xóa video</button>
                    </form>
                @endif
                </div>
            @endforeach
        </div>
        <dialog class="service-video-modal" data-service-video-modal aria-label="Xem video biểu diễn">
            <div class="service-video-dialog-content">
                <button type="button" class="service-video-close" data-service-video-close aria-label="Đóng video" autofocus>×</button>
                <video data-service-video-player controls playsinline preload="none" aria-label="Video dịch vụ biểu diễn"></video>
                <p class="service-video-error" data-service-video-error role="status" hidden>Không phát được video. Vui lòng thử lại hoặc kiểm tra kết nối.</p>
            </div>
        </dialog>
    </section>
    <script src="{{ asset('js/service-videos.js') }}?v={{ filemtime(public_path('js/service-videos.js')) }}" defer></script>
@endif
