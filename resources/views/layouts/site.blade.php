<!doctype html>
<html lang="vi">
<head>
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G-VCWMGXFYWP');
    const loadAnalytics = () => {
        if (document.querySelector('script[data-google-analytics]')) return;
        const script = document.createElement('script');
        script.async = true;
        script.dataset.googleAnalytics = '1';
        script.src = 'https://www.googletagmanager.com/gtag/js?id=G-VCWMGXFYWP';
        document.head.appendChild(script);
    };
    window.addEventListener('load', () => {
        if ('requestIdleCallback' in window) requestIdleCallback(loadAnalytics, {timeout: 2500});
        else setTimeout(loadAnalytics, 1500);
    }, {once: true});
    </script>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    @php
        $canonicalUrl = trim($__env->yieldContent("canonical", \App\Support\SeoUrl::asset(request()->getPathInfo())));
        $robotsDirective = ($settings["seo_indexing"] ?? true)
            ? trim($__env->yieldContent("robots", "index,follow,max-image-preview:large"))
            : "noindex,nofollow,noarchive";
    @endphp
    <title>@yield("title", $settings["brand_name"] ?? "Minh Triều Party")</title>
    <meta name="description" content="@yield("description", $settings["about"] ?? "")">
    <meta name="robots" content="{{ $robotsDirective }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:locale" content="vi_VN"><meta property="og:type" content="@yield("og_type", "website")"><meta property="og:site_name" content="{{ $settings["brand_name"] }}"><meta property="og:title" content="@yield("title", $settings["brand_name"])"><meta property="og:description" content="@yield("description", $settings["about"])"><meta property="og:url" content="{{ $canonicalUrl }}">
    @hasSection("og_image")<meta property="og:image" content="@yield("og_image")">@endif
    <meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="@yield("title", $settings["brand_name"])"><meta name="twitter:description" content="@yield("description", $settings["about"])">
    <script type="application/ld+json">{!! json_encode(["@context"=>"https://schema.org","@type"=>"LocalBusiness","@id"=>\App\Support\SeoUrl::route("home")."#business","name"=>$settings["brand_name"],"description"=>$settings["about"],"telephone"=>$settings["phone"],"address"=>["@type"=>"PostalAddress","streetAddress"=>$settings["address"],"addressCountry"=>"VN"],"url"=>\App\Support\SeoUrl::route("home"),"logo"=>\App\Support\SeoUrl::asset("images/minh-trieu-transparent.png"),"sameAs"=>array_values(array_filter([$settings["facebook"],$settings["fanpage"]]))], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
    <x-tailwind-head css="tailwind-site.css" />
    @stack('styles')
</head>
<body @class(['font-sans', 'antialiased', 'home-theme' => request()->routeIs('home')])>
<x-site-header :settings="$settings" :categories="$navigationCategories" />
@if(request()->routeIs('home'))
    <main>@yield('content')</main>
@else
    <div class="site-page-shell">
        <x-service-sidebar :categories="$sidebarCategories" />
        <main class="site-page-content">@yield('content')</main>
    </div>
@endif
@php($zaloUrl = filled($settings['zalo'] ?? null) ? $settings['zalo'] : 'https://zalo.me/'.preg_replace('/\D+/', '', $settings['phone']))
<div class="floating-contact"><a class="float-phone" href="tel:{{ preg_replace('/\s+/', '', $settings['phone']) }}" aria-label="Gọi điện">☎</a><a class="float-zalo" href="{{ $zaloUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Mở trang Zalo">Zalo</a>@if($settings['facebook'])<a class="float-facebook" href="{{ $settings['facebook'] }}" target="_blank" rel="noopener" aria-label="Facebook">f</a>@endif</div>
<footer class="party-footer"><div class="footer-grid"><div><a class="brand footer-brand" href="{{ route('home') }}" aria-label="{{ $settings['brand_name'] }}"><img class="footer-logo" src="{{ asset('images/minh-trieu-logo-web.webp') }}?v={{ filemtime(public_path('images/minh-trieu-logo-web.webp')) }}" alt="{{ $settings['brand_name'] }} - Party & Entertainment" width="512" height="512" loading="lazy" decoding="async"></a><p>{{ $settings['about'] }}</p></div><div><h3>Dịch vụ</h3>@forelse(($navigationCategories ?? collect()) as $footerCategory)<a href="{{ route('category', $footerCategory) }}">{{ $footerCategory->name }}</a>@empty<a href="{{ route('services') }}">Khám phá dịch vụ</a>@endforelse</div><div><h3>Liên hệ</h3><a href="tel:{{ preg_replace('/\s+/', '', $settings['phone']) }}">☎ {{ $settings['phone'] }}</a>@if($settings['facebook'])<a href="{{ $settings['facebook'] }}" target="_blank" rel="noopener">Facebook cá nhân</a>@endif @if($settings['fanpage'])<a href="{{ $settings['fanpage'] }}" target="_blank" rel="noopener">Fanpage</a>@endif<p>📍 {{ $settings['address'] }}</p></div></div><div class="footer-bottom">© {{ date('Y') }} {{ $settings['brand_name'] }} · Website giới thiệu dịch vụ và bài viết sự kiện.</div></footer>
</body>
</html>
