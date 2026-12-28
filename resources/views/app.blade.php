<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google-login" content="{{ \App\Http\Controllers\Auth\GoogleAuthController::enabled() ? '1' : '0' }}">
    <title>{{ $seo['title'] }}</title>
    @if ($seo['description'])
    <meta name="description" content="{{ $seo['description'] }}">
    @endif
    @unless ($seo['index'])
    <meta name="robots" content="noindex, follow">
    @endunless
    @if ($seo['canonical'])
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    @endif
    <meta property="og:type" content="{{ $seo['type'] }}">
    <meta property="og:site_name" content="{{ config('seo.site_name') }}">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:image" content="{{ $seo['image'] }}">
    <meta name="twitter:card" content="summary_large_image">
    @if (config('seo.google_verification'))
    <meta name="google-site-verification" content="{{ config('seo.google_verification') }}">
    @endif
    @foreach ($seo['json_ld'] as $ld)
    <script type="application/ld+json">{!! \App\Support\Seo\PageSeo::encodeJsonLd($ld) !!}</script>
    @endforeach
    @if ($logo = \App\Support\StaticImage::logo())
    <meta name="brand-logo" content="{{ $logo }}">
    <link rel="icon" href="{{ $logo }}">
    @else
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @endif
    <meta name="theme-color" content="#0a5a36">
    @vite(['resources/css/app.css', 'resources/js/main.ts'])
</head>

<body class="bg-paper text-ink antialiased">
    <div id="app"></div>
    <noscript>
        <h1>{{ $seo['heading'] }}</h1>
        <p>{{ $seo['description'] }}</p>
        @foreach ($seo['paragraphs'] as $text)
        <p>{{ $text }}</p>
        @endforeach
        @if ($seo['links'])
        <ul>
            @foreach ($seo['links'] as $link)
            <li><a href="{{ $link['url'] }}">{{ $link['text'] }}</a></li>
            @endforeach
        </ul>
        @endif
        <p>Bật JavaScript để xem đầy đủ và đặt hàng, hoặc gọi 0379 386 955.</p>
    </noscript>
</body>

</html>