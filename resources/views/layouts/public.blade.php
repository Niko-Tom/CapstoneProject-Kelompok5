<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CV Prasty Mandiri — Konveksi & Manufaktur Garment B2B')</title>
    <meta name="description" content="@yield('meta_description', $company['description'] ?? 'Mitra manufaktur seragam kerja, kemeja korporat, wearpack K3, dan bordir komputer terstandarisasi di Kulon Progo, D.I. Yogyakarta.')">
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
