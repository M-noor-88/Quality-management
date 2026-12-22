<!DOCTYPE html>
<html lang="en" dir="ltr" class="h-full">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />

        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <link rel="alternate icon" href="/favicon.ico" />

        <title inertia>{{ config('app.name', 'QMS') }}</title>

        {{--
            Stamp the chosen palette before first paint. This must stay inline and in <head>:
            applying it from the bundle would render one frame in the default palette first,
            which reads as a flash of the wrong brand. `qms` is the fallback.

            The mockups put `data-palette` on <body>; it goes on <html> here so the
            atmospheric body::before/::after layers inherit it, and so this can run before
            <body> exists.
        --}}
        <script>
            (function () {
                var palette = 'qms';
                try {
                    palette = localStorage.getItem('qms-palette') || palette;
                } catch (e) {
                    /* storage blocked (private mode) — fall back to the default */
                }
                document.documentElement.dataset.palette = palette;
            })();
        </script>

        @viteReactRefresh
        @vite(['resources/js/app.tsx'])
        @inertiaHead
    </head>
    {{-- `design-system.css` styles html/body directly; `.app` lifts content above the fixed
         atmospheric layers painted by body::before / body::after. --}}
    <body class="h-full antialiased">
        <div class="app">@inertia</div>
    </body>
</html>
