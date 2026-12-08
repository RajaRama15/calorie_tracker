@props([
    'title' => 'Dasbor Pelatih',
    'breadcrumb' => 'Ringkasan & Daftar Atlet',
    'activeNav' => 'clients',
])

@php
    /** @var \App\Models\User|null $authUser */
    $authUser = auth()->user();
    $coachProfile = $authUser?->coachProfile;
    $coachSubtitle = $coachProfile?->certification ?: ($coachProfile?->gym_name ?: 'Pelatih NutriCoach');

    $navItems = [
        [
            'key' => 'clients',
            'label' => 'Ringkasan & Daftar Atlet',
            'icon' => 'groups',
            'href' => route('coach.clients.index'),
        ],
        [
            'key' => 'analytics',
            'label' => 'Analitik Time-Series',
            'icon' => 'monitoring',
            'href' => route('coach.analytics.index'),
        ],
        [
            'key' => 'settings',
            'label' => 'Atur Target & Profil Pelatih',
            'icon' => 'tune',
            'href' => route('coach.settings.edit'),
        ],
    ];
@endphp

<!DOCTYPE html>
<html class="light" lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>NutriCoach — {{ $title }}</title>
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-background text-on-surface antialiased min-h-screen flex">
    <!-- Mobile Drawer Backdrop -->
    <div
        class="fixed inset-0 bg-inverse-surface/40 backdrop-blur-xs z-40 hidden md:hidden"
        id="mobile-nav-backdrop"
        onclick="toggleMobileNav(false)"
    ></div>

    <!-- SideNavBar (Desktop Docked + Mobile Slide-Over) -->
    <aside
        class="fixed md:sticky top-0 left-0 h-screen w-64 bg-surface-container-low shrink-0 z-50 md:z-30 -translate-x-full md:translate-x-0 transition-transform duration-200 flex flex-col justify-between px-4 py-6 border-r border-outline-variant/25"
        id="coach-sidebar"
    >
        <div class="space-y-6">
            <!-- Brand Logo -->
            <div class="px-2 flex items-center justify-between">
                <a class="flex items-center gap-2.5" href="{{ route('coach.clients.index') }}">
                    <x-nutricoach-logo />
                    <span class="font-headline-md text-headline-md font-extrabold text-primary tracking-tight">NutriCoach</span>
                </a>
                <button
                    aria-label="Tutup navigasi"
                    class="md:hidden w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container"
                    onclick="toggleMobileNav(false)"
                    type="button"
                >
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Coach Profile Header -->
            <div class="flex items-center gap-3 px-3 py-3 rounded-xl bg-surface-container-lowest shadow-xs border border-outline-variant/30">
                <x-athlete-avatar :name="$authUser?->name ?? 'Coach'" size="md" />
                <div class="min-w-0">
                    <p class="font-label-lg text-label-lg text-on-surface truncate">{{ $authUser?->name }}</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant truncate">{{ $coachSubtitle }}</p>
                </div>
            </div>

            <!-- Navigation Tabs -->
            <nav aria-label="Navigasi Pelatih" class="space-y-1.5">
                @foreach ($navItems as $item)
                    @php
                        $isActive = $activeNav === $item['key'];
                    @endphp
                    <a
                        @if ($isActive) aria-current="page" @endif
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 active:scale-[0.98] {{ $isActive ? 'bg-surface-container-lowest shadow-xs text-primary font-bold border border-outline-variant/30' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}"
                        href="{{ $item['href'] }}"
                    >
                        <span class="material-symbols-outlined text-[20px] {{ $isActive ? 'material-symbols-filled' : '' }}">{{ $item['icon'] }}</span>
                        <span class="font-label-lg text-label-lg">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <!-- Footer Logout Action -->
        <div class="pt-4 border-t border-outline-variant/25">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-on-surface-variant hover:bg-error-container/50 hover:text-error active:scale-[0.98] transition-all duration-200 cursor-pointer"
                    type="submit"
                >
                    <span class="material-symbols-outlined text-[20px]">logout</span>
                    <span class="font-label-lg text-label-lg">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Shell -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Sticky TopNavBar -->
        <header class="flex justify-between items-center w-full px-6 py-3.5 sticky top-0 z-30 bg-surface-container-lowest/85 backdrop-blur-md border-b border-outline-variant/25">
            <div class="flex items-center gap-3">
                <button
                    aria-label="Buka navigasi"
                    class="md:hidden w-9 h-9 rounded-xl bg-surface-container-low flex items-center justify-center text-on-surface hover:bg-surface-container"
                    onclick="toggleMobileNav(true)"
                    type="button"
                >
                    <span class="material-symbols-outlined text-[20px]">menu</span>
                </button>
                <span class="md:hidden font-headline-md text-headline-md font-extrabold text-primary">NutriCoach</span>
                <div class="hidden md:flex items-center gap-2">
                    <span class="font-label-lg text-label-lg text-on-surface-variant">Dasbor Pelatih</span>
                    <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
                    <span class="font-label-lg text-label-lg text-primary font-bold">{{ $breadcrumb }}</span>
                </div>
            </div>

            @if ($coachProfile)
                <a
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-surface-container-low hover:bg-surface-container border border-outline-variant/30 transition-colors"
                    href="{{ route('coach.settings.edit') }}"
                    title="Kelola Kode Referral Pelatih"
                >
                    <span class="material-symbols-outlined text-primary text-[16px]">qr_code_2</span>
                    <span class="font-label-sm text-label-sm text-on-surface-variant hidden sm:inline">KODE REFERRAL:</span>
                    <span class="font-label-md text-label-md text-primary font-bold">{{ $coachProfile->referral_code }}</span>
                </a>
            @endif
        </header>

        <!-- Main Dashboard Canvas -->
        <main class="flex-1 p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-xl bg-secondary-container/45 border border-primary-container/30 text-on-primary-container flex items-center justify-between gap-3 card-elevation" role="status">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined material-symbols-filled text-primary text-[20px]">check_circle</span>
                        <span class="font-body-md text-body-md font-semibold">{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-error-container/70 border border-error/25 text-on-error-container flex items-start gap-2.5" role="alert">
                    <span class="material-symbols-outlined text-error text-[20px] shrink-0 mt-0.5">error</span>
                    <div class="space-y-1 font-body-sm text-body-sm">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <script>
        function toggleMobileNav(open) {
            const sidebar = document.getElementById('coach-sidebar');
            const backdrop = document.getElementById('mobile-nav-backdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
