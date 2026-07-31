@props(['title' => 'E-Rapot Guru'])
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Kuttab Baitul Izzah</title>

    {{-- PWA --}}
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#126745">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="E-Rapot Guru">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#f6f4ef] text-slate-800 antialiased"
      @auth data-pengguna="{{ auth()->id() }}" @endauth>

@isset($header)
    <header class="sticky top-0 z-20 bg-kuttab-700 text-white shadow-sm">
        <div class="mx-auto flex max-w-lg items-center gap-3 px-4 py-3">
            {{ $header }}
        </div>
    </header>
@endisset

@auth
    @include('mobile.partials.antrian')
@endauth

<main class="mx-auto max-w-lg px-4 pb-28 pt-4">
    @if (session('status'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="mb-4 flex items-start gap-2 rounded-xl border border-kuttab-200 bg-kuttab-50 px-4 py-3 text-sm text-kuttab-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{ $slot }}
</main>

@isset($nav)
    {{ $nav }}
@else
    @includeWhen(auth()->check(), 'mobile.partials.nav')
@endisset

</body>
</html>
