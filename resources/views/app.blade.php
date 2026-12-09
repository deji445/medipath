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
                if (!location.pathname.startsWith('/emergency')) {
                    document.documentElement.classList.add('brand-splash-pending');
                }
            } catch (_) { /* Keep the page accessible if the browser blocks this script. */ }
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
            .brand-splash__art { display: flex; align-items: center; justify-content: center; gap: clamp(14px, 3vw, 32px);
                width: min(88vw, 760px); }
            .brand-splash__mark { display: block; width: clamp(112px, 22vw, 190px); height: auto; flex: none; }
            .brand-splash__wordmark { display: grid; gap: 8px; min-width: 0; }
            .brand-splash__name { font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                font-size: clamp(2.4rem, 7vw, 5.5rem); font-weight: 700; line-height: 1;
                letter-spacing: -0.035em; white-space: nowrap; }
            .brand-splash__tagline { font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                font-size: clamp(0.95rem, 2.3vw, 1.65rem); letter-spacing: 0.13em; white-space: nowrap; }
            .brand-splash__pulse { stroke-dasharray: 400; stroke-dashoffset: 400; opacity: 0;
                filter: drop-shadow(0 0 5px #7cecff); }
            .brand-splash__heart { transform-origin: 180px 130px; }
            html.brand-splash-playing .brand-splash__pulse { animation: brand-pulse 1500ms ease-in-out 2; }
            html.brand-splash-playing .brand-splash__heart { animation: brand-heart-beat 1500ms ease-in-out 2; }
            @keyframes brand-pulse {
                0% { stroke-dashoffset: 400; opacity: 0; }
                8% { opacity: 1; }
                30% { stroke-dashoffset: 0; opacity: 1; }
                55%, 100% { stroke-dashoffset: 0; opacity: 0; }
            }
            @keyframes brand-heart-beat {
                0%, 62%, 100% { transform: scale(1); }
                67% { transform: scale(1.055); }
                72% { transform: scale(1); }
                78% { transform: scale(1.025); }
                84% { transform: scale(1); }
            }
            @media (prefers-reduced-motion: reduce) {
                .brand-splash__pulse, .brand-splash__heart { animation: none; }
                .brand-splash__pulse { stroke-dashoffset: 0; opacity: 1; }
                html.brand-splash-pending .brand-splash { transition: none; }
            }
            @media (max-width: 480px) {
                .brand-splash__art { gap: 12px; }
                .brand-splash__mark { width: 94px; }
                .brand-splash__name { font-size: 2.25rem; }
                .brand-splash__tagline { font-size: 0.88rem; letter-spacing: 0.05em; }
            }
        </style>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <div class="brand-splash" aria-label="MediPath opening screen">
            <div class="brand-splash__art">
                <svg class="brand-splash__mark" viewBox="0 0 360 340" aria-hidden="true" focusable="false">
                    <path class="brand-splash__heart" d="M180 76C156 48 126 23 86 26 47 29 18 65 20 107c2 48 45 87 96 128M180 76c24-28 54-53 94-50 39 3 68 39 66 81-2 48-45 87-96 128" fill="none" stroke="#058ff3" stroke-width="24" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M89 145h41l19-35 22 67 25-77 16 45h61" fill="none" stroke="#00a9fb" stroke-width="15" stroke-linecap="round" stroke-linejoin="round" />
                    <path class="brand-splash__pulse" d="M89 145h41l19-35 22 67 25-77 16 45h61" pathLength="400" fill="none" stroke="#8bedff" stroke-width="16" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M180 196c-31 0-52 23-52 52 0 28 52 83 52 83s52-55 52-83c0-29-21-52-52-52Z" fill="#05dfae" />
                    <circle cx="180" cy="248" r="20" fill="#00122d" />
                </svg>
                <div class="brand-splash__wordmark" aria-label="MediPath. Right Care. Faster.">
                    <span class="brand-splash__name">MediPath</span>
                    <span class="brand-splash__tagline">Right Care. Faster.</span>
                </div>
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
                    setTimeout(function () {
                        document.documentElement.classList.remove('brand-splash-pending', 'brand-splash-playing', 'brand-splash-leaving');
                    }, 280);
                }
                if (document.documentElement.classList.contains('brand-splash-pending')) {
                    requestAnimationFrame(function () {
                        requestAnimationFrame(function () {
                            document.documentElement.classList.add('brand-splash-playing');
                            setTimeout(dismiss, matchMedia('(prefers-reduced-motion: reduce)').matches ? 2200 : 3400);
                        });
                    });
                }
            })();
        </script>
    </body>
</html>
