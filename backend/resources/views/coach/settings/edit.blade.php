<x-layouts.coach activeNav="settings" breadcrumb="Atur Target & Profil Pelatih" title="Atur Target & Profil Pelatih">
    @php
        $initialClient = $selectedClient ? $clientsPayload[$selectedClient->id] : null;
        $currentGoal = old('goal', $initialClient['goal'] ?? 'cutting');
        $currentCalories = old('daily_calories', $initialClient['daily_calories'] ?? 2100);
        $currentProtein = old('protein_g', $initialClient['protein_g'] ?? 150);
        $currentCarbs = old('carbs_g', $initialClient['carbs_g'] ?? 210);
        $currentFat = old('fat_g', $initialClient['fat_g'] ?? 70);

        $goals = [
            'cutting' => 'Cutting',
            'maintenance' => 'Maintenance',
            'bulking' => 'Bulking',
        ];
    @endphp

    <!-- Page Header -->
    <div>
        <h1 class="font-headline-lg text-headline-lg text-on-surface">Atur Target &amp; Profil Pelatih</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-1">
            Sesuaikan target kalori dan makronutrisi atlet secara presisi serta kelola profil dan kode referral pelatih Anda.
        </p>
    </div>

    <!-- 2-Column Clean Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Atur Target Nutrisi Atlet -->
        <div class="lg:col-span-7 space-y-6">
            <section class="bg-surface-container-lowest rounded-xl p-6 card-elevation border border-outline-variant/40">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-primary-container/15 text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">track_changes</span>
                        </div>
                        <div>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface">Atur Target Nutrisi Atlet</h2>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                Sinkronkan rencana nutrisi harian langsung ke aplikasi atlet
                            </p>
                        </div>
                    </div>
                </div>

                @if ($activeClients->isEmpty())
                    <div class="p-8 rounded-xl bg-surface-container-low/60 border border-dashed border-outline-variant text-center">
                        <span class="material-symbols-outlined text-primary text-[36px] mb-2">group_add</span>
                        <p class="font-headline-sm text-headline-sm text-on-surface">Belum ada atlet aktif untuk diatur</p>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                            Minta atlet Anda memasukkan kode referral <strong class="text-primary">{{ $coach->referral_code }}</strong> pada aplikasi NutriCoach.
                        </p>
                    </div>
                @else
                    <form action="{{ route('coach.targets.store') }}" class="space-y-6" id="target-form" method="POST">
                        @csrf

                        <!-- Dropdown Pilih Atlet -->
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-2" for="athlete-select">
                                Pilih Atlet Binaan Aktif
                            </label>
                            <select
                                class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-3 font-body-lg text-body-lg text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer"
                                id="athlete-select"
                                name="client_profile_id"
                            >
                                @foreach ($activeClients as $athlete)
                                    <option
                                        @selected((int) old('client_profile_id', $selectedClient?->id) === $athlete->id)
                                        value="{{ $athlete->id }}"
                                    >
                                        {{ $athlete->user?->name }} ({{ $goals[$athlete->goal] ?? ucfirst($athlete->goal) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Pemilih Tujuan Program -->
                        <div>
                            <span class="block font-label-md text-label-md text-on-surface mb-2">
                                Tujuan Program
                            </span>
                            <input id="goal-input" name="goal" type="hidden" value="{{ $currentGoal }}">
                            <div aria-label="Tujuan Program" class="grid grid-cols-3 gap-2 p-1.5 rounded-xl bg-surface-container-low" role="radiogroup">
                                @foreach ($goals as $goalKey => $goalLabel)
                                    @php
                                        $isGoalSelected = $currentGoal === $goalKey;
                                    @endphp
                                    <button
                                        class="goal-btn py-2.5 px-3 rounded-lg font-label-lg text-label-lg transition-all duration-200 cursor-pointer {{ $isGoalSelected ? 'bg-surface-container-lowest text-primary font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                                        data-goal="{{ $goalKey }}"
                                        type="button"
                                    >
                                        {{ $goalLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Input Target Kalori Harian -->
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-2" for="calories-input">
                                Target Kalori Harian
                            </label>
                            <div class="relative flex items-center">
                                <input
                                    class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest pl-4 pr-16 py-3 font-numeric-stat text-numeric-stat text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all"
                                    id="calories-input"
                                    max="10000"
                                    min="500"
                                    name="daily_calories"
                                    required
                                    step="10"
                                    type="number"
                                    value="{{ $currentCalories }}"
                                >
                                <span class="absolute right-4 font-label-lg text-label-lg text-on-surface-variant">kkal</span>
                            </div>
                        </div>

                        <!-- Input Target Makronutrisi -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-label-md text-label-md text-on-surface">Target Makronutrisi</span>
                                <span class="font-body-sm text-body-sm text-on-surface-variant" id="macro-kcal-estimate">
                                    Distribusi harian (gram)
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <!-- Protein -->
                                <div class="p-4 rounded-xl bg-surface-container-low/70 border border-outline-variant/40">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="font-label-md text-label-md text-on-surface-variant" for="protein-input">Protein</label>
                                        <span class="font-label-sm text-label-sm text-primary" id="protein-pct-label">30%</span>
                                    </div>
                                    <div class="flex items-baseline gap-1.5">
                                        <input
                                            class="w-full bg-transparent border-0 p-0 font-numeric-stat text-numeric-stat text-on-surface focus:outline-none focus:ring-0"
                                            id="protein-input"
                                            max="1000"
                                            min="0"
                                            name="protein_g"
                                            required
                                            step="1"
                                            type="number"
                                            value="{{ $currentProtein }}"
                                        >
                                        <span class="font-label-md text-label-md text-on-surface-variant">g</span>
                                    </div>
                                    <div class="mt-2.5 h-1.5 w-full rounded-full bg-surface-container-highest overflow-hidden">
                                        <div class="h-full bg-primary rounded-full transition-all duration-200" id="protein-bar" style="width: 30%;"></div>
                                    </div>
                                </div>

                                <!-- Karbohidrat -->
                                <div class="p-4 rounded-xl bg-surface-container-low/70 border border-outline-variant/40">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="font-label-md text-label-md text-on-surface-variant" for="carbs-input">Karbohidrat</label>
                                        <span class="font-label-sm text-label-sm text-tertiary" id="carbs-pct-label">40%</span>
                                    </div>
                                    <div class="flex items-baseline gap-1.5">
                                        <input
                                            class="w-full bg-transparent border-0 p-0 font-numeric-stat text-numeric-stat text-on-surface focus:outline-none focus:ring-0"
                                            id="carbs-input"
                                            max="1500"
                                            min="0"
                                            name="carbs_g"
                                            required
                                            step="1"
                                            type="number"
                                            value="{{ $currentCarbs }}"
                                        >
                                        <span class="font-label-md text-label-md text-on-surface-variant">g</span>
                                    </div>
                                    <div class="mt-2.5 h-1.5 w-full rounded-full bg-surface-container-highest overflow-hidden">
                                        <div class="h-full bg-tertiary-container rounded-full transition-all duration-200" id="carbs-bar" style="width: 40%;"></div>
                                    </div>
                                </div>

                                <!-- Lemak -->
                                <div class="p-4 rounded-xl bg-surface-container-low/70 border border-outline-variant/40">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="font-label-md text-label-md text-on-surface-variant" for="fat-input">Lemak</label>
                                        <span class="font-label-sm text-label-sm text-secondary" id="fat-pct-label">30%</span>
                                    </div>
                                    <div class="flex items-baseline gap-1.5">
                                        <input
                                            class="w-full bg-transparent border-0 p-0 font-numeric-stat text-numeric-stat text-on-surface focus:outline-none focus:ring-0"
                                            id="fat-input"
                                            max="500"
                                            min="0"
                                            name="fat_g"
                                            required
                                            step="1"
                                            type="number"
                                            value="{{ $currentFat }}"
                                        >
                                        <span class="font-label-md text-label-md text-on-surface-variant">g</span>
                                    </div>
                                    <div class="mt-2.5 h-1.5 w-full rounded-full bg-surface-container-highest overflow-hidden">
                                        <div class="h-full bg-secondary rounded-full transition-all duration-200" id="fat-bar" style="width: 30%;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Primary Action Button -->
                        <div class="pt-2">
                            <button
                                class="w-full py-3.5 px-6 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 hover:bg-primary active:scale-[0.98] transition-all duration-200 shadow-xs cursor-pointer"
                                type="submit"
                            >
                                <span class="material-symbols-outlined text-[20px]">sync</span>
                                <span>Simpan &amp; Sinkronkan Target</span>
                            </button>
                        </div>
                    </form>
                @endif
            </section>

            @if ($selectedClient)
                <!-- Kartu Manajemen Hubungan Binaan Atlet -->
                <section class="bg-surface-container-lowest rounded-xl p-5 card-elevation border border-outline-variant/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-label-lg text-label-lg text-on-surface">Status Binaan: <span id="release-athlete-name">{{ $selectedClient->user?->name }}</span></h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                            Mengakhiri masa binaan akan melepas atlet ke mode mandiri tanpa menghapus akun maupun riwayat makanannya.
                        </p>
                    </div>
                    <form
                        action="{{ route('coach.clients.release', $selectedClient) }}"
                        id="release-client-form"
                        method="POST"
                        onsubmit="return confirm('Akhiri hubungan binaan dengan atlet ini? Atlet tetap dapat menggunakan akunnya secara mandiri.');"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            class="px-4 py-2 rounded-xl bg-error-container/50 text-error hover:bg-error-container font-label-md text-label-md transition-colors shrink-0 cursor-pointer"
                            type="submit"
                        >
                            Akhiri Binaan
                        </button>
                    </form>
                </section>
            @endif
        </div>

        <!-- Kolom Kanan: Profil Pelatih & Kode Referral -->
        <section class="lg:col-span-5 space-y-6">
            <!-- Coach Profile Card -->
            <div class="bg-surface-container-lowest rounded-xl p-6 card-elevation border border-outline-variant/40">
                <h2 class="font-headline-sm text-headline-sm text-on-surface mb-5">Profil Pelatih &amp; Statistik</h2>

                <div class="flex items-center gap-4 pb-5 border-b border-outline-variant/40">
                    <x-athlete-avatar :name="$user->name" size="xl" />
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h3 class="font-headline-md text-headline-md text-on-surface truncate">{{ $user->name }}</h3>
                            <span class="material-symbols-outlined material-symbols-filled text-primary text-[18px]">verified</span>
                        </div>
                        <p class="font-body-md text-body-md text-on-surface-variant mt-0.5">
                            {{ collect([$coach->certification, $coach->gym_name])->filter()->implode(' • ') ?: 'Pelatih Kebugaran & Nutrisi' }}
                        </p>
                    </div>
                </div>

                <!-- Coach Quick Stats -->
                <div class="grid grid-cols-2 gap-4 py-5 border-b border-outline-variant/40">
                    <div class="p-3.5 rounded-xl bg-surface-container-low/70">
                        <p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Atlet Aktif</p>
                        <p class="font-numeric-stat text-numeric-stat text-on-surface mt-1">{{ $kpis['active_clients_count'] }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-surface-container-low/70">
                        <p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Kepatuhan Rata-rata</p>
                        <p class="font-numeric-stat text-numeric-stat text-primary mt-1">{{ number_format($kpis['average_adherence_pct'], 0, ',', '.') }}%</p>
                    </div>
                </div>

                <!-- Edit Coach Profile Form -->
                <form action="{{ route('coach.profile.update') }}" class="space-y-4 pt-5" method="POST">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="coach-name">Nama Pelatih</label>
                        <input
                            class="w-full rounded-xl border border-outline-variant/70 bg-surface-container-low/50 px-3.5 py-2.5 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:border-primary focus:outline-none"
                            id="coach-name"
                            name="name"
                            required
                            type="text"
                            value="{{ old('name', $user->name) }}"
                        >
                    </div>

                    <div>
                        <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="coach-certification">Sertifikasi / Spesialisasi</label>
                        <input
                            class="w-full rounded-xl border border-outline-variant/70 bg-surface-container-low/50 px-3.5 py-2.5 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:border-primary focus:outline-none"
                            id="coach-certification"
                            name="certification"
                            placeholder="Contoh: CSCS • Sports Nutritionist"
                            type="text"
                            value="{{ old('certification', $coach->certification) }}"
                        >
                    </div>

                    <div>
                        <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="coach-gym">Gym / Studio Kebugaran</label>
                        <input
                            class="w-full rounded-xl border border-outline-variant/70 bg-surface-container-low/50 px-3.5 py-2.5 font-body-md text-body-md text-on-surface focus:bg-surface-container-lowest focus:border-primary focus:outline-none"
                            id="coach-gym"
                            name="gym_name"
                            placeholder="Contoh: Pro Gym Menteng"
                            type="text"
                            value="{{ old('gym_name', $coach->gym_name) }}"
                        >
                    </div>

                    <button
                        class="w-full py-2.5 px-4 rounded-xl bg-surface-container-low hover:bg-surface-container text-primary font-label-lg text-label-lg font-bold transition-colors cursor-pointer"
                        type="submit"
                    >
                        Simpan Perubahan Profil
                    </button>
                </form>
            </div>

            <!-- Unique Referral Code Card -->
            <div class="bg-surface-container-lowest rounded-xl p-6 card-elevation border border-outline-variant/40">
                <div class="mb-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm mb-2">
                        <span class="material-symbols-outlined text-[14px]">bolt</span>
                        Ajak Atlet Baru
                    </span>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Kode Referral Unik</h3>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                        Bagikan kode ini kepada atlet baru agar akun mereka otomatis terhubung ke dasbor Anda.
                    </p>
                </div>

                <div class="mt-4 p-4 rounded-xl bg-surface-container-low border border-dashed border-primary/40 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-label-sm text-label-sm text-on-surface-variant">KODE PELATIH</p>
                        <p class="font-numeric-stat text-numeric-stat text-primary tracking-wide mt-0.5" id="referral-code">{{ $coach->referral_code }}</p>
                    </div>
                    <button
                        class="px-4 py-2.5 rounded-xl bg-primary-container/15 text-primary hover:bg-primary-container hover:text-on-primary font-label-lg text-label-lg flex items-center gap-2 active:scale-[0.97] transition-all duration-200 shrink-0 cursor-pointer"
                        id="copy-code-btn"
                        type="button"
                    >
                        <span class="material-symbols-outlined text-[18px]" id="copy-icon">content_copy</span>
                        <span id="copy-label">Salin Kode</span>
                    </button>
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            (function () {
                const clientsData = @json($clientsPayload);
                const releaseUrlTemplate = @json(route('coach.clients.release', ['clientProfile' => '__ID__']));

                const athleteSelect = document.getElementById('athlete-select');
                const goalInput = document.getElementById('goal-input');
                const goalButtons = document.querySelectorAll('.goal-btn');
                const caloriesInput = document.getElementById('calories-input');
                const proteinInput = document.getElementById('protein-input');
                const carbsInput = document.getElementById('carbs-input');
                const fatInput = document.getElementById('fat-input');

                const proteinBar = document.getElementById('protein-bar');
                const carbsBar = document.getElementById('carbs-bar');
                const fatBar = document.getElementById('fat-bar');
                const proteinPctLabel = document.getElementById('protein-pct-label');
                const carbsPctLabel = document.getElementById('carbs-pct-label');
                const fatPctLabel = document.getElementById('fat-pct-label');
                const macroEstimate = document.getElementById('macro-kcal-estimate');

                const releaseForm = document.getElementById('release-client-form');
                const releaseName = document.getElementById('release-athlete-name');

                function setActiveGoal(goal) {
                    if (!goalInput) return;
                    goalInput.value = goal;
                    goalButtons.forEach((btn) => {
                        const isMatch = btn.getAttribute('data-goal') === goal;
                        btn.classList.toggle('bg-surface-container-lowest', isMatch);
                        btn.classList.toggle('text-primary', isMatch);
                        btn.classList.toggle('font-bold', isMatch);
                        btn.classList.toggle('shadow-xs', isMatch);
                        btn.classList.toggle('text-on-surface-variant', !isMatch);
                    });
                }

                function updateMacroDistribution() {
                    if (!proteinInput || !carbsInput || !fatInput) return;
                    const p = Math.max(0, parseFloat(proteinInput.value) || 0);
                    const c = Math.max(0, parseFloat(carbsInput.value) || 0);
                    const f = Math.max(0, parseFloat(fatInput.value) || 0);

                    const pKcal = p * 4;
                    const cKcal = c * 4;
                    const fKcal = f * 9;
                    const totalMacroKcal = pKcal + cKcal + fKcal;

                    const pPct = totalMacroKcal > 0 ? Math.round((pKcal / totalMacroKcal) * 100) : 0;
                    const cPct = totalMacroKcal > 0 ? Math.round((cKcal / totalMacroKcal) * 100) : 0;
                    const fPct = totalMacroKcal > 0 ? Math.max(0, 100 - pPct - cPct) : 0;

                    if (proteinBar) proteinBar.style.width = `${pPct}%`;
                    if (carbsBar) carbsBar.style.width = `${cPct}%`;
                    if (fatBar) fatBar.style.width = `${fPct}%`;
                    if (proteinPctLabel) proteinPctLabel.textContent = `${pPct}%`;
                    if (carbsPctLabel) carbsPctLabel.textContent = `${cPct}%`;
                    if (fatPctLabel) fatPctLabel.textContent = `${fPct}%`;
                    if (macroEstimate) {
                        macroEstimate.textContent = `Estimasi makro: ${Math.round(totalMacroKcal).toLocaleString('id-ID')} kkal`;
                    }
                }

                goalButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        setActiveGoal(btn.getAttribute('data-goal'));
                    });
                });

                if (athleteSelect) {
                    athleteSelect.addEventListener('change', () => {
                        const selected = clientsData[athleteSelect.value];
                        if (!selected) return;

                        setActiveGoal(selected.goal);
                        caloriesInput.value = selected.daily_calories;
                        proteinInput.value = selected.protein_g;
                        carbsInput.value = selected.carbs_g;
                        fatInput.value = selected.fat_g;
                        updateMacroDistribution();

                        if (releaseForm && releaseName) {
                            releaseForm.action = releaseUrlTemplate.replace('__ID__', selected.id);
                            releaseName.textContent = selected.name;
                        }
                    });
                }

                [proteinInput, carbsInput, fatInput].forEach((input) => {
                    if (input) input.addEventListener('input', updateMacroDistribution);
                });

                updateMacroDistribution();

                // Copy Referral Code Button
                const copyBtn = document.getElementById('copy-code-btn');
                const copyLabel = document.getElementById('copy-label');
                const copyIcon = document.getElementById('copy-icon');
                const referralCodeEl = document.getElementById('referral-code');

                if (copyBtn && referralCodeEl) {
                    copyBtn.addEventListener('click', async () => {
                        const code = referralCodeEl.textContent.trim();
                        try {
                            await navigator.clipboard.writeText(code);
                        } catch (e) {
                            // Fallback ignored
                        }
                        copyLabel.textContent = 'Tersalin!';
                        copyIcon.textContent = 'check';
                        setTimeout(() => {
                            copyLabel.textContent = 'Salin Kode';
                            copyIcon.textContent = 'content_copy';
                        }, 2000);
                    });
                }
            })();
        </script>
    @endpush
</x-layouts.coach>
