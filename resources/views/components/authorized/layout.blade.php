@props(['title'])
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3a7ab3">
    <title>{{ $title }} | {{ config('smartcity.name') }}</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}" rel="stylesheet">
    <link href="{{ asset('css/responsive.css') }}" rel="stylesheet">
</head>

<body class="auth-body">
    @if (session('error') && ! request()->routeIs('login'))
        <div class="auth-alert auth-alert-error auth-alert--floating" role="alert">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span class="auth-alert__message">{{ session('error') }}</span>
            <button type="button" class="auth-alert__close" data-auth-alert-close aria-label="Tutup notifikasi">&times;</button>
        </div>
    @endif

    {{ $slot }}

    <script src="{{ asset('js/validation.js') }}"></script>
    <script src="{{ asset('js/long-select.js') }}"></script>
    <script src="{{ asset('js/auth.js') }}"></script>
</body>

</html>
