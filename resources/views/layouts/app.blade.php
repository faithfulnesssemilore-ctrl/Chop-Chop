<!DOCTYPE html>
<html lang="en-NG">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="Chop Chop Naija">
    <meta name="description" content="Explore Nigerian favourites and familiar global dishes at Chop Chop Naija.">
    <meta name="theme-color" content="#174c3c">
    <title>@yield('title', 'Chop Chop Naija | Food, your way')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Playfair+Display:wght@400;600;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/aos.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/swiper-bundle.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/storefront.css') }}?v={{ md5_file(public_path('assets/css/storefront.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="app-shell">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    @include('partials.navbar')
    @include('partials.alerts')
    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>
    @include('partials.footer')
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/aos.js') }}"></script>
    <script src="{{ asset('assets/js/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
    @stack('scripts')
    <script>
        window.Tawk_API = window.Tawk_API || {};
        window.Tawk_LoadStart = new Date();
        (function () {
            var firstScript = document.getElementsByTagName('script')[0];
            var tawkScript = document.createElement('script');
            tawkScript.async = true;
            tawkScript.src = 'https://embed.tawk.to/6b157787d2ebeb3cff0294b5/1k95tlqvs';
            tawkScript.charset = 'UTF-8';
            tawkScript.setAttribute('crossorigin', '*');
            firstScript.parentNode.insertBefore(tawkScript, firstScript);
        })();
    </script>
</body>
</html>