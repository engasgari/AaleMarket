<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? View::yieldContent('title', config('app.name')) }}</title>
    <meta name="description" content="{{ $metaDescription ?? View::yieldContent('meta_description', 'آله مارکت — فروشگاه آنلاین تجهیزات الکترونیکی، شبکه، دوربین مداربسته و اتوماسیون صنعتی') }}">

    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif

    {{-- Self-hosted icons (avoid blocked/slow CDNs). Vazirmatn ships via Vite CSS. --}}
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">

    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
@php
    // routeIs() is variadic — passing an array never matches. Prefer getName().
    $routeName = request()->route()?->getName();
    $isCheckoutFlow = in_array($routeName, ['cart.index', 'checkout', 'payments.zarinpal.callback'], true)
        || ($routeName !== null && str_starts_with($routeName, 'payments.'))
        || request()->is('cart', 'checkout', 'payments/*');
@endphp
<body @class([
    'storefront-shell min-h-screen flex flex-col bg-surface text-ink',
    'storefront-shell--checkout' => $isCheckoutFlow,
])>
    @include('layouts.partials.header')

    <main class="storefront-main flex-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @include('layouts.partials.footer')
    {{-- Avoid mounting this Livewire component on checkout/payment pages (historically caused RootTagMissing 500). --}}
    @unless(in_array($routeName, ['checkout', 'payments.zarinpal.callback'], true))
        <livewire:mobile-bottom-nav wire:key="mobile-bottom-nav-{{ auth()->id() ?? 'guest' }}" />
    @endunless
    @include('layouts.partials.toast-stack')

    @livewireScripts
    @stack('scripts')
</body>
</html>
