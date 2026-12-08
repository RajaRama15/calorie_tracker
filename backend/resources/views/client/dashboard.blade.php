<x-layouts.client :apiToken="$apiToken" activeTab="dashboard" sectionLabel="DASHBOARD" title="Beranda Harian">
    @php
        $coaching = $summary['coaching_status'];
        $target = $summary['target'];
        $consumed = $summary['consumed'];
        $remaining = $summary['remaining'];
        $adherence = $summary['adherence'];
        $mealsByTime = $summary['meals_by_time'];

        $firstName = explode(' ', trim($user->name))[0] ?: $user->name;

        $consumedCal = (float) $consumed['calories'];
        $targetCal = (int) ($target['daily_calories'] ?? 0);
        $remainingCal = (float) ($remaining['calories'] ?? 0);
        $calPct = $targetCal > 0 ? round(($consumedCal / $targetCal) * 100) : 0;
        $isOverCal = $targetCal > 0 && $consumedCal > ($targetCal * 1.05);

        // SVG circle r=48 -> circumference = 2 * pi * 48 = 301.59
        $circumference = 301.6;
        $clampedRatio = min(1.0, max(0.0, $targetCal > 0 ? ($consumedCal / $targetCal) : 0.0));
        $dashOffset = round($circumference * (1.0 - $clampedRatio), 1);

        $consumedProt = (float) $consumed['protein_g'];
        $targetProt = (float) ($target['protein_g'] ?? 0);
        $protPct = $targetProt > 0 ? round(($consumedProt / $targetProt) * 100) : 0;

        $consumedCarbs = (float) $consumed['carbs_g'];
        $targetCarbs = (float) ($target['carbs_g'] ?? 0);
        $carbsPct = $targetCarbs > 0 ? round(($consumedCarbs / $targetCarbs) * 100) : 0;

        $consumedFat = (float) $consumed['fat_g'];
        $targetFat = (float) ($target['fat_g'] ?? 0);
        $fatPct = $targetFat > 0 ? round(($consumedFat / $targetFat) * 100) : 0;

        $mealSlots = [
            'breakfast' => ['label' => 'Sarapan', 'time_hint' => '07:45 WIB', 'icon' => 'wb_twilight', 'pos' => '32%'],
            'lunch' => ['label' => 'Makan Siang', 'time_hint' => '12:30 WIB', 'icon' => 'light_mode', 'pos' => '52%'],
            'dinner' => ['label' => 'Makan Malam', 'time_hint' => '19:30 WIB', 'icon' => 'dark_mode', 'pos' => '81%'],
            'snack' => ['label' => 'Camilan', 'time_hint' => '16:00 WIB', 'icon' => 'cookie', 'pos' => '67%'],
        ];

        $allLogs = collect($mealsByTime)->flatten(1);
        $loggedSlotsCount = collect(['breakfast', 'lunch', 'dinner'])
            ->filter(fn (string $slot): bool => count($mealsByTime[$slot] ?? []) > 0)
            ->count();

        $nowMinutes = ((int) now()->format('H') * 60) + (int) now()->format('i');
        $nowTimelinePct = min(98, max(2, round(($nowMinutes / 1440) * 100, 1)));

        $goalLabels = [
            'cutting' => 'Cutting',
            'maintenance' => 'Maintenance',
            'bulking' => 'Bulking',
        ];
    @endphp

    <div class="flex flex-col space-y-5">
        <!-- 1) Coach Status Pill & Direct Light/Dark Theme Switcher -->
        <div class="flex items-center justify-between gap-2">
            @if ($coaching['has_active_coach'] && $coaching['coach'])
                <a
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container/45 dark:bg-[#10b981]/15 text-on-secondary-container dark:text-[#34d399] border border-primary-container/20 dark:border-[#10b981]/25 max-w-[62%]"
                    href="{{ route('client.settings') }}"
                >
                    <span class="w-2 h-2 rounded-full bg-primary dark:bg-[#10b981] animate-pulse shrink-0"></span>
                    <span class="font-label-sm text-label-sm font-bold tracking-wider uppercase truncate">
                        Pelatih: {{ $coaching['coach']['name'] }} [Aktif]
                    </span>
                </a>
            @elseif ($coaching['is_linked'] && ! $coaching['coach_is_active'])
                <a
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-tertiary-fixed dark:bg-amber-950/60 text-on-tertiary-fixed-variant dark:text-amber-300 border border-tertiary/20 max-w-[62%]"
                    href="{{ route('client.settings') }}"
                >
                    <span class="w-2 h-2 rounded-full bg-tertiary-container shrink-0"></span>
                    <span class="font-label-sm text-label-sm font-bold tracking-wider uppercase truncate">
                        Pelatih Non-Aktif
                    </span>
                </a>
            @else
                <a
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-high dark:bg-[#1e293b] text-on-surface-variant dark:text-[#94a3b8] border border-outline-variant/30 dark:border-white/10"
                    href="{{ route('client.settings') }}"
                >
                    <span class="material-symbols-outlined text-[13px] text-primary dark:text-[#34d399]">person</span>
                    <span class="font-label-sm text-label-sm font-bold tracking-wider uppercase">Mode Mandiri</span>
                </a>
            @endif

            <!-- Direct Theme Switcher Pill (Terang / Gelap) -->
            <button
                aria-label="Ganti Tema Terang atau Gelap"
                class="inline-flex items-center gap-1 bg-surface-container-high dark:bg-[#1e293b] p-1 rounded-full shadow-xs border border-outline-variant/30 dark:border-white/5 active:scale-95 transition-transform shrink-0 cursor-pointer"
                onclick="window.toggleNutriTheme()"
                type="button"
            >
                <span class="flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-lowest text-primary shadow-xs font-label-sm text-label-sm font-bold transition-all" id="pillLight">
                    <span class="material-symbols-outlined text-[13px]">light_mode</span>
                    Terang
                </span>
                <span class="flex items-center gap-1 px-2.5 py-0.5 rounded-full text-on-surface-variant font-label-sm text-label-sm font-semibold transition-all" id="pillDark">
                    <span class="material-symbols-outlined text-[13px]">dark_mode</span>
                    Gelap
                </span>
            </button>
        </div>

        <!-- Greeting & Date Navigator -->
        <div class="flex items-center justify-between bg-surface-container-lowest dark:bg-[#1e293b] px-4 py-3 rounded-2xl border border-outline-variant/30 dark:border-white/5 shadow-xs">
            <div>
                <p class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Halo, {{ $firstName }}!</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8]">
                    {{ $selectedDate->isToday() ? 'Hari Ini • ' : '' }}{{ $selectedDate->locale('id')->translatedFormat('l, d M Y') }}
                </p>
            </div>
            <div class="inline-flex items-center gap-1">
                <a
                    aria-label="Hari sebelumnya"
                    class="w-8 h-8 rounded-lg bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8]"
                    href="{{ route('client.dashboard', ['date' => $prevDate]) }}"
                >
                    <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                </a>
                @if (! $selectedDate->isToday())
                    <a
                        class="px-2.5 py-1 rounded-lg bg-primary-container/15 text-primary dark:text-[#34d399] font-label-sm text-label-sm font-bold"
                        href="{{ route('client.dashboard') }}"
                    >
                        Hari Ini
                    </a>
                @endif
                <a
                    aria-label="Hari berikutnya"
                    class="w-8 h-8 rounded-lg bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8]"
                    href="{{ route('client.dashboard', ['date' => $nextDate]) }}"
                >
                    <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                </a>
            </div>
        </div>

        <!-- 2) Coach Quick Insight Widget (Catatan Pelatih dari Dasbor Web) -->
        @if (! empty($summary['coach_note']))
            <div class="relative overflow-hidden rounded-2xl p-4 shadow-xs bg-surface-container-lowest dark:bg-[#1e293b] border border-primary-container/35 dark:border-[#10b981]/25">
                <div class="flex items-start gap-3">
                    <div class="relative shrink-0">
                        <x-athlete-avatar :name="$coaching['coach']['name'] ?? 'Coach'" size="md" />
                        <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-primary-container border-2 border-white dark:border-[#1e293b]"></span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-label-md text-label-md text-on-surface dark:text-white font-bold truncate">
                                Catatan {{ $coaching['coach']['name'] ?? 'Pelatih' }}
                            </p>
                            @if ($clientProfile->coach_note_updated_at)
                                <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] shrink-0">
                                    {{ $clientProfile->coach_note_updated_at->locale('id')->diffForHumans() }}
                                </span>
                            @endif
                        </div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#cbd5e1] mt-1 leading-snug">
                            “{{ $summary['coach_note'] }}”
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- 3) Hero Daily Calorie & Macro Gauge Card -->
        <section class="rounded-3xl bg-surface-container-lowest dark:bg-[#1e293b] p-5 card-elevation border border-outline-variant/30 dark:border-white/5 flex flex-col space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <span class="font-label-sm text-label-sm font-bold uppercase tracking-wider text-on-surface-variant dark:text-[#94a3b8]">Ringkasan Kalori</span>
                    <h1 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Target Harian</h1>
                </div>
                <div class="px-2.5 py-1 rounded-full {{ $isOverCal ? 'bg-error-container dark:bg-rose-950/70 text-error dark:text-rose-300' : 'bg-secondary-container/50 dark:bg-[#10b981]/20 text-on-secondary-container dark:text-[#34d399]' }} font-label-sm text-label-sm font-bold">
                    {{ $targetCal > 0 ? $calPct . '% Tercapai' : 'Target Belum Ada' }}
                </div>
            </div>

            <!-- Circular Gauge & Remaining Stats -->
            <div class="flex items-center justify-around gap-4 py-1">
                <div class="relative flex items-center justify-center w-36 h-36 shrink-0">
                    <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                        <circle
                            class="text-surface-container-high dark:text-[#0f172a]"
                            cx="60"
                            cy="60"
                            fill="transparent"
                            r="48"
                            stroke="currentColor"
                            stroke-width="11"
                        ></circle>
                        <circle
                            class="{{ $isOverCal ? 'text-error dark:text-rose-500' : 'text-primary-container dark:text-[#10b981]' }} transition-all duration-700 ease-out"
                            cx="60"
                            cy="60"
                            fill="transparent"
                            r="48"
                            stroke="currentColor"
                            stroke-dasharray="{{ $circumference }}"
                            stroke-dashoffset="{{ $dashOffset }}"
                            stroke-linecap="round"
                            stroke-width="11"
                        ></circle>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="font-label-sm text-label-sm uppercase tracking-tight text-on-surface-variant dark:text-[#94a3b8] font-semibold">Terkonsumsi</span>
                        <span class="font-numeric-stat text-numeric-stat text-on-surface dark:text-white font-extrabold leading-none my-0.5">
                            {{ number_format($consumedCal, 0, ',', '.') }}
                        </span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] font-medium">
                            / {{ $targetCal > 0 ? number_format($targetCal, 0, ',', '.') : '—' }} kkal
                        </span>
                    </div>
                </div>

                <!-- Quick Computation Breakdown -->
                <div class="flex flex-col justify-center space-y-2.5 flex-1 min-w-0">
                    <div class="p-3 rounded-2xl flex flex-col {{ $isOverCal ? 'bg-error-container/40 dark:bg-rose-950/40 border border-error/25' : 'bg-secondary-container/25 dark:bg-[#0f172a] border border-primary-container/25 dark:border-white/5' }}">
                        <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] font-semibold">
                            {{ $remainingCal >= 0 ? 'Sisa Kuota Kalori' : 'Kelebihan Kalori' }}
                        </span>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="font-headline-md text-headline-md {{ $remainingCal >= 0 ? 'text-primary dark:text-[#34d399]' : 'text-error dark:text-rose-400' }} font-extrabold leading-tight">
                                {{ number_format(abs($remainingCal), 0, ',', '.') }}
                            </span>
                            <span class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]">kkal</span>
                        </div>
                        <span class="font-label-sm text-label-sm {{ $remainingCal >= 0 ? 'text-secondary dark:text-[#34d399]' : 'text-error dark:text-rose-400' }} font-bold mt-1">
                            {{ $remainingCal >= 0 ? '✓ Berada di Jalur Target' : '⚠ Melebihi Target Harian' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 px-2 text-on-surface-variant dark:text-[#cbd5e1] font-label-sm text-label-sm">
                        <span class="material-symbols-outlined text-[16px] text-tertiary dark:text-[#fbbf24]">flag</span>
                        <span>Program: <strong class="text-on-surface dark:text-white">{{ $goalLabels[$summary['goal']] ?? ucfirst((string) $summary['goal']) }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- Macronutrient Triple Bars -->
            <div class="pt-2 space-y-3.5">
                <div class="flex items-center justify-between text-on-surface-variant dark:text-[#94a3b8]">
                    <span class="font-label-sm text-label-sm uppercase font-bold tracking-wider">Distribusi Makronutrisi</span>
                    <span class="font-label-sm text-label-sm">Kebutuhan Harian</span>
                </div>

                <!-- Protein Bar -->
                <div class="space-y-1.5">
                    <div class="flex justify-between items-center font-label-md text-label-md">
                        <span class="text-on-surface dark:text-white font-bold flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-primary-container"></span> Protein
                        </span>
                        <span class="text-on-surface-variant dark:text-[#94a3b8] font-medium">
                            <strong class="text-on-surface dark:text-white font-bold">{{ number_format($consumedProt, 0, ',', '.') }}g</strong>
                            / {{ $targetProt > 0 ? number_format($targetProt, 0, ',', '.') . 'g' : '—' }} ({{ $protPct }}%)
                        </span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-surface-container dark:bg-[#0f172a] overflow-hidden">
                        <div class="h-full rounded-full bg-primary-container transition-all duration-500" style="width: {{ min(100, max(0, $protPct)) }}%;"></div>
                    </div>
                </div>

                <!-- Carbs Bar -->
                <div class="space-y-1.5">
                    <div class="flex justify-between items-center font-label-md text-label-md">
                        <span class="text-on-surface dark:text-white font-bold flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-tertiary-container dark:bg-[#fbbf24]"></span> Karbohidrat
                        </span>
                        <span class="text-on-surface-variant dark:text-[#94a3b8] font-medium">
                            <strong class="text-on-surface dark:text-white font-bold">{{ number_format($consumedCarbs, 0, ',', '.') }}g</strong>
                            / {{ $targetCarbs > 0 ? number_format($targetCarbs, 0, ',', '.') . 'g' : '—' }} ({{ $carbsPct }}%)
                        </span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-surface-container dark:bg-[#0f172a] overflow-hidden">
                        <div class="h-full rounded-full bg-tertiary-container dark:bg-[#fbbf24] transition-all duration-500" style="width: {{ min(100, max(0, $carbsPct)) }}%;"></div>
                    </div>
                </div>

                <!-- Fat Bar -->
                <div class="space-y-1.5">
                    <div class="flex justify-between items-center font-label-md text-label-md">
                        <span class="text-on-surface dark:text-white font-bold flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-error dark:bg-[#f43f5e]"></span> Lemak
                        </span>
                        <span class="text-on-surface-variant dark:text-[#94a3b8] font-medium">
                            <strong class="text-on-surface dark:text-white font-bold">{{ number_format($consumedFat, 0, ',', '.') }}g</strong>
                            / {{ $targetFat > 0 ? number_format($targetFat, 0, ',', '.') . 'g' : '—' }} ({{ $fatPct }}%)
                        </span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-surface-container dark:bg-[#0f172a] overflow-hidden">
                        <div class="h-full rounded-full bg-error dark:bg-[#f43f5e] transition-all duration-500" style="width: {{ min(100, max(0, $fatPct)) }}%;"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4) Quick Action CTA Hub -->
        <div class="grid grid-cols-2 gap-3">
            <a
                class="flex items-center justify-center gap-2 py-3.5 px-4 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold shadow-sm active:scale-[0.98] transition-all"
                href="{{ route('client.search', ['date' => $summary['date']]) }}"
            >
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>Catat Makanan</span>
            </a>
            <a
                class="flex items-center justify-center gap-2 py-3.5 px-4 rounded-xl bg-surface-container-lowest dark:bg-[#1e293b] text-on-surface dark:text-white border border-outline-variant/40 dark:border-white/10 font-label-lg text-label-lg font-bold hover:bg-surface-container-low active:scale-[0.98] transition-all"
                href="#buku-harian-makan"
            >
                <span class="material-symbols-outlined text-[20px] text-primary dark:text-[#34d399]">restaurant_menu</span>
                <span>Buku Harian</span>
            </a>
        </div>

        <!-- 5) Timeline 24 Jam Asupan -->
        <section class="rounded-3xl bg-surface-container-lowest dark:bg-[#1e293b] p-5 card-elevation border border-outline-variant/30 dark:border-white/5 flex flex-col space-y-4">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Timeline 24 Jam Asupan</h2>
                    <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] mt-0.5">Sebaran jam makan ({{ $summary['date'] }})</p>
                </div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container/40 dark:bg-[#10b981]/20 text-on-secondary-container dark:text-[#34d399] font-label-sm text-label-sm font-bold">
                    <span class="w-2 h-2 rounded-full bg-primary dark:bg-[#10b981] animate-pulse"></span>
                    <span id="live-clock-label">{{ now()->format('H:i') }} WIB</span>
                </div>
            </div>

            <div class="py-2">
                <div class="relative w-full h-8 flex items-center">
                    <div class="absolute left-0 right-0 h-2 bg-surface-container dark:bg-[#0f172a] rounded-full"></div>
                    @if ($selectedDate->isToday())
                        <div class="absolute top-0 bottom-0 flex flex-col items-center -translate-x-1/2 z-20 pointer-events-none transition-all duration-500" id="live-timeline-needle" style="left: {{ $nowTimelinePct }}%;">
                            <span class="material-symbols-outlined text-[15px] text-primary dark:text-[#10b981] -mb-1">arrow_drop_down</span>
                            <div class="w-0.5 h-6 bg-primary dark:bg-[#10b981] rounded-full"></div>
                        </div>
                    @endif

                    @foreach ($mealSlots as $slotKey => $slotMeta)
                        @php
                            $slotHasLogs = count($mealsByTime[$slotKey] ?? []) > 0;
                        @endphp
                        <div class="absolute top-1/2 -translate-x-1/2 -translate-y-1/2 z-10" style="left: {{ $slotMeta['pos'] }};" title="{{ $slotMeta['label'] }}">
                            @if ($slotHasLogs)
                                <div class="w-5 h-5 rounded-full bg-surface-container-lowest dark:bg-[#0f172a] border-2 border-primary-container flex items-center justify-center shadow-xs">
                                    <div class="w-2 h-2 rounded-full bg-primary-container"></div>
                                </div>
                            @else
                                <div class="w-5 h-5 rounded-full bg-surface-container-lowest dark:bg-[#0f172a] border-2 border-dashed border-tertiary-container dark:border-[#fbbf24] flex items-center justify-center">
                                    <div class="w-2 h-2 rounded-full bg-tertiary-container/40"></div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between items-center text-[10px] font-label-sm text-on-surface-variant dark:text-[#94a3b8] pt-1 px-0.5">
                    <span>00:00</span>
                    <span>04:00</span>
                    <span>08:00</span>
                    <span class="font-bold text-on-surface dark:text-white">12:00</span>
                    <span class="font-bold text-primary dark:text-[#34d399]">16:00</span>
                    <span>20:00</span>
                    <span>23:59</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-1">
                @foreach (['breakfast', 'lunch', 'dinner', 'snack'] as $slotKey)
                    @php
                        $slotLogs = collect($mealsByTime[$slotKey] ?? []);
                        $slotKcal = (float) $slotLogs->sum('logged_kcal');
                    @endphp
                    <div class="p-2.5 rounded-xl bg-surface-container-low/60 dark:bg-[#0f172a] border border-outline-variant/30 dark:border-white/5 flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full {{ $slotLogs->isNotEmpty() ? 'bg-primary-container' : 'bg-tertiary-container' }} shrink-0"></div>
                        <div class="min-w-0 flex-1">
                            <span class="font-label-sm text-label-sm font-bold text-on-surface dark:text-white block truncate">{{ $mealSlots[$slotKey]['label'] }}</span>
                            <p class="font-body-sm text-[11px] text-on-surface-variant dark:text-[#94a3b8] truncate">
                                {{ $slotLogs->isNotEmpty() ? number_format($slotKcal, 0, ',', '.') . ' kkal (' . $slotLogs->count() . ' item)' : 'Belum dicatat' }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 6) Buku Harian Makan -->
        <section class="flex flex-col space-y-3.5" id="buku-harian-makan">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Buku Harian Makan</h2>
                    <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8]">
                        {{ $loggedSlotsCount }} dari 3 waktu makan utama tercatat ({{ $allLogs->count() }} porsi)
                    </p>
                </div>
                <a
                    class="text-primary dark:text-[#34d399] font-label-md text-label-md font-bold flex items-center gap-0.5 hover:underline"
                    href="{{ route('client.search', ['date' => $summary['date']]) }}"
                >
                    <span>+ Tambah</span>
                </a>
            </div>

            @foreach ($mealSlots as $slotKey => $slotMeta)
                @php
                    $slotLogs = collect($mealsByTime[$slotKey] ?? []);
                @endphp

                @foreach ($slotLogs as $log)
                    <div class="rounded-2xl bg-surface-container-lowest dark:bg-[#1e293b] p-4 card-elevation border border-outline-variant/30 dark:border-white/5 flex flex-col space-y-3" id="meal-log-card-{{ $log->id }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 rounded-xl bg-secondary-container/35 dark:bg-[#0f172a] border border-primary-container/20 dark:border-white/5 flex items-center justify-center text-primary dark:text-[#34d399] shrink-0">
                                    <span class="material-symbols-outlined text-[22px]">{{ $slotMeta['icon'] }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-md bg-secondary-container/45 dark:bg-[#10b981]/20 text-on-secondary-container dark:text-[#34d399] font-label-sm text-label-sm font-bold">
                                            {{ $slotMeta['label'] }}
                                        </span>
                                        <span class="text-on-surface-variant dark:text-[#94a3b8] font-label-sm text-label-sm">
                                            {{ number_format((float) $log->serving_grams, 0, ',', '.') }}g
                                            @if ($log->created_at)
                                                • {{ $log->created_at->format('H:i') }} WIB
                                            @endif
                                        </span>
                                    </div>
                                    <p class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold mt-1 truncate">
                                        {{ $log->foodItem?->name ?? 'Item Makanan' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-2 shrink-0">
                                <div class="text-right">
                                    <span class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-extrabold leading-tight">
                                        {{ number_format((float) $log->logged_kcal, 0, ',', '.') }}
                                    </span>
                                    <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] block">kkal</span>
                                </div>
                                <button
                                    aria-label="Hapus catatan {{ $log->foodItem?->name }}"
                                    class="w-8 h-8 rounded-lg text-outline hover:text-error hover:bg-error-container/40 flex items-center justify-center transition-colors cursor-pointer"
                                    onclick="deleteMealLog({{ $log->id }})"
                                    title="Hapus porsi ini"
                                    type="button"
                                >
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                </button>
                            </div>
                        </div>

                        <!-- Macro Chips -->
                        <div class="flex items-center gap-2 pt-0.5 flex-wrap">
                            <span class="px-2.5 py-1 rounded-lg font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] font-semibold bg-emerald-50 dark:bg-[#0f172a] border border-emerald-200 dark:border-white/5">
                                P: <strong class="text-secondary dark:text-[#34d399] font-bold">{{ number_format((float) $log->logged_protein_g, 1, ',', '.') }}g</strong>
                            </span>
                            <span class="px-2.5 py-1 rounded-lg font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] font-semibold bg-amber-50 dark:bg-[#0f172a] border border-amber-200 dark:border-white/5">
                                K: <strong class="text-tertiary-container dark:text-[#fbbf24] font-bold">{{ number_format((float) $log->logged_carbs_g, 1, ',', '.') }}g</strong>
                            </span>
                            <span class="px-2.5 py-1 rounded-lg font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] font-semibold bg-rose-50 dark:bg-[#0f172a] border border-rose-200 dark:border-white/5">
                                L: <strong class="text-error dark:text-[#f43f5e] font-bold">{{ number_format((float) $log->logged_fat_g, 1, ',', '.') }}g</strong>
                            </span>
                        </div>
                    </div>
                @endforeach

                @if ($slotLogs->isEmpty() && in_array($slotKey, ['breakfast', 'lunch', 'dinner'], true))
                    <div class="rounded-2xl bg-surface-container-lowest dark:bg-[#1e293b] p-4 border border-dashed border-outline-variant/60 dark:border-white/10 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-surface-container-low dark:bg-[#0f172a] flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8]">
                                <span class="material-symbols-outlined text-[22px]">{{ $slotMeta['icon'] }}</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md bg-surface-container dark:bg-[#0f172a] text-on-surface-variant dark:text-[#94a3b8] font-label-sm text-label-sm font-bold">
                                        {{ $slotMeta['label'] }}
                                    </span>
                                    <span class="font-label-sm text-label-sm text-outline">Rencana</span>
                                </div>
                                <p class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold mt-0.5">Belum Dicatat</p>
                            </div>
                        </div>

                        <a
                            class="px-3.5 py-2 rounded-xl bg-primary-container text-on-primary font-label-sm text-label-sm font-bold hover:bg-primary active:scale-95 transition-all flex items-center gap-1 shrink-0"
                            href="{{ route('client.search', ['meal_time' => $slotKey, 'date' => $summary['date']]) }}"
                        >
                            <span class="material-symbols-outlined text-[16px]">add</span>
                            <span>Catat Menu</span>
                        </a>
                    </div>
                @endif
            @endforeach
        </section>

        <!-- 7) Hydration Mini-Tracker -->
        <section class="rounded-2xl bg-surface-container-lowest dark:bg-[#1e293b] card-elevation border border-outline-variant/30 dark:border-white/5 flex items-center justify-between p-3.5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-secondary-container/40 dark:bg-sky-500/20 flex items-center justify-center text-primary dark:text-sky-400">
                    <span class="material-symbols-outlined text-[22px]">water_drop</span>
                </div>
                <div>
                    <p class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold">Asupan Air Bersih</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8]" id="water-progress-label">
                        1.500 ml dari target 2.500 ml
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1.5">
                <button
                    aria-label="Kurangi air 250ml"
                    class="w-8 h-8 rounded-full bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/40 dark:border-white/10 flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8] active:scale-90 transition-transform cursor-pointer"
                    onclick="adjustWater(-250)"
                    type="button"
                >
                    <span class="material-symbols-outlined text-[16px]">remove</span>
                </button>
                <button
                    aria-label="Tambah segelas air 250ml"
                    class="w-9 h-9 rounded-full bg-secondary-container/50 dark:bg-[#10b981]/20 border border-primary-container/30 flex items-center justify-center text-primary dark:text-[#34d399] active:scale-90 transition-transform cursor-pointer"
                    onclick="adjustWater(250)"
                    title="Tambah segelas air (250ml)"
                    type="button"
                >
                    <span class="material-symbols-outlined text-[18px]">add</span>
                </button>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            const summaryDateKey = @json('nutricoach_water_' . $summary['date']);

            function renderWater() {
                const ml = parseInt(localStorage.getItem(summaryDateKey) || '1500', 10);
                const label = document.getElementById('water-progress-label');
                if (label) {
                    label.textContent = `${ml.toLocaleString('id-ID')} ml dari target 2.500 ml`;
                }
            }

            window.adjustWater = function (delta) {
                const current = parseInt(localStorage.getItem(summaryDateKey) || '1500', 10);
                const next = Math.max(0, Math.min(6000, current + delta));
                localStorage.setItem(summaryDateKey, String(next));
                renderWater();
                if (delta > 0) {
                    window.showNutriToast(`+${delta} ml air tercatat (${next.toLocaleString('id-ID')} ml)`);
                }
            };

            window.deleteMealLog = async function (mealLogId) {
                if (!confirm('Hapus catatan porsi makanan ini?')) return;
                try {
                    await window.nutriCoachApi(`/api/meal-logs/${mealLogId}`, { method: 'DELETE' });
                    window.showNutriToast('Catatan makanan dihapus. Memperbarui ringkasan...');
                    setTimeout(() => window.location.reload(), 450);
                } catch (err) {
                    window.showNutriToast(err.message, true);
                }
            };

            renderWater();

            function syncDeviceClock() {
                const now = new Date();
                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                const offsetHours = -now.getTimezoneOffset() / 60;
                const tzAbbr = offsetHours === 7 ? 'WIB' : (offsetHours === 8 ? 'WITA' : (offsetHours === 9 ? 'WIT' : `UTC${offsetHours >= 0 ? '+' : ''}${offsetHours}`));

                const clockEl = document.getElementById('live-clock-label');
                if (clockEl) {
                    clockEl.textContent = `${hh}:${mm} ${tzAbbr}`;
                }

                const needleEl = document.getElementById('live-timeline-needle');
                if (needleEl) {
                    const pct = Math.min(98, Math.max(2, (((now.getHours() * 60) + now.getMinutes()) / 1440) * 100));
                    needleEl.style.left = `${pct.toFixed(1)}%`;
                }
            }

            syncDeviceClock();
            setInterval(syncDeviceClock, 15000);
        </script>
    @endpush
</x-layouts.client>
