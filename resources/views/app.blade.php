<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>
        <script>
            try {
                if (!sessionStorage.getItem('medipath-intro-seen')
                    && !location.pathname.startsWith('/emergency')
                    && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.documentElement.classList.add('brand-splash-pending');
                }
            } catch (_) { /* Storage may be unavailable; keep the page accessible. */ }
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <style>
            .brand-splash { display: none; }
            html.brand-splash-pending { overflow: hidden; }
            html.brand-splash-pending .brand-splash {
                position: fixed; inset: 0; z-index: 9999; display: grid;
                place-items: center; background: #020e28; color: white;
                opacity: 1; transition: opacity 280ms ease;
            }
            html.brand-splash-leaving .brand-splash { opacity: 0; pointer-events: none; }
            .brand-splash__art { position: relative; width: min(88vw, 760px); }
            .brand-splash__logo { display: block; width: 100%; height: auto; }
            .brand-splash__pulse { position: absolute; inset: 0; width: 100%; height: 100%;
                overflow: visible; pointer-events: none; }
            .brand-splash__pulse path { stroke-dasharray: 400; stroke-dashoffset: 400;
                filter: drop-shadow(0 0 5px #7cecff);
                animation: brand-heartbeat 900ms ease-in-out 2; }
            @keyframes brand-heartbeat {
                0% { stroke-dashoffset: 400; opacity: 0; }
                13% { opacity: 1; }
                52% { stroke-dashoffset: 0; opacity: 1; }
                78%, 100% { stroke-dashoffset: 0; opacity: 0; }
            }
            @media (prefers-reduced-motion: reduce) {
                .brand-splash__pulse path { animation: none; }
                html.brand-splash-pending .brand-splash { transition: none; }
            }
        </style>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <div class="brand-splash" aria-label="MediPath AI opening screen">
            <div class="brand-splash__art">
                <img class="brand-splash__logo" src="/medipath-logo.jpg" alt="MediPath AI. Right Care. Faster." width="1080" height="553">
                <svg class="brand-splash__pulse" viewBox="0 0 1080 553" aria-hidden="true" focusable="false">
                    <path d="M140 237h41l20-37 20 69 32-81 17 49h68" pathLength="400" fill="none" stroke="#8bedff" stroke-width="8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
        </div>
        <x-inertia::app />
        <script>
            (function () {
                let closing = false;
                function dismiss() {
                    if (closing) return;
                    closing = true;
                    document.documentElement.classList.add('brand-splash-leaving');
                    try { sessionStorage.setItem('medipath-intro-seen', '1'); } catch (_) {}
                    setTimeout(function () {
                        document.documentElement.classList.remove('brand-splash-pending', 'brand-splash-leaving');
                    }, 280);
                }
                if (document.documentElement.classList.contains('brand-splash-pending')) {
                    setTimeout(dismiss, 1900);
                }
            })();
        </script>
    </body>
</html>
