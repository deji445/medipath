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
            .brand-splash__logo { display: block; width: min(88vw, 760px); height: auto;
                animation: brand-reveal 750ms cubic-bezier(.16, 1, .3, 1) both; }
            .brand-splash__line { width: min(44vw, 220px); height: 3px; margin: -1.5rem auto 0;
                border-radius: 3px; background: #05dfae; transform-origin: left;
                animation: brand-line 850ms 300ms cubic-bezier(.16, 1, .3, 1) both; }
            .brand-splash__skip { position: absolute; top: 1.5rem; right: 1.5rem;
                border: 1px solid #8db5ca; border-radius: 6px; padding: .5rem .85rem;
                background: transparent; color: white; font: inherit; cursor: pointer; }
            .brand-splash__skip:focus-visible { outline: 3px solid #05dfae; outline-offset: 3px; }
            @keyframes brand-reveal { from { opacity: 0; clip-path: inset(0 100% 0 0); }
                to { opacity: 1; clip-path: inset(0 0 0 0); } }
            @keyframes brand-line { from { transform: scaleX(0); opacity: .4; }
                to { transform: scaleX(1); opacity: 1; } }
            @media (prefers-reduced-motion: reduce) {
                .brand-splash__logo, .brand-splash__line { animation: none; }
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
            <button class="brand-splash__skip" type="button" onclick="window.dismissMediPathIntro?.()">Skip intro</button>
            <div>
                <img class="brand-splash__logo" src="/medipath-logo.jpg" alt="MediPath AI. Right Care. Faster." width="1080" height="553">
                <div class="brand-splash__line" aria-hidden="true"></div>
            </div>
        </div>
        <x-inertia::app />
        <script>
            (function () {
                let closing = false;
                window.dismissMediPathIntro = function () {
                    if (closing) return;
                    closing = true;
                    document.documentElement.classList.add('brand-splash-leaving');
                    try { sessionStorage.setItem('medipath-intro-seen', '1'); } catch (_) {}
                    setTimeout(function () {
                        document.documentElement.classList.remove('brand-splash-pending', 'brand-splash-leaving');
                    }, 280);
                };
                if (document.documentElement.classList.contains('brand-splash-pending')) {
                    setTimeout(window.dismissMediPathIntro, 1450);
                }
            })();
        </script>
    </body>
</html>
