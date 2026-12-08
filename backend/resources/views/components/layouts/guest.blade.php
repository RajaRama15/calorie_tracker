@props(['title' => 'Masuk ke NutriCoach'])

<!DOCTYPE html>
<html class="light" lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0, viewport-fit=cover" name="viewport">
    <meta content="#10b981" name="theme-color">
    <link href="/manifest.webmanifest" rel="manifest">
    <title>{{ $title }} — NutriCoach</title>
    <script>
        (function () {
            const saved = localStorage.getItem('nutricoach_theme');
            if (saved === 'dark') {
                document.documentElement.classList.remove('light');
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface dark:bg-[#0b1329] text-on-surface dark:text-[#f8fafc] antialiased min-h-screen flex flex-col justify-center py-8 px-4 pt-safe pb-safe transition-colors duration-200">
    <div class="relative w-full max-w-md mx-auto">
        <!-- Ambient Top Glow -->
        <div class="pointer-events-none absolute -top-10 left-1/2 -translate-x-1/2 w-64 h-32 bg-primary-container/15 rounded-full blur-3xl"></div>

        <!-- Floating Theme Switcher -->
        <div class="flex justify-end mb-2 relative z-20">
            <button
                aria-label="Ganti Tema Terang atau Gelap"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-container-lowest dark:bg-[#1e293b] border border-outline-variant/40 dark:border-white/10 text-on-surface-variant dark:text-[#94a3b8] font-label-sm text-label-sm shadow-xs cursor-pointer"
                onclick="const d=document.documentElement.classList.toggle('dark');document.documentElement.classList.toggle('light',!d);localStorage.setItem('nutricoach_theme',d?'dark':'light');document.getElementById('guest-theme-icon').textContent=d?'dark_mode':'light_mode';document.getElementById('guest-theme-label').textContent=d?'Gelap':'Terang';"
                type="button"
            >
                <span class="material-symbols-outlined text-[15px] text-primary dark:text-[#34d399]" id="guest-theme-icon">light_mode</span>
                <span id="guest-theme-label">Tema</span>
            </button>
        </div>

        {{ $slot }}
    </div>
    <script>
        (function () {
            const isDark = document.documentElement.classList.contains('dark');
            const icon = document.getElementById('guest-theme-icon');
            const label = document.getElementById('guest-theme-label');
            if (icon) icon.textContent = isDark ? 'dark_mode' : 'light_mode';
            if (label) label.textContent = isDark ? 'Gelap' : 'Terang';
        })();
    </script>
</body>
</html>
