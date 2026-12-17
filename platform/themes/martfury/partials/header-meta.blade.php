<!DOCTYPE html>
<html {!! Theme::htmlAttributes() !!}>
<head><meta charset="utf-8">
    
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    {{-- viewport-fit=cover makes env(safe-area-inset-*) work, so the bottom tab bar clears the phone's gesture bar. --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    {{-- Installable app (PWA): see public/manifest.webmanifest, public/sw.js and partials/pwa.blade.php --}}
    <link rel="manifest" href="{{ url('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0e0e0e">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="AlphaStarEcom">
    <link rel="apple-touch-icon" href="{{ url('pwa/apple-touch-icon.png') }}">
    <style>
        @supports (padding: env(safe-area-inset-left)) {
            body { padding-left: env(safe-area-inset-left); padding-right: env(safe-area-inset-right); }
        }
    </style>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- AlphaStar type: EB Garamond for headings, Plus Jakarta Sans for everything else. --}}
    {!! BaseHelper::googleFonts('https://fonts.googleapis.com/css2?family=EB+Garamond:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap') !!}

    {{-- The AlphaStar palette is fixed (tokens in public/themes/martfury/css/alphastar.css): these replace the Theme Options colour pickers. --}}
    <style>
        :root {
            --color-1st: var(--as-gold);
            --primary-color: var(--as-gold);
            --color-2nd: var(--as-chrome);
            --secondary-color: var(--as-chrome);
            --primary-font: var(--as-font-sans);
            --button-text-color: var(--as-ink);
            --header-text-color: var(--as-chrome-text);
            --header-button-background-color: var(--as-gold);
            --header-button-text-color: var(--as-ink);
            --header-text-hover-color: var(--as-gold);
            --header-text-accent-color: var(--as-gold);
            --header-diliver-border-color: var(--as-chrome-line);
            --footer-background-color: var(--as-chrome);
            --footer-text-color: var(--as-chrome-muted);
            --footer-text-link-color: var(--as-chrome-text);
            --footer-text-link-hover-color: var(--as-gold);
            --footer-border-color: var(--as-chrome-line);
            --footer-heading-color: var(--as-chrome-text);
        }
    </style>

    @php
        Theme::asset()->remove('language-css');
        Theme::asset()->container('footer')->remove('language-public-js');
        Theme::asset()->container('footer')->remove('simple-slider-owl-carousel-css');
        Theme::asset()->container('footer')->remove('simple-slider-owl-carousel-js');
        Theme::asset()->container('footer')->remove('simple-slider-css');
        Theme::asset()->container('footer')->remove('simple-slider-js');
    @endphp

    {!! Theme::header() !!}
    <link rel="stylesheet" href="{{ asset('themes/martfury/css/alphastar.css') }}?v={{ @filemtime(public_path('themes/martfury/css/alphastar.css')) }}">

    {!! Theme::partial('page-loader') !!}
</head>