<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        // The pages are rendered in the browser, so a crawler or a link
        // preview only ever sees what PHP printed here. Seo::forPage() builds
        // it from the controller's own `meta` prop plus Site Settings.
        $seo = \App\Support\Seo::forPage($page, request());
    @endphp

    {{-- No `inertia` attribute: Inertia's head manager removes every
         [inertia] element on mount when no page uses <Head>, which left the
         tab with no title at all. app.js keeps it current on SPA visits. --}}
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    @if ($seo['keywords'] !== '')
        <meta name="keywords" content="{{ $seo['keywords'] }}">
    @endif
    <meta name="robots" content="{{ $seo['robots'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta name="theme-color" content="#1A0E07">
    <meta name="format-detection" content="telephone=no">
    {{-- Ownership codes from SEO -> SEO & Analytics (Google, Bing, Yandex,
         Pinterest, Facebook). Only the ones filled in are printed. --}}
    @foreach ($seo['verification'] as $verifyName => $verifyCode)
        <meta name="{{ $verifyName }}" content="{{ $verifyCode }}">
    @endforeach

    @php
        $brandLogoPath = trim((string) \App\Models\Setting::val('brand_logo', ''));
        $brandIconUrl = $brandLogoPath !== '' ? asset('uploads/' . ltrim($brandLogoPath, '/')) : asset('assets/vizora-logo.jpg');
    @endphp
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ $brandIconUrl }}">
    <link rel="apple-touch-icon" href="{{ $brandIconUrl }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    {{-- Link previews: WhatsApp, Facebook and LinkedIn read these, X reads the
         twitter: pair below. --}}
    <meta property="og:type" content="{{ $seo['ogType'] }}">
    <meta property="og:site_name" content="{{ $seo['siteName'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:image" content="{{ $seo['image'] }}">
    @if ($seo['ogType'] !== 'product')
        {{-- The site share image is made at 1200x630; a product photo is
             whatever size it was uploaded at, so it is left unstated. --}}
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    <meta property="og:image:alt" content="{{ $seo['title'] }}">
    <meta property="og:locale" content="en_IN">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    <meta name="twitter:image" content="{{ $seo['image'] }}">
    @if ($seo['twitterSite'] !== '')
        <meta name="twitter:site" content="{{ $seo['twitterSite'] }}">
    @endif

    @foreach ($seo['jsonLd'] as $schema)
        {{-- JSON_HEX_TAG so no value can close this script element early. --}}
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach

    @php
        // Typography is admin-controlled (Site Settings -> Typography). Both the
        // stylesheet request and the :root override below come from the same two
        // settings, and fall back to the shipped defaults if a row is missing.
        $headingFont = \App\Models\Setting::val('font_heading', \App\Support\FontOptions::DEFAULT_HEADING);
        $bodyFont = \App\Models\Setting::val('font_body', \App\Support\FontOptions::DEFAULT_BODY);

        $fontsUrl = \App\Support\FontOptions::googleUrl($headingFont, $bodyFont);
        $headingStack = \App\Support\FontOptions::stack($headingFont, \App\Support\FontOptions::DEFAULT_HEADING);
        $bodyStack = \App\Support\FontOptions::stack($bodyFont);
    @endphp

    <!-- Google Fonts & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $fontsUrl }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    @vite(['resources/css/style.css', 'resources/js/app.js'])

    {{-- After @vite so these win over the :root defaults in style.css. Printed
         raw because a font stack carries quotes that {{ }} would entity-encode
         and break; the values are FontOptions constants, never user input. --}}
    <style>
        :root {
            --font-heading: {!! $headingStack !!};
            --font-main: {!! $bodyStack !!};
            --font-body: {!! $bodyStack !!};
        }
    </style>

    @inertiaHead

    @php
        $analytics = \App\Support\Seo::analytics();
    @endphp
    @if ($analytics['enabled'])
        @if ($analytics['gtmId'] !== '')
            <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
            new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
            j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
            'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
            })(window,document,'script','dataLayer',@json($analytics['gtmId']));</script>
        @endif

        @if ($analytics['ga4Id'] !== '')
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $analytics['ga4Id'] }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', @json($analytics['ga4Id']));
            </script>
        @endif

        @if ($analytics['metaPixelId'] !== '')
            <script>
                !function(f,b,e,v,n,t,s)
                {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                n.callMethod.apply(n,arguments):n.queue.push(arguments)};
                if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
                n.queue=[];t=b.createElement(e);t.async=!0;
                t.src=v;s=b.getElementsByTagName(e)[0];
                s.parentNode.insertBefore(t,s)}(window, document,'script',
                'https://connect.facebook.net/en_US/fbevents.js');
                fbq('init', @json($analytics['metaPixelId']));
                fbq('track', 'PageView');
            </script>
        @endif

        @if ($analytics['customHead'] !== '')
            {!! $analytics['customHead'] !!}
        @endif
    @endif
</head>
<body>
    @if ($analytics['enabled'])
        @if ($analytics['gtmId'] !== '')
            <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $analytics['gtmId'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        @endif
        @if ($analytics['metaPixelId'] !== '')
            <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $analytics['metaPixelId'] }}&ev=PageView&noscript=1" alt=""></noscript>
        @endif
        @if ($analytics['customBody'] !== '')
            {!! $analytics['customBody'] !!}
        @endif
    @endif
    @inertia
</body>
</html>
