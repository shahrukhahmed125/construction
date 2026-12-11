<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ \App\Models\Setting::get('general.company_name', 'Construction') }}</title>

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('od_theme');
                var defaultTheme = @json(\App\Models\Setting::get('general.theme_mode', 'system'));
                if (savedTheme === 'dark' || savedTheme === 'light') {
                    document.documentElement.setAttribute('data-bs-theme', savedTheme);
                } else if (defaultTheme === 'dark' || defaultTheme === 'light') {
                    document.documentElement.setAttribute('data-bs-theme', defaultTheme);
                } else if (defaultTheme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-bs-theme', 'dark');
                }
            } catch (e) {
                // Ignore storage errors
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ \App\Support\ThemeAssets::fontsUrl() }}" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/design-system.css') }}?v={{ filemtime(public_path('assets/css/design-system.css')) }}" rel="stylesheet">
    @php
        $odCfg = \App\Models\Setting::map();
        $odCss = static function (string $value, string $fallback): string {
            $value = trim($value);
            return preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([^)]*\))$/', $value) === 1 ? $value : $fallback;
        };
        $odPrimary = $odCss((string) ($odCfg['theme.primary_color'] ?? ''), '#4f46e5');
        $odSecondary = $odCss((string) ($odCfg['theme.secondary_color'] ?? ''), '#7c3aed');
        $odDarkPrimary = $odCss((string) ($odCfg['theme.dark_primary_color'] ?? ''), '#818cf8');
        $odDarkSecondary = $odCss((string) ($odCfg['theme.dark_secondary_color'] ?? ''), '#a78bfa');
        $odHex = static function (string $hex): array {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
                $hex = '#4f46e5';
            }
            $hex = ltrim($hex, '#');
            return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        };
        $odShade = static function (array $c, float $factor): string {
            return sprintf('#%02x%02x%02x', (int) round($c[0] * $factor), (int) round($c[1] * $factor), (int) round($c[2] * $factor));
        };
        $odTint = static function (array $c): string {
            return sprintf('#%02x%02x%02x', (int) round(255 - (255 - $c[0]) * 0.1), (int) round(255 - (255 - $c[1]) * 0.1), (int) round(255 - (255 - $c[2]) * 0.1));
        };
        [$odPr, $odPg, $odPb] = $odHex($odPrimary);
        [$odSr, $odSg, $odSb] = $odHex($odSecondary);
    @endphp
    <style>
        :root {
            --od-font-sans: {!! \App\Support\ThemeAssets::fontStack() !!};
            --od-primary: {{ $odPrimary }};
            --od-primary-hover: {{ $odShade([$odPr, $odPg, $odPb], 0.88) }};
            --od-primary-soft: {{ $odTint([$odPr, $odPg, $odPb]) }};
            --od-primary-rgb: {{ $odPr }}, {{ $odPg }}, {{ $odPb }};
            --od-secondary: {{ $odSecondary }};
            --od-secondary-soft: {{ $odTint([$odSr, $odSg, $odSb]) }};
        }
        [data-bs-theme="dark"] {
            --od-primary: {{ $odDarkPrimary }};
            --od-secondary: {{ $odDarkSecondary }};
        }
    </style>
    @if($odCfg['general.logo_path'] ?? null)
        <link rel="icon" href="{{ route('settings.asset', 'logo') }}">
    @endif
</head>
<body>
    @yield('content')

    <div id="odToastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
