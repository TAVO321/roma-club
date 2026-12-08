<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-festivity="none">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" type="image/png" href="/favicon.png" />

        @php
            $storageUrl = config('filesystems.disks.public.url');
            $appHost = parse_url(config('app.url', 'http://localhost'), PHP_URL_HOST);
            $storageHost = $storageUrl ? parse_url($storageUrl, PHP_URL_HOST) : null;
        @endphp
        @if ($storageHost && $storageHost !== $appHost)
            <link rel="preconnect" href="{{ $storageUrl }}" crossorigin>
            <link rel="dns-prefetch" href="{{ $storageUrl }}" />
        @endif

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
