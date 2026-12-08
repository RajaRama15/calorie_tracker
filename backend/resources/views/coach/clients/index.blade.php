<x-layouts.coach activeNav="clients" breadcrumb="Ringkasan & Daftar Atlet" title="Ringkasan & Daftar Atlet">
    @php
        $kpis = $dashboard['kpis'];
        $clients = $dashboard['clients'];

        $goalLabels = [
            'cutting' => 'Cutting',
            'maintenance' => 'Maintenance',
            'bulking' => 'Bulking',
        ];

        $filterTabs = [
            'all' => 'Semua Atlet',
            'low_protein' => 'Kurang Protein',
            'over_calories' => 'Kelebihan Kalori',
            'no_log' => 'Belum Catat Hari Ini',
        ];
    @endphp

    <!-- Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface">Ringkasan &amp; Daftar Atlet</h1>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                Pantau kepatuhan nutrisi harian dan deteksi deviasi target kalori maupun makro atlet binaan Anda.
            </p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            @if ($kpis['inactive_clients_count'] > 0 || $currentStatus !== 'active')
                <div class="inline-flex rounded-xl bg-surface-container-lowest p-1 border border-outline-variant/40 shadow-xs">
                    <a
                        class="px-3 py-1.5 rounded-lg font-label-md text-label-md transition-colors {{ $currentStatus === 'active' ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:text-on-surface' }}"
                        href="{{ route('coach.clients.index', ['status' => 'active', 'filter' => $currentFilter, 'search' => $currentSearch ?: null]) }}"
                    >
                        Aktif ({{ $kpis['active_clients_count'] }})
                    </a>
                    <a
                        class="px-3 py-1.5 rounded-lg font-label-md text-label-md transition-colors {{ $currentStatus === 'inactive' ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:text-on-surface' }}"
                        href="{{ route('coach.clients.index', ['status' => 'inactive', 'search' => $currentSearch ?: null]) }}"
                    >
                        Non-Aktif ({{ $kpis['inactive_clients_count'] }})
                    </a>
                </div>
            @endif
            <div class="font-label-md text-label-md text-on-surface-variant bg-surface-container-lowest px-4 py-2 rounded-xl border border-outline-variant/40 shadow-xs">
                {{ now()->locale('id')->translatedFormat('d M Y • H:i') }} WIB
            </div>
        </div>
    </div>

    <!-- 1) 3 Kartu Ringkasan KPI -->
    <section aria-label="Ringkasan KPI" class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- KPI 1: Total Atlet Binaan -->
        <div class="bg-surface-container-lowest rounded-xl p-6 border border-outline-variant/40 card-elevation flex items-start justify-between">
            <div>
                <p class="font-label-md text-label-md text-on-surface-variant">Total Atlet Binaan</p>
                <p class="font-numeric-stat text-numeric-stat text-on-surface mt-2">{{ $kpis['active_clients_count'] }} Atlet</p>
                <p class="font-body-sm text-body-sm text-primary mt-2 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">trending_up</span>
                    <span>
                        @if ($kpis['inactive_clients_count'] > 0)
                            Aktif (+{{ $kpis['inactive_clients_count'] }} akun non-aktif)
                        @else
                            Seluruh atlet binaan aktif
                        @endif
                    </span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-surface-container-low text-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined">groups</span>
            </div>
        </div>

        <!-- KPI 2: Rata-rata Kepatuhan -->
        <div class="bg-surface-container-lowest rounded-xl p-6 border border-outline-variant/40 card-elevation flex items-start justify-between">
            <div>
                <p class="font-label-md text-label-md text-on-surface-variant">Rata-rata Kepatuhan (7 Hari)</p>
                <p class="font-numeric-stat text-numeric-stat text-primary mt-2">{{ number_format($kpis['average_adherence_pct'], 0, ',', '.') }}%</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-2 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-primary">verified</span>
                    <span>
                        {{ $kpis['average_adherence_pct'] >= 85 ? 'Target tim ≥ 85% tercapai' : 'Pantau konsistensi harian tim' }}
                    </span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-secondary-container/50 text-secondary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined material-symbols-filled">check_circle</span>
            </div>
        </div>

        <!-- KPI 3: Perlu Perhatian -->
        <div class="bg-surface-container-lowest rounded-xl p-6 border border-tertiary-fixed-dim/60 card-elevation flex items-start justify-between">
            <div>
                <p class="font-label-md text-label-md text-tertiary">Perlu Perhatian Hari Ini</p>
                <p class="font-numeric-stat text-numeric-stat text-tertiary mt-2">{{ $kpis['needs_attention_count'] }} Atlet</p>
                <p class="font-body-sm text-body-sm text-on-tertiary-fixed-variant mt-2 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-tertiary">warning</span>
                    <span>Deviasi kalori atau protein</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-tertiary-fixed text-tertiary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined material-symbols-filled">notifications_active</span>
            </div>
        </div>
    </section>

    <!-- 2) Baris Filter Peringatan Deviasi & Kolom Pencarian -->
    <section aria-label="Filter dan Pencarian Atlet" class="bg-surface-container-lowest rounded-xl p-4 border border-outline-variant/40 card-elevation flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($filterTabs as $filterKey => $filterLabel)
                @php
                    $isActiveChip = $currentFilter === $filterKey && $currentStatus === 'active';
                @endphp
                <a
                    class="px-4 py-2 rounded-full font-label-md text-label-md active:scale-[0.97] transition-all duration-200 {{ $isActiveChip ? 'bg-primary-container text-on-primary shadow-xs' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}"
                    href="{{ route('coach.clients.index', ['status' => 'active', 'filter' => $filterKey, 'search' => $currentSearch ?: null]) }}"
                >
                    {{ $filterLabel }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('coach.clients.index') }}" class="relative w-full lg:w-72" method="GET">
            <input name="status" type="hidden" value="{{ $currentStatus }}">
            <input name="filter" type="hidden" value="{{ $currentFilter }}">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
            <input
                aria-label="Cari nama atlet"
                class="w-full pl-10 pr-9 py-2 rounded-full bg-surface-container-low border border-outline-variant/40 font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:ring-2 focus:ring-primary-container focus:bg-surface-container-lowest transition-all"
                id="athlete-search"
                name="search"
                placeholder="Cari nama atlet..."
                type="text"
                value="{{ $currentSearch }}"
            >
            @if ($currentSearch !== '')
                <a
                    aria-label="Hapus pencarian"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface"
                    href="{{ route('coach.clients.index', ['status' => $currentStatus, 'filter' => $currentFilter]) }}"
                >
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </a>
            @endif
        </form>
    </section>

    <!-- 3) Tabel Daftar Atlet Binaan -->
    <section aria-label="Tabel Daftar Atlet Binaan" class="bg-surface-container-lowest rounded-xl border border-outline-variant/40 card-elevation overflow-hidden">
        <div class="px-6 py-4 border-b border-outline-variant/30 flex items-center justify-between">
            <h2 class="font-headline-sm text-headline-sm text-on-surface">Daftar Atlet Binaan</h2>
            <span class="font-label-md text-label-md text-on-surface-variant" id="athlete-count">
                Menampilkan {{ count($clients) }} atlet
            </span>
        </div>

        @if (count($clients) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container-low/60 border-b border-outline-variant/30">
                            <th class="py-3.5 px-6 font-label-md text-label-md text-on-surface-variant">Nama Atlet</th>
                            <th class="py-3.5 px-6 font-label-md text-label-md text-on-surface-variant">Program</th>
                            <th class="py-3.5 px-6 font-label-md text-label-md text-on-surface-variant">Asupan Kalori</th>
                            <th class="py-3.5 px-6 font-label-md text-label-md text-on-surface-variant">Protein</th>
                            <th class="py-3.5 px-6 font-label-md text-label-md text-on-surface-variant">Status</th>
                            <th class="py-3.5 px-6 font-label-md text-label-md text-on-surface-variant text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/25" id="athlete-table-body">
                        @foreach ($clients as $client)
                            @php
                                $target = $client['active_target'];
                                $intake = $client['today_intake'];
                                $adherence = $client['adherence'];
                                $badge = $client['status_badge'];

                                $calConsumed = number_format((float) $intake['calories'], 0, ',', '.');
                                $calTarget = $target ? number_format((int) $target['daily_calories'], 0, ',', '.') : '—';
                                $calPct = $adherence ? min(100, max(0, (float) $adherence['calorie_progress_pct'])) : 0;

                                $protConsumed = number_format((float) $intake['protein_g'], 0, ',', '.');
                                $protTarget = $target ? number_format((float) $target['protein_g'], 0, ',', '.') : '—';

                                $isOverCal = $badge === 'over_calories';
                                $isLowProt = in_array('low_protein', $client['warnings'], true);
                            @endphp
                            <tr class="athlete-row hover:bg-surface-container-low/40 transition-colors" data-name="{{ mb_strtolower($client['name']) }}">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <x-athlete-avatar :name="$client['name']" size="md" />
                                        <div>
                                            <p class="font-body-lg text-body-lg text-on-surface">{{ $client['name'] }}</p>
                                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                                @if ($client['last_logged_human'])
                                                    Terakhir catat: {{ $client['last_logged_human'] }}
                                                @else
                                                    Belum pernah mencatat makanan
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6">
                                    <span class="font-label-md text-label-md text-on-surface bg-surface-container-low px-3 py-1 rounded-lg">
                                        {{ $goalLabels[$client['goal']] ?? ucfirst((string) $client['goal']) }}
                                    </span>
                                </td>

                                <td class="py-4 px-6">
                                    <p class="font-body-md text-body-md font-semibold {{ $isOverCal ? 'text-error' : 'text-on-surface' }}">
                                        {{ $calConsumed }} / {{ $calTarget }} kkal
                                    </p>
                                    <div class="w-28 h-1.5 {{ $isOverCal ? 'bg-error-container' : 'bg-surface-container-low' }} rounded-full mt-1.5 overflow-hidden">
                                        <div
                                            class="h-full {{ $isOverCal ? 'bg-error' : 'bg-primary-container' }} rounded-full"
                                            style="width: {{ $calPct }}%;"
                                        ></div>
                                    </div>
                                </td>

                                <td class="py-4 px-6">
                                    <p class="font-body-md text-body-md {{ $isLowProt ? 'font-semibold text-tertiary' : 'text-on-surface-variant' }}">
                                        {{ $protConsumed }} / {{ $protTarget }}g
                                    </p>
                                </td>

                                <td class="py-4 px-6">
                                    @if ($badge === 'compliant')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md bg-secondary-container text-on-secondary-container">
                                            <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                            Patuh
                                        </span>
                                    @elseif ($badge === 'low_protein')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md bg-tertiary-fixed text-on-tertiary-fixed-variant">
                                            <span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span>
                                            Kurang Protein
                                        </span>
                                    @elseif ($badge === 'over_calories')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md bg-error-container text-on-error-container">
                                            <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                                            Kelebihan Kalori
                                        </span>
                                    @elseif ($badge === 'no_log')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md bg-surface-container text-on-surface-variant">
                                            <span class="w-1.5 h-1.5 rounded-full bg-outline"></span>
                                            Belum Catat
                                        </span>
                                    @elseif ($badge === 'inactive')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md bg-surface-container-high text-outline">
                                            <span class="w-1.5 h-1.5 rounded-full bg-outline"></span>
                                            Akun Non-Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md bg-surface-container-high text-primary">
                                            <span class="w-1.5 h-1.5 rounded-full bg-primary-container"></span>
                                            Berjalan
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-6 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if ($client['is_active'])
                                            <a
                                                class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors"
                                                href="{{ route('coach.settings.edit', ['client_id' => $client['client_profile_id']]) }}"
                                                title="Atur Target {{ $client['name'] }}"
                                            >
                                                <span class="material-symbols-outlined text-[18px]">tune</span>
                                            </a>
                                        @endif
                                        <a
                                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary-container/10 text-primary font-label-md text-label-md hover:bg-primary-container hover:text-on-primary active:scale-[0.97] transition-all duration-200"
                                            href="{{ route('coach.clients.analytics', $client['client_profile_id']) }}"
                                        >
                                            <span>Lihat Analitik</span>
                                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-14 px-6 text-center">
                <span class="material-symbols-outlined text-on-surface-variant text-[42px] mb-2">person_search</span>
                @if ($kpis['active_clients_count'] === 0 && $currentStatus === 'active')
                    <p class="font-headline-sm text-headline-sm text-on-surface">Belum ada atlet binaan yang terhubung</p>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-1 max-w-md mx-auto">
                        Bagikan kode referral unik Anda <strong class="text-primary">{{ $coach->referral_code }}</strong> kepada atlet saat mereka mendaftar di aplikasi seluler NutriCoach.
                    </p>
                @else
                    <p class="font-headline-sm text-headline-sm text-on-surface">Tidak ada atlet yang cocok</p>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                        Coba ubah kata kunci pencarian atau pilih filter status lainnya.
                    </p>
                    <a
                        class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-primary font-label-md text-label-md transition-colors"
                        href="{{ route('coach.clients.index') }}"
                    >
                        <span>Tampilkan Semua Atlet</span>
                    </a>
                @endif
            </div>
        @endif
    </section>
</x-layouts.coach>
