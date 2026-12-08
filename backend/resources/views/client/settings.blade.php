<x-layouts.client :apiToken="$apiToken" activeTab="settings" sectionLabel="SETTINGS" title="Pengaturan & Profil Atlet">
    @php
        $goalLabels = [
            'cutting' => 'Cutting / Fat Loss',
            'maintenance' => 'Maintenance',
            'bulking' => 'Bulking / Muscle Gain',
        ];
        $coachIsActive = $coach ? (bool) $coach->user?->is_active : null;
    @endphp

    <div class="flex flex-col space-y-6 pb-4">
        <!-- 1) Profil Pengguna Header & Data Fisik -->
        <section class="bg-surface-container-lowest dark:bg-[#1e293b] rounded-2xl p-4 card-elevation border border-outline-variant/30 dark:border-white/5 relative overflow-hidden space-y-4">
            <div class="absolute -right-6 -top-6 w-28 h-28 bg-primary-container/10 rounded-full pointer-events-none"></div>

            <div class="flex items-center gap-3.5 relative z-10">
                <div class="relative">
                    <x-athlete-avatar :name="$user->name" size="xl" />
                    <span class="absolute -bottom-0.5 -right-0.5 w-5 h-5 rounded-full bg-primary-container flex items-center justify-center ring-2 ring-white dark:ring-[#1e293b]">
                        <span class="material-symbols-outlined text-[12px] text-white">check</span>
                    </span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <h1 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold truncate" id="profile-display-name">{{ $user->name }}</h1>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container/60 dark:bg-[#10b981]/20 text-on-secondary-container dark:text-[#34d399] font-label-sm text-label-sm font-bold uppercase">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary-container animate-pulse"></span>
                            Klien Aktif
                        </span>
                    </div>
                    <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] truncate">{{ $user->email }}</p>
                    <span class="font-label-md text-label-md text-primary dark:text-[#34d399] font-semibold mt-0.5 block">
                        ID Atlet: #NC-{{ str_pad((string) $clientProfile->id, 5, '0', STR_PAD_LEFT) }}
                    </span>
                </div>
            </div>

            <!-- Inline Physical Metrics Editor (PUT /api/client/profile) -->
            <form class="pt-3 border-t border-outline-variant/30 dark:border-white/10 space-y-3" id="physical-profile-form" onsubmit="event.preventDefault(); saveClientProfile();">
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="profile-weight">BERAT (KG)</label>
                        <input
                            class="w-full h-10 px-3 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/40 dark:border-white/10 font-label-lg text-label-lg text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="profile-weight"
                            max="500"
                            min="20"
                            placeholder="74.0"
                            step="0.1"
                            type="number"
                            value="{{ $clientProfile->weight_kg }}"
                        >
                    </div>
                    <div>
                        <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="profile-height">TINGGI (CM)</label>
                        <input
                            class="w-full h-10 px-3 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/40 dark:border-white/10 font-label-lg text-label-lg text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="profile-height"
                            max="300"
                            min="50"
                            placeholder="175"
                            step="0.1"
                            type="number"
                            value="{{ $clientProfile->height_cm }}"
                        >
                    </div>
                    <div>
                        <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="profile-goal">PROGRAM</label>
                        <select
                            class="w-full h-10 px-2.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/40 dark:border-white/10 font-label-md text-label-md text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                            id="profile-goal"
                        >
                            <option @selected($clientProfile->goal === 'cutting') value="cutting">Cutting</option>
                            <option @selected($clientProfile->goal === 'maintenance') value="maintenance">Maintenance</option>
                            <option @selected($clientProfile->goal === 'bulking') value="bulking">Bulking</option>
                        </select>
                    </div>
                </div>
                <button
                    class="w-full h-10 rounded-xl bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container text-primary dark:text-[#34d399] border border-outline-variant/35 dark:border-white/10 font-label-md text-label-md font-bold transition-colors cursor-pointer"
                    type="submit"
                >
                    Simpan Data Fisik &amp; Program
                </button>
            </form>
        </section>

        <!-- 2) Seksi Koneksi Pelatih (UC-02 & Skenario Pindah / Lepas Pelatih) -->
        <section class="space-y-2.5">
            <div class="flex items-center gap-1.5 px-1">
                <span class="material-symbols-outlined material-symbols-filled text-[20px] text-primary dark:text-[#34d399]">handshake</span>
                <h2 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Koneksi Pelatih</h2>
            </div>

            <div class="bg-surface-container-lowest dark:bg-[#1e293b] rounded-2xl p-4 card-elevation border border-outline-variant/30 dark:border-white/5 space-y-3.5">
                @if ($coach)
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex gap-3 items-center min-w-0">
                            <div class="w-12 h-12 rounded-xl bg-primary-container/15 flex items-center justify-center text-primary dark:text-[#34d399] shrink-0">
                                <span class="material-symbols-outlined text-[25px]">sports</span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1">
                                    <h3 class="font-body-lg text-body-lg text-on-surface dark:text-white font-bold truncate">
                                        {{ $coach->user?->name ?? 'Pelatih' }}
                                    </h3>
                                    @if ($coachIsActive)
                                        <span class="material-symbols-outlined material-symbols-filled text-[16px] text-primary dark:text-[#34d399] shrink-0">verified</span>
                                    @endif
                                </div>
                                <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] truncate">
                                    {{ $coach->certification ?: 'Pelatih NutriCoach' }}
                                </p>
                            </div>
                        </div>

                        @if ($coach->gym_name)
                            <span class="px-2.5 py-1 rounded-full bg-surface-container-low dark:bg-[#0f172a] text-primary dark:text-[#34d399] font-label-sm text-label-sm font-semibold shrink-0">
                                {{ $coach->gym_name }}
                            </span>
                        @endif
                    </div>

                    @if (! $coachIsActive)
                        <div class="p-3 rounded-xl bg-tertiary-fixed/70 dark:bg-amber-950/60 border border-tertiary/30 text-on-tertiary-fixed-variant dark:text-amber-200 font-body-sm text-body-sm flex items-start gap-2">
                            <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">warning</span>
                            <span>Akun pelatih ini sedang <strong>Non-Aktif</strong>. Anda bebas mengatur target mandiri atau menautkan kode referral pelatih baru.</span>
                        </div>
                    @endif

                    <!-- Attached Referral Code Box -->
                    <div class="rounded-xl p-3 flex items-center justify-between gap-3 bg-surface-container-low/60 dark:bg-[#0f172a] border border-outline-variant/40 dark:border-white/10">
                        <div class="min-w-0">
                            <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] uppercase tracking-wide block">Kode Referral Terpasang</span>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="font-numeric-stat text-[19px] text-on-surface dark:text-white font-extrabold tracking-wider" id="current-referral-code">{{ $coach->referral_code }}</span>
                                <button
                                    aria-label="Salin kode referral"
                                    class="p-1 rounded-md text-on-surface-variant dark:text-[#94a3b8] hover:text-primary cursor-pointer"
                                    onclick="navigator.clipboard?.writeText('{{ $coach->referral_code }}');window.showNutriToast('Kode {{ $coach->referral_code }} disalin!');"
                                    type="button"
                                >
                                    <span class="material-symbols-outlined text-[16px]">content_copy</span>
                                </button>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            @if ($coachIsActive)
                                <span class="inline-flex items-center gap-1 text-primary dark:text-[#34d399] font-label-md text-label-md font-bold">
                                    <span class="material-symbols-outlined text-[15px]">sync</span>
                                    Sinkron Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-tertiary dark:text-amber-400 font-label-md text-label-md font-bold">
                                    Non-Aktif
                                </span>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-surface-container-low/60 dark:bg-[#0f172a] border border-dashed border-outline-variant dark:border-white/10 text-center">
                        <span class="material-symbols-outlined text-primary dark:text-[#34d399] text-[28px]">person</span>
                        <p class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold mt-1">Mode Atlet Mandiri</p>
                        <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] mt-0.5">
                            Akun Anda belum terhubung dengan pelatih. Masukkan kode referral bila Anda dibimbing pelatih NutriCoach.
                        </p>
                    </div>
                @endif

                <div class="flex flex-col gap-2">
                    <button
                        class="w-full min-h-[44px] px-3 py-2.5 rounded-xl bg-primary-container/10 dark:bg-[#10b981]/15 text-primary dark:text-[#34d399] hover:bg-primary-container hover:text-on-primary font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 transition-all cursor-pointer"
                        onclick="openReferralModal()"
                        type="button"
                    >
                        <span class="material-symbols-outlined text-[18px]">swap_horiz</span>
                        <span>{{ $coach ? 'Ganti Kode Referral Pelatih Baru' : 'Hubungkan Kode Referral Pelatih' }}</span>
                    </button>

                    @if ($coach)
                        <button
                            class="w-full py-2 px-3 rounded-xl text-on-surface-variant dark:text-[#94a3b8] hover:text-error hover:bg-error-container/30 font-label-md text-label-md font-semibold transition-colors cursor-pointer"
                            onclick="unlinkCurrentCoach()"
                            type="button"
                        >
                            Lepas Tautan Pelatih (Beralih ke Mode Mandiri)
                        </button>
                    @endif
                </div>
            </div>
        </section>

        <!-- 3) Seksi Target Nutrisi (UC-07 & Buka-Kunci Mandiri) -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined material-symbols-filled text-[20px] text-tertiary-container dark:text-[#fbbf24]">track_changes</span>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Target Nutrisi Harian</h2>
                </div>
                @if (! $isTargetLocked)
                    <button
                        class="px-3 py-1 rounded-lg bg-primary-container text-on-primary font-label-sm text-label-sm font-bold cursor-pointer"
                        onclick="openSelfTargetModal()"
                        type="button"
                    >
                        Atur Mandiri
                    </button>
                @endif
            </div>

            <div class="bg-surface-container-lowest dark:bg-[#1e293b] rounded-2xl p-4 card-elevation border border-outline-variant/30 dark:border-white/5 space-y-3.5">
                <!-- Status Program & Lock Indicator -->
                <div class="rounded-xl p-3 flex items-start gap-2.5 bg-surface-container-low/60 dark:bg-[#0f172a] border border-outline-variant/35 dark:border-white/5">
                    <div class="w-8 h-8 rounded-lg bg-tertiary-fixed dark:bg-amber-500/20 text-on-tertiary-fixed dark:text-[#fbbf24] flex items-center justify-center shrink-0 mt-0.5">
                        <span class="material-symbols-outlined text-[18px]">flag</span>
                    </div>
                    <div class="min-w-0">
                        <span class="font-label-md text-label-md font-bold text-on-surface dark:text-white block">
                            Program: {{ $goalLabels[$clientProfile->goal] ?? ucfirst($clientProfile->goal) }}
                        </span>
                        <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] flex items-center gap-1 mt-0.5">
                            @if ($isTargetLocked)
                                <span class="material-symbols-outlined text-[14px] text-primary dark:text-[#34d399]">lock</span>
                                <span>Target dikontrol langsung oleh pelatih Anda (Terkunci)</span>
                            @else
                                <span class="material-symbols-outlined text-[14px] text-tertiary dark:text-[#fbbf24]">lock_open</span>
                                <span>Mode Mandiri aktif — Anda bebas menyesuaikan target</span>
                            @endif
                        </p>
                    </div>
                </div>

                <!-- 2x2 Nutrisi Matriks -->
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl p-3 bg-orange-50 dark:bg-[#0f172a] border border-orange-200/60 dark:border-white/5">
                        <div class="flex items-center justify-between">
                            <span class="font-label-sm text-label-sm font-bold text-on-surface-variant dark:text-[#94a3b8] uppercase">Target Energi</span>
                            <span class="material-symbols-outlined text-[18px] text-tertiary dark:text-[#fbbf24]">local_fire_department</span>
                        </div>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="font-numeric-stat text-numeric-stat text-on-surface dark:text-white font-extrabold">
                                {{ $activeTarget ? number_format($activeTarget->daily_calories, 0, ',', '.') : '—' }}
                            </span>
                            <span class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]">kkal</span>
                        </div>
                    </div>

                    <div class="rounded-xl p-3 bg-emerald-50 dark:bg-[#0f172a] border border-emerald-200/60 dark:border-white/5">
                        <div class="flex items-center justify-between">
                            <span class="font-label-sm text-label-sm font-bold text-on-surface-variant dark:text-[#94a3b8] uppercase">Protein</span>
                            <span class="material-symbols-outlined text-[18px] text-primary dark:text-[#34d399]">fitness_center</span>
                        </div>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="font-numeric-stat text-numeric-stat text-on-surface dark:text-white font-extrabold">
                                {{ $activeTarget ? number_format((float) $activeTarget->protein_g, 0, ',', '.') : '—' }}
                            </span>
                            <span class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]">gram</span>
                        </div>
                    </div>

                    <div class="rounded-xl p-3 bg-teal-50 dark:bg-[#0f172a] border border-teal-200/60 dark:border-white/5">
                        <div class="flex items-center justify-between">
                            <span class="font-label-sm text-label-sm font-bold text-on-surface-variant dark:text-[#94a3b8] uppercase">Karbohidrat</span>
                            <span class="material-symbols-outlined text-[18px] text-secondary dark:text-[#34d399]">grain</span>
                        </div>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="font-numeric-stat text-numeric-stat text-on-surface dark:text-white font-extrabold">
                                {{ $activeTarget ? number_format((float) $activeTarget->carbs_g, 0, ',', '.') : '—' }}
                            </span>
                            <span class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]">gram</span>
                        </div>
                    </div>

                    <div class="rounded-xl p-3 bg-amber-50 dark:bg-[#0f172a] border border-amber-200/60 dark:border-white/5">
                        <div class="flex items-center justify-between">
                            <span class="font-label-sm text-label-sm font-bold text-on-surface-variant dark:text-[#94a3b8] uppercase">Lemak Sehat</span>
                            <span class="material-symbols-outlined text-[18px] text-tertiary dark:text-[#fbbf24]">water_drop</span>
                        </div>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="font-numeric-stat text-numeric-stat text-on-surface dark:text-white font-extrabold">
                                {{ $activeTarget ? number_format((float) $activeTarget->fat_g, 0, ',', '.') : '—' }}
                            </span>
                            <span class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]">gram</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4) Seksi Preferensi & Aplikasi -->
        <section class="space-y-2.5">
            <h2 class="px-1 font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Preferensi &amp; Aplikasi</h2>
            <div class="bg-surface-container-lowest dark:bg-[#1e293b] rounded-2xl card-elevation border border-outline-variant/30 dark:border-white/5 divide-y divide-outline-variant/25 dark:divide-white/5 overflow-hidden">
                <!-- Tema Terang / Gelap -->
                <div class="p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-surface-container-low dark:bg-[#0f172a] flex items-center justify-center text-on-surface dark:text-white">
                            <span class="material-symbols-outlined text-[21px]">contrast</span>
                        </div>
                        <span class="font-body-lg text-body-lg font-semibold text-on-surface dark:text-white">Tema Tampilan</span>
                    </div>
                    <div class="inline-flex rounded-xl bg-surface-container-low dark:bg-[#0f172a] p-1 border border-outline-variant/30 dark:border-white/10">
                        <button class="px-2.5 py-1 rounded-lg font-label-sm text-label-sm cursor-pointer" onclick="window.toggleNutriTheme('light')" type="button">Terang</button>
                        <button class="px-2.5 py-1 rounded-lg font-label-sm text-label-sm cursor-pointer" onclick="window.toggleNutriTheme('dark')" type="button">Gelap</button>
                    </div>
                </div>

                <!-- Unit Satuan -->
                <div class="p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-surface-container-low dark:bg-[#0f172a] flex items-center justify-center text-on-surface dark:text-white">
                            <span class="material-symbols-outlined text-[21px]">straighten</span>
                        </div>
                        <span class="font-body-lg text-body-lg font-semibold text-on-surface dark:text-white">Unit Satuan</span>
                    </div>
                    <span class="px-3 py-1 rounded-lg bg-surface-container-low dark:bg-[#0f172a] font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]">
                        Metrik (g, kg, ml)
                    </span>
                </div>
            </div>
        </section>

        <!-- 5) Keluar Akun (Logout) -->
        <section class="pt-1">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    class="w-full h-12 rounded-xl bg-error-container/50 dark:bg-rose-950/60 text-error dark:text-rose-300 hover:bg-error-container font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 active:scale-[0.98] transition-all cursor-pointer"
                    type="submit"
                >
                    <span class="material-symbols-outlined text-[20px]">logout</span>
                    <span>Keluar Akun</span>
                </button>
            </form>
            <p class="text-center font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mt-3">
                NutriCoach Mobile Web • Terhubung ke Laravel Sanctum REST API
            </p>
        </section>
    </div>

    <!-- Modal 1: Masukkan Kode Referral Pelatih Baru (POST /api/client/link-coach) -->
    <div class="fixed inset-0 z-50 bg-black/55 backdrop-blur-xs hidden items-end sm:items-center justify-center p-0 sm:p-4" id="referral-modal">
        <div class="bg-surface-container-lowest dark:bg-[#1e293b] w-full max-w-md rounded-t-3xl sm:rounded-2xl p-6 space-y-4 shadow-2xl border border-outline-variant/30 dark:border-white/10" onclick="event.stopPropagation();">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[22px] text-primary dark:text-[#34d399]">person_add</span>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Tautkan Pelatih Baru</h3>
                </div>
                <button class="w-8 h-8 rounded-full bg-surface-container-low dark:bg-[#0f172a] flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8] cursor-pointer" onclick="closeReferralModal()" type="button">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8]">
                Masukkan kode referral pelatih aktif Anda (contoh: <strong>COACHANDI-99</strong> atau <strong>COACHMAYA-77</strong>). Jika berpindah pelatih, akses pelatih lama otomatis dicabut.
            </p>

            <div>
                <label class="block font-label-md text-label-md text-on-surface dark:text-white mb-1" for="input-referral-code">Kode Referral Pelatih</label>
                <input
                    class="w-full h-12 px-4 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/50 dark:border-white/10 text-on-surface dark:text-white font-body-lg text-body-lg uppercase tracking-wider font-bold focus:outline-none focus:border-primary-container"
                    id="input-referral-code"
                    placeholder="COACHANDI-99"
                    type="text"
                >
            </div>

            <div class="flex gap-2.5 pt-1">
                <button class="flex-1 h-11 rounded-xl bg-surface-container-low dark:bg-[#0f172a] text-on-surface-variant dark:text-[#94a3b8] font-label-lg text-label-lg font-bold cursor-pointer" onclick="closeReferralModal()" type="button">
                    Batal
                </button>
                <button class="flex-1 h-11 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg font-bold shadow-xs cursor-pointer" onclick="submitReferralCode()" type="button">
                    Simpan &amp; Tautkan
                </button>
            </div>
        </div>
    </div>

    <!-- Modal 2: Atur Target Nutrisi Mandiri (PUT /api/client/target — hanya saat tidak dikunci pelatih) -->
    @if (! $isTargetLocked)
        <div class="fixed inset-0 z-50 bg-black/55 backdrop-blur-xs hidden items-end sm:items-center justify-center p-0 sm:p-4" id="self-target-modal">
            <div class="bg-surface-container-lowest dark:bg-[#1e293b] w-full max-w-md rounded-t-3xl sm:rounded-2xl p-6 space-y-4 shadow-2xl border border-outline-variant/30 dark:border-white/10" onclick="event.stopPropagation();">
                <div class="flex items-center justify-between">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Atur Target Nutrisi Mandiri</h3>
                    <button class="w-8 h-8 rounded-full bg-surface-container-low dark:bg-[#0f172a] flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8] cursor-pointer" onclick="closeSelfTargetModal()" type="button">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="self-cal">TARGET KALORI HARIAN (KKAL)</label>
                        <input class="w-full h-11 px-3.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/50 dark:border-white/10 font-numeric-stat text-on-surface dark:text-white" id="self-cal" max="10000" min="500" type="number" value="{{ $activeTarget?->daily_calories ?? 2000 }}">
                    </div>
                    <div>
                        <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="self-prot">PROTEIN (G)</label>
                        <input class="w-full h-11 px-3.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/50 dark:border-white/10 font-label-lg text-on-surface dark:text-white" id="self-prot" max="1000" min="0" type="number" value="{{ (int) ($activeTarget?->protein_g ?? 140) }}">
                    </div>
                    <div>
                        <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="self-carbs">KARBOHIDRAT (G)</label>
                        <input class="w-full h-11 px-3.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/50 dark:border-white/10 font-label-lg text-on-surface dark:text-white" id="self-carbs" max="1500" min="0" type="number" value="{{ (int) ($activeTarget?->carbs_g ?? 200) }}">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="self-fat">LEMAK SEHAT (G)</label>
                        <input class="w-full h-11 px-3.5 rounded-xl bg-surface-container-low dark:bg-[#0f172a] border border-outline-variant/50 dark:border-white/10 font-label-lg text-on-surface dark:text-white" id="self-fat" max="500" min="0" type="number" value="{{ (int) ($activeTarget?->fat_g ?? 65) }}">
                    </div>
                </div>

                <div class="flex gap-2.5 pt-2">
                    <button class="flex-1 h-11 rounded-xl bg-surface-container-low dark:bg-[#0f172a] text-on-surface-variant dark:text-[#94a3b8] font-label-lg text-label-lg font-bold cursor-pointer" onclick="closeSelfTargetModal()" type="button">
                        Batal
                    </button>
                    <button class="flex-1 h-11 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg font-bold cursor-pointer" onclick="submitSelfTarget()" type="button">
                        Simpan Target
                    </button>
                </div>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            const referralModal = document.getElementById('referral-modal');
            const selfTargetModal = document.getElementById('self-target-modal');

            window.openReferralModal = function () {
                referralModal.classList.remove('hidden');
                referralModal.classList.add('flex');
                document.getElementById('input-referral-code')?.focus();
            };

            window.closeReferralModal = function () {
                referralModal.classList.add('hidden');
                referralModal.classList.remove('flex');
            };

            referralModal?.addEventListener('click', window.closeReferralModal);

            window.openSelfTargetModal = function () {
                if (!selfTargetModal) return;
                selfTargetModal.classList.remove('hidden');
                selfTargetModal.classList.add('flex');
            };

            window.closeSelfTargetModal = function () {
                if (!selfTargetModal) return;
                selfTargetModal.classList.add('hidden');
                selfTargetModal.classList.remove('flex');
            };

            selfTargetModal?.addEventListener('click', window.closeSelfTargetModal);

            window.saveClientProfile = async function () {
                const weightVal = document.getElementById('profile-weight').value;
                const heightVal = document.getElementById('profile-height').value;
                const goalVal = document.getElementById('profile-goal').value;

                try {
                    const res = await window.nutriCoachApi('/api/client/profile', {
                        method: 'PUT',
                        body: JSON.stringify({
                            weight_kg: weightVal !== '' ? parseFloat(weightVal) : null,
                            height_cm: heightVal !== '' ? parseFloat(heightVal) : null,
                            goal: goalVal,
                        }),
                    });
                    window.showNutriToast(res.message || 'Profil berhasil disimpan.');
                    setTimeout(() => window.location.reload(), 500);
                } catch (err) {
                    window.showNutriToast(err.message, true);
                }
            };

            window.submitReferralCode = async function () {
                const code = (document.getElementById('input-referral-code').value || '').trim();
                if (!code) {
                    window.showNutriToast('Masukkan kode referral terlebih dahulu.', true);
                    return;
                }
                try {
                    const res = await window.nutriCoachApi('/api/client/link-coach', {
                        method: 'POST',
                        body: JSON.stringify({ referral_code: code }),
                    });
                    window.closeReferralModal();
                    window.showNutriToast(res.message || 'Pelatih berhasil ditautkan!');
                    setTimeout(() => window.location.reload(), 600);
                } catch (err) {
                    window.showNutriToast(err.message, true);
                }
            };

            window.unlinkCurrentCoach = async function () {
                if (!confirm('Lepas tautan dari pelatih saat ini dan beralih ke mode mandiri?')) return;
                try {
                    const res = await window.nutriCoachApi('/api/client/coach', { method: 'DELETE' });
                    window.showNutriToast(res.message || 'Beralih ke mode mandiri.');
                    setTimeout(() => window.location.reload(), 600);
                } catch (err) {
                    window.showNutriToast(err.message, true);
                }
            };

            window.submitSelfTarget = async function () {
                try {
                    const res = await window.nutriCoachApi('/api/client/target', {
                        method: 'PUT',
                        body: JSON.stringify({
                            daily_calories: parseInt(document.getElementById('self-cal').value, 10),
                            protein_g: parseFloat(document.getElementById('self-prot').value),
                            carbs_g: parseFloat(document.getElementById('self-carbs').value),
                            fat_g: parseFloat(document.getElementById('self-fat').value),
                        }),
                    });
                    window.closeSelfTargetModal();
                    window.showNutriToast(res.message || 'Target mandiri tersimpan!');
                    setTimeout(() => window.location.reload(), 500);
                } catch (err) {
                    window.showNutriToast(err.message, true);
                }
            };
        </script>
    @endpush
</x-layouts.client>
