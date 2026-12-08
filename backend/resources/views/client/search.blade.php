<x-layouts.client :apiToken="$apiToken" activeTab="search" sectionLabel="SEARCH" title="Cari & Catat Makanan">
    @php
        $foodsPayload = $initialFoods->map(fn (\App\Models\FoodItem $food): array => [
            'id' => $food->id,
            'external_api_id' => $food->external_api_id,
            'provider' => $food->provider,
            'provider_label' => $food->provider_label,
            'name' => $food->name,
            'kcal_per_100g' => (float) $food->kcal_per_100g,
            'protein_per_100g' => (float) $food->protein_per_100g,
            'carbs_per_100g' => (float) $food->carbs_per_100g,
            'fat_per_100g' => (float) $food->fat_per_100g,
        ])->values();

        $targetPayload = [
            'daily_calories' => (int) ($activeTarget?->daily_calories ?? 2100),
            'protein_g' => (float) ($activeTarget?->protein_g ?? 150),
            'carbs_g' => (float) ($activeTarget?->carbs_g ?? 210),
            'fat_g' => (float) ($activeTarget?->fat_g ?? 70),
        ];

        $mealTimeLabels = [
            'breakfast' => 'Sarapan',
            'lunch' => 'Makan Siang',
            'dinner' => 'Makan Malam',
            'snack' => 'Camilan',
        ];
    @endphp

    <div class="flex flex-col space-y-5">
        <!-- Interactive Search Input Section -->
        <div class="space-y-3">
            <form
                class="relative flex items-center gap-2"
                id="food-search-form"
                onsubmit="event.preventDefault(); submitUserSearch();"
            >
                <div class="relative flex-1 flex items-center">
                    <div class="absolute left-3.5 flex items-center pointer-events-none text-primary dark:text-[#34d399]">
                        <span class="material-symbols-outlined text-[22px]">search</span>
                    </div>
                    <input
                        aria-label="Cari makanan"
                        autocomplete="off"
                        class="w-full h-12 pl-11 pr-10 rounded-xl bg-surface-container-lowest dark:bg-[#1e293b] border border-outline-variant/60 dark:border-white/10 text-on-surface dark:text-white font-body-md text-body-md placeholder:text-on-surface-variant/60 dark:placeholder:text-[#94a3b8] focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 shadow-xs transition-all"
                        id="food-search-input"
                        placeholder="Ketik makanan lalu tekan Cari..."
                        type="text"
                        value="{{ $initialQuery }}"
                    >
                    <button
                        aria-label="Hapus kata kunci"
                        class="absolute right-2 w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8] hover:text-on-surface dark:hover:text-white hover:bg-surface-container dark:hover:bg-[#0f172a] transition-colors cursor-pointer"
                        id="clear-search-btn"
                        type="button"
                    >
                        <span class="material-symbols-outlined text-[18px]">cancel</span>
                    </button>
                </div>

                <button
                    class="h-12 px-4 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold shadow-xs active:scale-95 transition-all shrink-0 flex items-center gap-1.5 cursor-pointer"
                    id="submit-search-btn"
                    type="submit"
                >
                    <span class="material-symbols-outlined text-[18px]">search</span>
                    <span>Cari</span>
                </button>
            </form>

            <!-- Meal Time Quick Selector Pill Row -->
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                @foreach ($mealTimeLabels as $timeKey => $timeLabel)
                    <button
                        class="meal-slot-pill px-3 py-1.5 rounded-full font-label-md text-label-md whitespace-nowrap transition-all cursor-pointer"
                        data-meal-time="{{ $timeKey }}"
                        onclick="setPreferredMealTime('{{ $timeKey }}')"
                        type="button"
                    >
                        {{ $timeLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Post-Save Banner Shortcut -->
        <div class="hidden p-3.5 rounded-2xl bg-secondary-container/50 dark:bg-[#10b981]/20 border border-primary-container/35 flex items-center justify-between gap-3" id="saved-banner">
            <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined material-symbols-filled text-primary dark:text-[#34d399] text-[20px] shrink-0">check_circle</span>
                <span class="font-body-sm text-body-sm text-on-surface dark:text-white font-semibold truncate" id="saved-banner-text">Tercatat ke log harian!</span>
            </div>
            <a
                class="px-3 py-1.5 rounded-xl bg-primary-container text-on-primary font-label-sm text-label-sm font-bold shrink-0"
                href="{{ route('client.dashboard', ['date' => $selectedDate]) }}"
            >
                Lihat Beranda
            </a>
        </div>

        <!-- Search Results List Section (UC-03) -->
        <section class="flex flex-col space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h1 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold">Katalog Makanan</h1>
                    <span class="px-2 py-0.5 rounded-full bg-secondary-container/45 dark:bg-[#10b981]/20 text-on-secondary-container dark:text-[#34d399] font-label-sm text-label-sm font-bold" id="search-source-badge">
                        Singgahan Lokal
                    </span>
                </div>
                <span class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]" id="results-count-label">
                    {{ $foodsPayload->count() }} Ditemukan
                </span>
            </div>

            <div class="flex flex-col gap-2.5" id="search-results-container">
                <!-- Rendered dynamically from initial payload & live API search -->
            </div>
        </section>
    </div>

    <!-- Slide-Up Bottom Sheet Modal: Atur Porsi & Waktu (UC-04 & Bab 3.3) -->
    <div
        aria-hidden="true"
        class="fixed inset-0 z-50 bg-black/55 backdrop-blur-xs hidden items-end justify-center"
        id="portion-sheet-backdrop"
    >
        <div
            class="w-full max-w-md max-h-[88vh] rounded-t-3xl bg-surface-container-lowest dark:bg-[#1e293b] border-t border-outline-variant/40 dark:border-white/10 shadow-2xl flex flex-col overflow-hidden"
            onclick="event.stopPropagation();"
        >
            <!-- Handle Bar -->
            <div class="w-full flex justify-center pt-3 pb-1 shrink-0">
                <div class="w-12 h-1.5 rounded-full bg-outline-variant dark:bg-white/20"></div>
            </div>

            <!-- Sheet Header -->
            <div class="px-4 pt-1 pb-3 flex items-start justify-between border-b border-outline-variant/30 dark:border-white/10 shrink-0">
                <div class="pr-2 min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-secondary-container dark:bg-[#10b981]/20 text-on-secondary-container dark:text-[#34d399] font-label-sm text-label-sm font-bold">
                            <span class="material-symbols-outlined text-[12px]">verified</span>
                            <span id="sheet-provider-badge">Terverifikasi</span>
                        </span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8]" id="sheet-base-kcal">100g = 165 kkal</span>
                    </div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface dark:text-white font-bold leading-tight" id="sheet-food-name">
                        Dada Ayam Panggang
                    </h2>
                    <div class="flex items-center gap-2 mt-1 font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8]">
                        <span class="text-primary dark:text-[#34d399] font-bold" id="sheet-base-prot">P: 31g</span>
                        <span>•</span>
                        <span class="text-tertiary dark:text-[#fbbf24] font-bold" id="sheet-base-carbs">K: 0g</span>
                        <span>•</span>
                        <span class="font-bold" id="sheet-base-fat">L: 3.6g</span>
                    </div>
                </div>
                <button
                    aria-label="Tutup panel porsi"
                    class="w-9 h-9 rounded-full bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container flex items-center justify-center text-on-surface-variant dark:text-[#94a3b8] shrink-0 cursor-pointer"
                    onclick="closePortionSheet()"
                    type="button"
                >
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Sheet Scrollable Body -->
            <div class="px-4 py-4 flex flex-col gap-3.5 overflow-y-auto no-scrollbar pb-7">
                <!-- Atur Porsi & Waktu Card -->
                <div class="flex flex-col gap-3 bg-surface-container-low/50 dark:bg-[#0f172a] rounded-2xl p-3.5 border border-outline-variant/30 dark:border-white/5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <div class="w-6 h-6 rounded-lg bg-primary-container/15 flex items-center justify-center text-primary dark:text-[#34d399]">
                                <span class="material-symbols-outlined text-[16px]">tune</span>
                            </div>
                            <span class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold">Atur Porsi &amp; Waktu</span>
                        </div>
                        <span class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8]">Standar gram (g)</span>
                    </div>

                    <!-- Gram Stepper & Direct Input -->
                    <div class="flex items-center justify-between rounded-xl px-3 py-2 bg-surface-container-lowest dark:bg-[#1e293b] border border-outline-variant/40 dark:border-white/10">
                        <button
                            aria-label="Kurangi 10 gram"
                            class="w-10 h-10 rounded-lg bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container text-on-surface dark:text-white flex items-center justify-center active:scale-95 transition-all cursor-pointer"
                            onclick="adjustGrams(-10)"
                            type="button"
                        >
                            <span class="material-symbols-outlined text-[20px]">remove</span>
                        </button>

                        <div class="flex items-baseline justify-center gap-1">
                            <input
                                aria-label="Berat porsi dalam gram"
                                class="w-24 text-center bg-transparent border-0 p-0 font-display-lg-mobile text-display-lg-mobile font-extrabold text-primary dark:text-[#34d399] focus:outline-none focus:ring-0"
                                id="portion-grams-input"
                                max="5000"
                                min="1"
                                step="5"
                                type="number"
                                value="150"
                            >
                            <span class="font-label-lg text-label-lg text-on-surface-variant dark:text-[#94a3b8] font-bold">gram</span>
                        </div>

                        <button
                            aria-label="Tambah 10 gram"
                            class="w-10 h-10 rounded-lg bg-surface-container-low dark:bg-[#0f172a] hover:bg-surface-container text-on-surface dark:text-white flex items-center justify-center active:scale-95 transition-all cursor-pointer"
                            onclick="adjustGrams(10)"
                            type="button"
                        >
                            <span class="material-symbols-outlined text-[20px]">add</span>
                        </button>
                    </div>

                    <!-- Quick Preset Chips -->
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                        <button class="preset-chip px-3 py-1.5 rounded-lg bg-surface-container-lowest dark:bg-[#1e293b] text-on-surface dark:text-white font-label-md text-label-md font-semibold cursor-pointer" onclick="setGrams(100)" type="button">100g</button>
                        <button class="preset-chip px-3 py-1.5 rounded-lg bg-primary-container text-on-primary font-label-md text-label-md font-bold cursor-pointer" onclick="setGrams(150)" type="button">150g</button>
                        <button class="preset-chip px-3 py-1.5 rounded-lg bg-surface-container-lowest dark:bg-[#1e293b] text-on-surface dark:text-white font-label-md text-label-md font-semibold cursor-pointer" onclick="setGrams(200)" type="button">200g</button>
                        <button class="px-2.5 py-1.5 rounded-lg bg-secondary-container/40 dark:bg-[#10b981]/20 text-secondary dark:text-[#34d399] font-label-md text-label-md font-bold cursor-pointer" onclick="adjustGrams(25)" type="button">+25g</button>
                        <button class="px-2.5 py-1.5 rounded-lg bg-secondary-container/40 dark:bg-[#10b981]/20 text-secondary dark:text-[#34d399] font-label-md text-label-md font-bold cursor-pointer" onclick="adjustGrams(50)" type="button">+50g</button>
                    </div>

                    <!-- Meal Time & Date Row -->
                    <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-outline-variant/30 dark:border-white/10">
                        <div>
                            <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="sheet-meal-time">WAKTU MAKAN</label>
                            <select
                                class="w-full h-10 px-3 rounded-xl bg-surface-container-lowest dark:bg-[#1e293b] border border-outline-variant/40 dark:border-white/10 font-label-md text-label-md text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                                id="sheet-meal-time"
                            >
                                @foreach ($mealTimeLabels as $timeKey => $timeLabel)
                                    <option @selected($selectedMealTime === $timeKey) value="{{ $timeKey }}">{{ $timeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] mb-1" for="sheet-consumed-date">TANGGAL</label>
                            <input
                                class="w-full h-10 px-3 rounded-xl bg-surface-container-lowest dark:bg-[#1e293b] border border-outline-variant/40 dark:border-white/10 font-label-md text-label-md text-on-surface dark:text-white focus:outline-none focus:border-primary-container"
                                id="sheet-consumed-date"
                                type="date"
                                value="{{ $selectedDate }}"
                            >
                        </div>
                    </div>
                </div>

                <!-- Live Calculation Dynamic Card (N_log = (W / 100) * N_100) -->
                <div class="rounded-2xl p-3.5 bg-surface-container-low/70 dark:bg-[#0f172a] border border-outline-variant/40 dark:border-white/5">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-primary-container"></span>
                            <span class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold">Hasil Kalkulasi Otomatis</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-surface-container-lowest dark:bg-[#1e293b] text-primary dark:text-[#34d399] font-label-sm text-label-sm font-extrabold" id="calc-portion-badge">
                            Porsi: 150g
                        </span>
                    </div>

                    <!-- Calories Row -->
                    <div class="flex justify-between p-3 rounded-xl bg-surface-container-lowest dark:bg-[#1e293b] mb-2.5 items-center border border-outline-variant/25 dark:border-white/5">
                        <span class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold">Total Energi</span>
                        <div class="flex items-baseline gap-1">
                            <span class="font-numeric-stat text-numeric-stat text-primary dark:text-[#34d399] font-extrabold" id="calc-kcal">248</span>
                            <span class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8] font-bold">kkal</span>
                        </div>
                    </div>

                    <!-- Macro 3-Cols -->
                    <div class="grid grid-cols-3 gap-2">
                        <div class="bg-surface-container-lowest dark:bg-[#1e293b] rounded-xl p-2.5 border border-outline-variant/20 dark:border-white/5">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8]">Protein</span>
                                <span class="w-2 h-2 rounded-full bg-primary-container"></span>
                            </div>
                            <div class="flex items-baseline gap-0.5">
                                <span class="font-label-lg text-label-lg text-on-surface dark:text-white font-extrabold" id="calc-prot">46.5</span>
                                <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8]">g</span>
                            </div>
                            <span class="text-[10px] text-on-surface-variant dark:text-[#94a3b8] block mt-0.5" id="calc-prot-pct">31% harian</span>
                        </div>

                        <div class="bg-surface-container-lowest dark:bg-[#1e293b] rounded-xl p-2.5 border border-outline-variant/20 dark:border-white/5">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8]">Karbo</span>
                                <span class="w-2 h-2 rounded-full bg-tertiary-container"></span>
                            </div>
                            <div class="flex items-baseline gap-0.5">
                                <span class="font-label-lg text-label-lg text-on-surface dark:text-white font-extrabold" id="calc-carbs">0</span>
                                <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8]">g</span>
                            </div>
                            <span class="text-[10px] text-on-surface-variant dark:text-[#94a3b8] block mt-0.5" id="calc-carbs-pct">0% harian</span>
                        </div>

                        <div class="bg-surface-container-lowest dark:bg-[#1e293b] rounded-xl p-2.5 border border-outline-variant/20 dark:border-white/5">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8]">Lemak</span>
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                            </div>
                            <div class="flex items-baseline gap-0.5">
                                <span class="font-label-lg text-label-lg text-on-surface dark:text-white font-extrabold" id="calc-fat">5.4</span>
                                <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8]">g</span>
                            </div>
                            <span class="text-[10px] text-on-surface-variant dark:text-[#94a3b8] block mt-0.5" id="calc-fat-pct">8% harian</span>
                        </div>
                    </div>
                </div>

                <!-- Action Save Button -->
                <button
                    class="w-full py-3.5 px-4 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold flex items-center justify-between shadow-md active:scale-[0.98] transition-all cursor-pointer"
                    id="save-log-btn"
                    onclick="submitMealLog()"
                    type="button"
                >
                    <span>Simpan ke Log Harian</span>
                    <span class="py-1 px-2.5 rounded-lg bg-white/20 font-label-md text-label-md font-extrabold" id="save-btn-kcal">+248 KKAL</span>
                </button>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            let foodsList = @json($foodsPayload);
            const activeTarget = @json($targetPayload);
            const mealLabels = @json($mealTimeLabels);

            let currentFood = null;
            let preferredMealTime = @json($selectedMealTime);
            let searchTimer = null;

            const searchInput = document.getElementById('food-search-input');
            const clearBtn = document.getElementById('clear-search-btn');
            const resultsContainer = document.getElementById('search-results-container');
            const resultsCountLabel = document.getElementById('results-count-label');
            const backdrop = document.getElementById('portion-sheet-backdrop');
            const gramsInput = document.getElementById('portion-grams-input');
            const sheetMealTime = document.getElementById('sheet-meal-time');
            const sheetDate = document.getElementById('sheet-consumed-date');

            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str ?? '';
                return div.innerHTML;
            }

            window.setPreferredMealTime = function (mealTime) {
                preferredMealTime = mealTime;
                if (sheetMealTime) sheetMealTime.value = mealTime;
                document.querySelectorAll('.meal-slot-pill').forEach((pill) => {
                    const active = pill.getAttribute('data-meal-time') === mealTime;
                    pill.className = active
                        ? 'meal-slot-pill px-3.5 py-1.5 rounded-full font-label-md text-label-md whitespace-nowrap bg-primary-container text-on-primary font-bold shadow-xs transition-all cursor-pointer'
                        : 'meal-slot-pill px-3.5 py-1.5 rounded-full font-label-md text-label-md whitespace-nowrap bg-surface-container-lowest dark:bg-[#1e293b] text-on-surface-variant dark:text-[#94a3b8] border border-outline-variant/40 dark:border-white/10 transition-all cursor-pointer';
                });
            };

            function renderFoodCards() {
                resultsCountLabel.textContent = `${foodsList.length} Ditemukan`;

                if (foodsList.length === 0) {
                    const q = (searchInput.value || '').trim();
                    const canSearchApi = q.length >= 3;
                    resultsContainer.innerHTML = `
                        <div class="p-7 rounded-2xl bg-surface-container-lowest dark:bg-[#1e293b] border border-outline-variant/30 dark:border-white/5 text-center space-y-3">
                            <span class="material-symbols-outlined text-[36px] text-outline">restaurant</span>
                            <div>
                                <p class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold">Belum ada di data lokal</p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant dark:text-[#94a3b8] mt-1">
                                    ${canSearchApi ? `Tekan tombol <strong>Cari</strong> untuk mengambil "${escapeHtml(q)}" dari API Nutrisi dan menyimpannya ke data lokal.` : 'Ketik minimal 3 huruf lalu tekan tombol Cari.'}
                                </p>
                            </div>
                            ${canSearchApi ? `
                                <button
                                    type="button"
                                    onclick="performFoodSearch(document.getElementById('food-search-input').value, { localOnly: false })"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary-container text-on-primary font-label-md text-label-md font-bold cursor-pointer"
                                >
                                    <span class="material-symbols-outlined text-[17px]">cloud_download</span>
                                    <span>Cari "${escapeHtml(q)}" di API Nutrisi</span>
                                </button>
                            ` : ''}
                        </div>
                    `;
                    return;
                }

                resultsContainer.innerHTML = foodsList.map((food) => {
                    const isSelected = currentFood && currentFood.id === food.id;
                    const providerLabel = food.provider_label || 'Singgahan Lokal';
                    const badgeClass = food.provider === 'fatsecret'
                        ? 'bg-sky-100 dark:bg-sky-500/20 text-sky-800 dark:text-sky-300'
                        : 'bg-secondary-container/55 dark:bg-[#10b981]/20 text-on-secondary-container dark:text-[#34d399]';

                    return `
                        <button
                            type="button"
                            onclick="openPortionSheet(${food.id})"
                            class="w-full text-left cursor-pointer rounded-2xl bg-surface-container-lowest dark:bg-[#1e293b] p-3.5 card-elevation border ${isSelected ? 'border-2 border-primary-container' : 'border-outline-variant/35 dark:border-white/5'} hover:border-primary-container transition-all relative overflow-hidden"
                        >
                            ${isSelected ? '<div class="absolute top-0 left-0 bottom-0 w-1.5 bg-primary-container"></div>' : ''}
                            <div class="flex items-center justify-between gap-3 ${isSelected ? 'pl-1.5' : ''}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-12 h-12 rounded-xl bg-secondary-container/35 dark:bg-[#0f172a] flex items-center justify-center text-primary dark:text-[#34d399] shrink-0">
                                        <span class="material-symbols-outlined text-[22px]">nutrition</span>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full ${badgeClass} font-label-sm text-label-sm font-bold mb-1">
                                            <span class="material-symbols-outlined text-[11px]">verified</span> ${escapeHtml(providerLabel)} • 100g
                                        </span>
                                        <h3 class="font-label-lg text-label-lg text-on-surface dark:text-white font-bold truncate">${escapeHtml(food.name)}</h3>
                                        <p class="font-label-md text-label-md text-on-surface-variant dark:text-[#94a3b8] mt-0.5">
                                            P: ${food.protein_per_100g}g • K: ${food.carbs_per_100g}g • L: ${food.fat_per_100g}g
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-numeric-stat text-headline-sm text-primary dark:text-[#34d399] font-extrabold block">${Math.round(food.kcal_per_100g)}</span>
                                    <span class="font-label-sm text-label-sm text-on-surface-variant dark:text-[#94a3b8] uppercase">kkal</span>
                                </div>
                            </div>
                        </button>
                    `;
                }).join('');

                const q = (searchInput.value || '').trim();
                if (q.length >= 3) {
                    resultsContainer.insertAdjacentHTML('beforeend', `
                        <button
                            type="button"
                            onclick="performFoodSearch(document.getElementById('food-search-input').value, { localOnly: false, forceRefresh: true })"
                            class="w-full py-2.5 px-4 rounded-xl bg-surface-container-low dark:bg-[#1e293b] hover:bg-surface-container text-primary dark:text-[#34d399] border border-dashed border-primary-container/40 font-label-md text-label-md font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer mt-1"
                        >
                            <span class="material-symbols-outlined text-[17px]">cloud_sync</span>
                            <span>Tidak menemukan yang cocok? Cari "${escapeHtml(q)}" di API Nutrisi</span>
                        </button>
                    `);
                }
            }

            window.performFoodSearch = async function (query, opts = {}) {
                const localOnly = opts.localOnly ?? true;
                const forceRefresh = opts.forceRefresh ?? false;

                try {
                    const params = new URLSearchParams({ q: query || '' });
                    if (localOnly) params.set('local_only', '1');
                    if (forceRefresh) params.set('refresh', '1');

                    const data = await window.nutriCoachApi(`/api/foods/search?${params.toString()}`);
                    foodsList = data.foods || [];

                    const sourceBadge = document.getElementById('search-source-badge');
                    if (sourceBadge) {
                        const sourceLabels = {
                            edamam_api: 'Live Sync • Edamam',
                            fatsecret_api: 'Live Sync • FatSecret',
                            rate_limited_local: 'Limit API • Data Lokal',
                            local_fallback: 'Fallback Lokal',
                            local_cache: 'Data Lokal',
                        };
                        sourceBadge.textContent = sourceLabels[data.source] || 'Data Lokal';
                    }

                    if (data.rate_limited) {
                        window.showNutriToast('Batas pemanggilan API nutrisi tercapai. Menampilkan data lokal.', true);
                    } else if (!localOnly && data.cached_new_items > 0) {
                        window.showNutriToast(`${data.cached_new_items} item dari API disimpan ke data lokal!`);
                    }

                    renderFoodCards();
                } catch (err) {
                    window.showNutriToast(err.message, true);
                }
            };

            window.submitUserSearch = function () {
                clearTimeout(searchTimer);
                const q = (searchInput.value || '').trim();
                if (q.length > 0 && q.length < 3) {
                    window.showNutriToast('Ketik minimal 3 huruf untuk mencari.', true);
                    window.performFoodSearch(q, { localOnly: true });
                    return;
                }
                // Tetap cek lokal dulu di server; server hanya panggil API jika lokal belum punya hasil
                window.performFoodSearch(q, { localOnly: false, forceRefresh: false });
            };

            window.openPortionSheet = function (foodId) {
                const found = foodsList.find((f) => f.id === foodId);
                if (!found) return;

                currentFood = found;
                renderFoodCards();

                document.getElementById('sheet-food-name').textContent = found.name;
                document.getElementById('sheet-provider-badge').textContent = found.provider_label || 'Singgahan Lokal';
                document.getElementById('sheet-base-kcal').textContent = `100g = ${Math.round(found.kcal_per_100g)} kkal`;
                document.getElementById('sheet-base-prot').textContent = `P: ${found.protein_per_100g}g`;
                document.getElementById('sheet-base-carbs').textContent = `K: ${found.carbs_per_100g}g`;
                document.getElementById('sheet-base-fat').textContent = `L: ${found.fat_per_100g}g`;

                sheetMealTime.value = preferredMealTime;
                recalculateNutrients();

                backdrop.classList.remove('hidden');
                backdrop.classList.add('flex');
            };

            window.closePortionSheet = function () {
                backdrop.classList.add('hidden');
                backdrop.classList.remove('flex');
            };

            backdrop.addEventListener('click', window.closePortionSheet);

            // Rumus Bab 3.3: N_log = (W / 100) * N_100
            function recalculateNutrients() {
                if (!currentFood) return;
                let weight = parseFloat(gramsInput.value);
                if (isNaN(weight) || weight <= 0) weight = 100;

                const ratio = weight / 100.0;
                const kcal = Math.round(ratio * currentFood.kcal_per_100g);
                const prot = parseFloat((ratio * currentFood.protein_per_100g).toFixed(1));
                const carbs = parseFloat((ratio * currentFood.carbs_per_100g).toFixed(1));
                const fat = parseFloat((ratio * currentFood.fat_per_100g).toFixed(1));

                document.getElementById('calc-portion-badge').textContent = `Porsi: ${weight}g`;
                document.getElementById('calc-kcal').textContent = kcal.toLocaleString('id-ID');
                document.getElementById('calc-prot').textContent = prot;
                document.getElementById('calc-carbs').textContent = carbs;
                document.getElementById('calc-fat').textContent = fat;
                document.getElementById('save-btn-kcal').textContent = `+${kcal.toLocaleString('id-ID')} KKAL`;

                const protPct = activeTarget.protein_g > 0 ? Math.round((prot / activeTarget.protein_g) * 100) : 0;
                const carbsPct = activeTarget.carbs_g > 0 ? Math.round((carbs / activeTarget.carbs_g) * 100) : 0;
                const fatPct = activeTarget.fat_g > 0 ? Math.round((fat / activeTarget.fat_g) * 100) : 0;

                document.getElementById('calc-prot-pct').textContent = `${protPct}% harian`;
                document.getElementById('calc-carbs-pct').textContent = `${carbsPct}% harian`;
                document.getElementById('calc-fat-pct').textContent = `${fatPct}% harian`;

                document.querySelectorAll('.preset-chip').forEach((chip) => {
                    const active = chip.textContent.trim() === `${weight}g`;
                    chip.className = active
                        ? 'preset-chip px-3 py-1.5 rounded-lg bg-primary-container text-on-primary font-label-md text-label-md font-bold cursor-pointer'
                        : 'preset-chip px-3 py-1.5 rounded-lg bg-surface-container-lowest dark:bg-[#1e293b] text-on-surface dark:text-white font-label-md text-label-md font-semibold cursor-pointer';
                });
            }

            window.setGrams = function (val) {
                gramsInput.value = val;
                recalculateNutrients();
            };

            window.adjustGrams = function (delta) {
                const cur = parseFloat(gramsInput.value) || 100;
                gramsInput.value = Math.max(5, Math.min(5000, Math.round(cur + delta)));
                recalculateNutrients();
            };

            gramsInput.addEventListener('input', recalculateNutrients);

            window.submitMealLog = async function () {
                if (!currentFood) return;
                const btn = document.getElementById('save-log-btn');
                const weight = parseFloat(gramsInput.value) || 100;
                const mealTime = sheetMealTime.value;
                const consumedAt = sheetDate.value;

                btn.disabled = true;
                try {
                    const res = await window.nutriCoachApi('/api/meal-logs', {
                        method: 'POST',
                        body: JSON.stringify({
                            food_item_id: currentFood.id,
                            serving_grams: weight,
                            meal_time: mealTime,
                            consumed_at: consumedAt,
                        }),
                    });

                    closePortionSheet();
                    const mealName = mealLabels[mealTime] || mealTime;
                    const msg = `${weight}g ${currentFood.name} tercatat di ${mealName}!`;
                    window.showNutriToast(msg);

                    const banner = document.getElementById('saved-banner');
                    const bannerText = document.getElementById('saved-banner-text');
                    if (banner && bannerText) {
                        const rem = res.daily_summary?.remaining?.calories;
                        bannerText.textContent = rem !== undefined && rem !== null
                            ? `${msg} (Sisa: ${Math.round(rem).toLocaleString('id-ID')} kkal)`
                            : msg;
                        banner.classList.remove('hidden');
                    }
                } catch (err) {
                    window.showNutriToast(err.message, true);
                } finally {
                    btn.disabled = false;
                }
            };

            // Saat mengetik biasa, HANYA filter data lokal (local_only=1) agar API eksternal tidak terpanggil per huruf
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    window.performFoodSearch(searchInput.value, { localOnly: true });
                }, 200);
            });

            clearBtn.addEventListener('click', () => {
                searchInput.value = '';
                searchInput.focus();
                window.performFoodSearch('', { localOnly: true });
            });

            setPreferredMealTime(preferredMealTime);
            renderFoodCards();
        </script>
    @endpush
</x-layouts.client>
