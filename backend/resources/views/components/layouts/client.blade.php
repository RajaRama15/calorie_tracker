@props([
    'title' => 'Beranda',
    'sectionLabel' => 'DASHBOARD',
    'activeTab' => 'dashboard',
    'apiToken' => '',
])

@php
    /** @var \App\Models\User|null $authUser */
    $authUser = auth()->user();

    $tabs = [
        [
            'key' => 'dashboard',
            'label' => 'Beranda',
            'icon' => 'dashboard',
            'href' => route('client.dashboard'),
        ],
        [
            'key' => 'search',
            'label' => 'Cari Makanan',
            'icon' => 'search',
            'href' => route('client.search'),
        ],
        [
            'key' => 'settings',
            'label' => 'Pengaturan',
            'icon' => 'settings',
            'href' => route('client.settings'),
        ],
    ];
@endphp

<!DOCTYPE html>
<html class="light" lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" name="viewport">
    <meta content="#10b981" name="theme-color">
    <meta content="yes" name="mobile-web-app-capable">
    <meta content="yes" name="apple-mobile-web-app-capable">
    <link href="/manifest.webmanifest" rel="manifest">
    <title>NutriCoach — {{ $title }}</title>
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
<body class="bg-surface-container-low/70 dark:bg-[#060b19] text-on-surface dark:text-[#f8fafc] antialiased min-h-screen transition-colors duration-200">
    <!-- Centered Mobile Viewport Shell -->
    <div class="w-full max-w-md mx-auto min-h-screen bg-surface dark:bg-[#0b1329] sm:border-x sm:border-outline-variant/30 dark:sm:border-white/10 sm:shadow-2xl flex flex-col relative">
        <!-- Fixed Mobile Top App Header -->
        <header class="sticky top-0 w-full z-40 bg-surface/90 dark:bg-[#0b1329]/90 backdrop-blur-xl border-b border-outline-variant/25 dark:border-white/5 pt-safe">
            <div class="h-15 px-4 flex items-center justify-between">
                <a class="flex items-center gap-2.5" href="{{ route('client.dashboard') }}">
                    <x-nutricoach-logo class="w-9 h-9 rounded-xl shrink-0 shadow-xs" />
                    <div class="flex flex-col">
                        <span class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold leading-tight">NutriCoach</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] font-semibold uppercase tracking-wider">{{ $sectionLabel }}</span>
                    </div>
                </a>

                <div class="flex items-center gap-2">
                    <button
                        aria-label="Ganti Tema Aplikasi"
                        class="w-9 h-9 rounded-full flex items-center justify-center bg-surface-container-low dark:bg-[#1e293b] text-on-surface-variant dark:text-[#94a3b8] hover:text-primary dark:hover:text-[#34d399] border border-outline-variant/30 dark:border-white/10 transition-colors cursor-pointer"
                        onclick="window.toggleNutriTheme()"
                        title="Ganti Tema Terang / Gelap"
                        type="button"
                    >
                        <span class="material-symbols-outlined text-[19px]" id="header-theme-icon">light_mode</span>
                    </button>

                    <a
                        aria-label="Profil dan Pengaturan"
                        class="rounded-full ring-2 ring-primary-container/30 hover:ring-primary-container transition-all"
                        href="{{ route('client.settings') }}"
                    >
                        <x-athlete-avatar :name="$authUser?->name ?? 'Atlet'" size="sm" />
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Scrollable Mobile Content -->
        <main class="flex-1 w-full px-4 pt-4 pb-24">
            @if (session('success'))
                <div class="mb-4 p-3.5 rounded-2xl bg-secondary-container/45 dark:bg-[#10b981]/20 border border-primary-container/30 dark:border-[#10b981]/30 text-on-primary-container dark:text-[#a7f3d0] flex items-center gap-2.5" role="status">
                    <span class="material-symbols-outlined material-symbols-filled text-primary dark:text-[#34d399] text-[19px]">check_circle</span>
                    <span class="font-body-sm text-body-sm font-semibold">{{ session('success') }}</span>
                </div>
            @endif

            {{ $slot }}
        </main>

        <!-- Fixed Mobile Bottom Navigation Bar -->
        <nav
            aria-label="Navigasi Utama Aplikasi Klien"
            class="fixed bottom-0 left-1/2 -translate-x-1/2 w-full max-w-md z-40 pb-safe bg-surface/95 dark:bg-[#0b1329]/95 backdrop-blur-xl border-t border-outline-variant/25 dark:border-white/10 shadow-[0_-2px_12px_rgba(0,0,0,0.05)]"
        >
            <div class="h-16 px-4 flex items-center justify-around">
                @foreach ($tabs as $tab)
                    @php
                        $isActive = $activeTab === $tab['key'];
                    @endphp
                    <a
                        @if ($isActive) aria-current="page" @endif
                        class="flex flex-col items-center justify-center min-w-[80px] h-12 px-3 rounded-xl transition-all duration-200 {{ $isActive ? 'text-primary dark:text-[#34d399] bg-secondary-container/35 dark:bg-[#10b981]/15 font-bold' : 'text-on-surface-variant dark:text-[#94a3b8] hover:text-primary dark:hover:text-[#34d399]' }}"
                        href="{{ $tab['href'] }}"
                    >
                        <span class="material-symbols-outlined text-[23px] {{ $isActive ? 'material-symbols-filled' : '' }}">{{ $tab['icon'] }}</span>
                        <span class="font-label-sm text-label-sm mt-0.5">{{ $tab['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>

        <!-- Global Floating Toast Notification -->
        <div
            class="fixed bottom-20 left-1/2 -translate-x-1/2 z-50 max-w-xs w-[90%] bg-inverse-surface dark:bg-[#f8fafc] text-inverse-on-surface dark:text-[#0f172a] px-4 py-3 rounded-2xl shadow-xl flex items-center gap-2.5 opacity-0 translate-y-4 pointer-events-none transition-all duration-250"
            id="nutri-toast"
            role="status"
        >
            <span class="material-symbols-outlined material-symbols-filled text-[19px] text-primary-fixed dark:text-[#059669] shrink-0" id="nutri-toast-icon">check_circle</span>
            <span class="font-label-md text-label-md font-semibold leading-snug" id="nutri-toast-msg">Tersimpan</span>
        </div>
    </div>

    <script>
        window.NUTRICOACH_API_TOKEN = @json($apiToken);

        window.syncThemeControls = function () {
            const isDark = document.documentElement.classList.contains('dark');
            const headerIcon = document.getElementById('header-theme-icon');
            if (headerIcon) {
                headerIcon.textContent = isDark ? 'dark_mode' : 'light_mode';
            }

            const pillLight = document.getElementById('pillLight');
            const pillDark = document.getElementById('pillDark');
            if (pillLight && pillDark) {
                if (isDark) {
                    pillDark.className = 'flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#10b981] text-white shadow-xs font-label-sm text-label-sm font-bold transition-all';
                    pillLight.className = 'flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[#94a3b8] font-label-sm text-label-sm font-semibold transition-all';
                } else {
                    pillLight.className = 'flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-lowest text-primary shadow-xs font-label-sm text-label-sm font-bold transition-all';
                    pillDark.className = 'flex items-center gap-1 px-2.5 py-0.5 rounded-full text-on-surface-variant font-label-sm text-label-sm font-semibold transition-all';
                }
            }
        };

        window.toggleNutriTheme = function (forceMode) {
            const htmlEl = document.documentElement;
            const nextDark = typeof forceMode === 'string'
                ? forceMode === 'dark'
                : !htmlEl.classList.contains('dark');

            htmlEl.classList.toggle('dark', nextDark);
            htmlEl.classList.toggle('light', !nextDark);
            localStorage.setItem('nutricoach_theme', nextDark ? 'dark' : 'light');
            window.syncThemeControls();
        };

        window.showNutriToast = function (message, isError = false) {
            const toast = document.getElementById('nutri-toast');
            const msgEl = document.getElementById('nutri-toast-msg');
            const iconEl = document.getElementById('nutri-toast-icon');
            if (!toast || !msgEl) return;

            msgEl.textContent = message;
            if (iconEl) {
                iconEl.textContent = isError ? 'error' : 'check_circle';
                iconEl.className = isError
                    ? 'material-symbols-outlined material-symbols-filled text-[19px] text-rose-400 shrink-0'
                    : 'material-symbols-outlined material-symbols-filled text-[19px] text-primary-fixed dark:text-[#059669] shrink-0';
            }

            toast.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none');
            toast.classList.add('opacity-100', 'translate-y-0');

            clearTimeout(window._nutriToastTimer);
            window._nutriToastTimer = setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none');
                toast.classList.remove('opacity-100', 'translate-y-0');
            }, 3000);
        };

        window.nutriCoachApi = async function (url, options = {}) {
            const headers = Object.assign({
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            }, options.headers || {});

            if (window.NUTRICOACH_API_TOKEN) {
                headers['Authorization'] = 'Bearer ' + window.NUTRICOACH_API_TOKEN;
            }

            const response = await fetch(url, Object.assign({}, options, { headers }));
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                let errMsg = payload.message || 'Terjadi kesalahan saat menghubungi server.';
                if (payload.errors) {
                    const firstKey = Object.keys(payload.errors)[0];
                    if (firstKey && payload.errors[firstKey][0]) {
                        errMsg = payload.errors[firstKey][0];
                    }
                }
                const error = new Error(errMsg);
                error.status = response.status;
                error.payload = payload;
                throw error;
            }

            return payload;
        };

        document.addEventListener('DOMContentLoaded', window.syncThemeControls);
    </script>
    @stack('scripts')
</body>
</html>
