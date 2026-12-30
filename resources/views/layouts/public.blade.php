<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('title')@yield('title')@else{{ $title ?? 'CV Prasty Mandiri — Konveksi & Manufaktur Garment B2B' }}@endif</title>
    <meta name="description" content="@hasSection('meta_description')@yield('meta_description')@else{{ $metaDescription ?? ($company['description'] ?? 'Mitra manufaktur seragam kerja, kemeja korporat, wearpack K3, dan bordir komputer terstandarisasi di Kulon Progo, D.I. Yogyakarta.') }}@endif">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/public.css') }}">
    @stack('styles')
</head>
<body class="pub-body">
    @include('public.partials.navbar')

    <main class="pub-main">
        @yield('content')
    </main>

    @include('public.partials.footer', ['footerVariant' => $footerVariant ?? 'light'])

    <script src="{{ asset('js/public.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
