<x-layouts.coach activeNav="analytics" breadcrumb="Analitik Time-Series" title="Analitik Time-Series — {{ $analytics['client']['name'] }}">
    @php
        $client = $analytics['client'];
        $target = $analytics['active_target'];
        $summary = $analytics['summary'];
        $timeSeries = $analytics['time_series'];

        $goalLabels = [
            'cutting' => 'Cutting',
            'maintenance' => 'Maintenance',
            'bulking' => 'Bulking',
        ];

        $targetCal = (int) ($target['daily_calories'] ?? 0);
        $targetProt = (float) ($target['protein_g'] ?? 0);
        $avgCal = (float) $summary['average_calories'];
        $avgProt = (float) $summary['average_protein_g'];

        $avgCalPct = $targetCal > 0 ? round(($avgCal / $targetCal) * 100) : 0;
        $avgProtPct = $targetProt > 0 ? round(($avgProt / $targetProt) * 100) : 0;
        $protDiff = round($avgProt - $targetProt, 1);
        $isAvgProtLow = $targetProt > 0 && $avgProt < ($targetProt * 0.9);

        $tableRows = array_reverse($timeSeries);
    @endphp

    <!-- Athlete Header & Time Range Selector -->
    <section class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-4">
            <x-athlete-avatar :name="$client['name']" size="lg" />
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-headline-lg text-headline-lg text-on-surface">{{ $client['name'] }}</h1>
                    @if ($client['is_active'])
                        <span class="px-2.5 py-0.5 rounded-full bg-secondary-container/60 text-on-secondary-fixed-variant font-label-sm text-label-sm">
                            Aktif
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full bg-surface-container-high text-outline font-label-sm text-label-sm">
                            Non-Aktif
                        </span>
                    @endif

                    @if ($coachedClients->count() > 1)
                        <label class="sr-only" for="quick-athlete-switcher">Ganti Atlet</label>
                        <select
                            class="ml-1 rounded-lg border border-outline-variant/50 bg-surface-container-lowest px-2.5 py-1 font-label-md text-label-md text-on-surface focus:border-primary focus:outline-none cursor-pointer"
                            id="quick-athlete-switcher"
                            onchange="if(this.value) window.location.href=this.value;"
                        >
                            @foreach ($coachedClients as $optionClient)
                                <option
                                    @selected($optionClient->id === $clientProfile->id)
                                    value="{{ route('coach.clients.analytics', ['clientProfile' => $optionClient->id, 'days' => $days]) }}"
                                >
                                    Ganti: {{ $optionClient->user?->name }}{{ ! $optionClient->user?->is_active ? ' (Non-Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <p class="font-body-md text-body-md text-on-surface-variant mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span>Program: <strong class="font-semibold text-on-surface">{{ $goalLabels[$client['goal']] ?? ucfirst((string) $client['goal']) }}</strong></span>
                    <span>•</span>
                    <span>
                        Target:
                        <strong class="font-semibold text-on-surface">
                            {{ $target ? number_format($targetCal, 0, ',', '.') . ' kkal/hari' : 'Belum diatur' }}
                        </strong>
                    </span>
                    @if ($client['weight_kg'] || $client['height_cm'])
                        <span>•</span>
                        <strong class="font-semibold text-on-surface">
                            {{ $client['weight_kg'] ? number_format((float) $client['weight_kg'], 1, ',', '.') . ' kg' : '—' }}
                            /
                            {{ $client['height_cm'] ? number_format((float) $client['height_cm'], 0, ',', '.') . ' cm' : '—' }}
                        </strong>
                    @endif
                    @if ($client['is_active'])
                        <a
                            class="inline-flex items-center gap-1 text-primary font-label-md text-label-md hover:underline ml-1"
                            href="{{ route('coach.settings.edit', ['client_id' => $client['client_profile_id']]) }}"
                        >
                            <span class="material-symbols-outlined text-[15px]">tune</span>
                            <span>Ubah Target</span>
                        </a>
                    @endif
                </p>
            </div>
        </div>

        <!-- Time Range Selector -->
        <div aria-label="Pemilih Rentang Waktu" class="inline-flex items-center bg-surface-container-lowest border border-outline-variant/40 rounded-xl p-1 card-elevation self-start lg:self-auto" role="group">
            @foreach ([7, 14, 30] as $rangeOption)
                <a
                    class="px-3.5 py-1.5 rounded-lg font-label-md text-label-md transition-all duration-200 {{ $days === $rangeOption ? 'bg-primary-container text-on-primary shadow-xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    href="{{ route('coach.clients.analytics', ['clientProfile' => $clientProfile->id, 'days' => $rangeOption]) }}"
                >
                    {{ $rangeOption }} Hari
                </a>
            @endforeach
        </div>
    </section>

    <!-- 1) 3 Kartu Ringkasan Kepatuhan -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Card 1: Rata-rata Kalori -->
        <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-xl p-5 card-elevation flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant">Rata-rata Kalori</span>
                <span class="w-9 h-9 rounded-xl bg-primary-container/10 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">local_fire_department</span>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="font-numeric-stat text-numeric-stat text-on-surface">{{ number_format($avgCal, 0, ',', '.') }}</span>
                    <span class="font-body-md text-body-md text-on-surface-variant">
                        / {{ $targetCal > 0 ? number_format($targetCal, 0, ',', '.') : '—' }} kkal
                    </span>
                </div>
                <div class="mt-3 w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
                    <div class="h-full rounded-full {{ $avgCalPct > 105 ? 'bg-error' : 'bg-primary-container' }}" style="width: {{ min(100, max(0, $avgCalPct)) }}%;"></div>
                </div>
                <p class="font-body-sm text-body-sm {{ $avgCalPct > 105 ? 'text-error' : 'text-primary' }} mt-2 font-medium">
                    {{ $targetCal > 0 ? $avgCalPct . '% dari target harian' : 'Target kalori belum ditetapkan' }}
                </p>
            </div>
        </div>

        <!-- Card 2: Rata-rata Protein -->
        <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-xl p-5 card-elevation flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant">Rata-rata Protein</span>
                @if ($targetProt > 0)
                    @if ($isAvgProtLow)
                        <span class="px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed-variant font-label-sm text-label-sm">
                            Kurang
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-secondary-container/60 text-on-secondary-container font-label-sm text-label-sm">
                            Tercapai
                        </span>
                    @endif
                @endif
            </div>
            <div>
                <div class="flex items-baseline gap-1.5">
                    <span class="font-numeric-stat text-numeric-stat text-on-surface">{{ number_format($avgProt, 0, ',', '.') }}g</span>
                    <span class="font-body-md text-body-md text-on-surface-variant">
                        / {{ $targetProt > 0 ? number_format($targetProt, 0, ',', '.') . 'g' : '—' }}
                    </span>
                </div>
                <div class="mt-3 w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
                    <div class="h-full rounded-full {{ $isAvgProtLow ? 'bg-tertiary-container' : 'bg-primary-container' }}" style="width: {{ min(100, max(0, $avgProtPct)) }}%;"></div>
                </div>
                <p class="font-body-sm text-body-sm {{ $isAvgProtLow ? 'text-tertiary' : 'text-primary' }} mt-2 font-medium">
                    @if ($targetProt <= 0)
                        Target protein belum ditetapkan
                    @elseif ($protDiff < 0)
                        Defisit {{ number_format(abs($protDiff), 0, ',', '.') }}g/hari dari target
                    @else
                        Tercapai (+{{ number_format($protDiff, 0, ',', '.') }}g/hari dari target)
                    @endif
                </p>
            </div>
        </div>

        <!-- Card 3: Skor Kepatuhan -->
        <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-xl p-5 card-elevation flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant">Skor Kepatuhan</span>
                <span class="w-9 h-9 rounded-xl bg-secondary-container/40 text-secondary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                </span>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="font-numeric-stat text-numeric-stat text-on-surface">{{ number_format((float) $summary['adherence_score_pct'], 0, ',', '.') }}%</span>
                    <span class="font-body-md text-body-md text-on-surface-variant">• {{ $summary['compliant_days'] }}/{{ $days }} Hari</span>
                </div>
                <div class="mt-3 w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
                    <div class="h-full rounded-full bg-primary" style="width: {{ min(100, max(0, (float) $summary['adherence_score_pct'])) }}%;"></div>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-2">
                    Tercatat pada {{ $summary['logged_days'] }} dari {{ $days }} hari pemantauan
                </p>
            </div>
        </div>
    </section>

    <!-- 2) Kartu Grafik Deret Waktu (Time-Series) Asupan Kalori vs Garis Target -->
    <section class="bg-surface-container-lowest border border-outline-variant/40 rounded-xl p-6 card-elevation">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Asupan Kalori vs Garis Target ({{ $days }} Hari)</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                    Perbandingan asupan kalori harian terhadap target {{ $targetCal > 0 ? number_format($targetCal, 0, ',', '.') . ' kkal' : 'harian' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-5">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-xs bg-primary-container inline-block"></span>
                    <span class="font-label-md text-label-md text-on-surface-variant">Tepat / Sesuai</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-xs bg-tertiary-container inline-block"></span>
                    <span class="font-label-md text-label-md text-on-surface-variant">Deviasi Makro/Kalori</span>
                </div>
                @if ($targetCal > 0)
                    <div class="flex items-center gap-2">
                        <span class="w-4 border-t-2 border-dashed border-tertiary inline-block"></span>
                        <span class="font-label-md text-label-md text-on-surface-variant">Target ({{ number_format($targetCal, 0, ',', '.') }} kkal)</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Chart Container -->
        <div class="relative h-64 w-full pt-4 pb-8 pl-12 pr-2">
            <!-- Y-Axis Labels -->
            <div class="absolute left-0 top-4 bottom-8 flex flex-col justify-between text-right pr-2 font-label-sm text-label-sm text-on-surface-variant">
                @foreach ($chartScale['y_labels'] as $yLabel)
                    <span>{{ number_format((int) $yLabel, 0, ',', '.') }}</span>
                @endforeach
            </div>

            <!-- Grid Lines & Target Line -->
            <div class="relative h-full w-full border-l border-b border-outline-variant/50">
                <div class="absolute inset-x-0 top-0 border-t border-outline-variant/25"></div>
                <div class="absolute inset-x-0 top-1/3 border-t border-outline-variant/20"></div>
                <div class="absolute inset-x-0 top-2/3 border-t border-outline-variant/20"></div>

                @if ($targetCal > 0)
                    <div class="absolute inset-x-0 border-t-2 border-dashed border-tertiary z-10 pointer-events-none" style="top: {{ $chartScale['target_top_pct'] }}%;">
                        <span class="absolute -top-5 right-0 px-2 py-0.5 rounded-sm bg-tertiary-fixed text-on-tertiary-fixed-variant font-label-sm text-label-sm">
                            Target: {{ number_format($targetCal, 0, ',', '.') }} kkal
                        </span>
                    </div>
                @endif

                <!-- Dynamic Time-Series Bars -->
                <div
                    class="relative h-full w-full grid gap-1.5 sm:gap-2 items-end px-1.5 sm:px-2 z-20"
                    style="grid-template-columns: repeat({{ count($timeSeries) }}, minmax(0, 1fr));"
                >
                    @foreach ($timeSeries as $idx => $point)
                        @php
                            $scaleRange = max(1, $chartScale['max'] - $chartScale['min']);
                            $heightPct = $point['entries_count'] > 0
                                ? max(8, min(100, round((($point['calories'] - $chartScale['min']) / $scaleRange) * 100, 1)))
                                : 4;

                            $barColor = match ($point['status']) {
                                'no_log' => 'bg-surface-container-highest/70',
                                'over_calories' => 'bg-error',
                                'low_protein', 'under_calories' => 'bg-tertiary-container',
                                default => 'bg-primary-container',
                            };

                            $showXLabel = $days <= 14 || ($idx % 2 === 0) || $point['is_today'];
                        @endphp
                        <div class="group relative flex flex-col items-center justify-end h-full">
                            <div class="opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute -top-10 z-30 px-2.5 py-1 rounded-lg bg-inverse-surface text-inverse-on-surface font-label-sm text-label-sm whitespace-nowrap pointer-events-none shadow-md">
                                {{ $point['label_short'] }}: {{ number_format((float) $point['calories'], 0, ',', '.') }} kkal • P: {{ number_format((float) $point['protein_g'], 0, ',', '.') }}g
                            </div>
                            <div
                                class="w-full max-w-[26px] rounded-t-lg {{ $barColor }} hover:opacity-85 transition-all duration-200"
                                style="height: {{ $heightPct }}%;"
                            ></div>
                            @if ($showXLabel)
                                <span class="absolute -bottom-6 font-label-sm text-label-sm {{ $point['is_today'] ? 'text-primary font-extrabold' : 'text-on-surface-variant' }} whitespace-nowrap">
                                    {{ $point['is_today'] ? 'Hari Ini' : explode(' ', $point['label_short'])[0] }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- 3) Tabel Distribusi Makronutrisi Harian -->
    <section class="bg-surface-container-lowest border border-outline-variant/40 rounded-xl card-elevation overflow-hidden">
        <div class="p-6 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Distribusi Makronutrisi Harian</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                    Rincian asupan kalori, protein, karbohidrat, dan lemak harian dari agregasi log makanan atlet
                </p>
            </div>
            <span class="font-label-md text-label-md text-on-surface-variant">Menampilkan {{ $days }} hari terakhir</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low/70 border-y border-outline-variant/30">
                        <th class="py-3 px-6 font-label-md text-label-md text-on-surface-variant">Tanggal</th>
                        <th class="py-3 px-6 font-label-md text-label-md text-on-surface-variant">Kalori</th>
                        <th class="py-3 px-6 font-label-md text-label-md text-on-surface-variant">Protein</th>
                        <th class="py-3 px-6 font-label-md text-label-md text-on-surface-variant">Karbohidrat</th>
                        <th class="py-3 px-6 font-label-md text-label-md text-on-surface-variant">Lemak</th>
                        <th class="py-3 px-6 font-label-md text-label-md text-on-surface-variant">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/25 font-body-md text-body-md">
                    @foreach ($tableRows as $row)
                        @php
                            $rowLowProtein = $row['status'] === 'low_protein';
                            $rowOverCal = $row['status'] === 'over_calories';
                        @endphp
                        <tr class="{{ $row['is_today'] ? 'bg-primary-container/5' : '' }} hover:bg-surface-container-low/40 transition-colors">
                            <td class="py-3.5 px-6 {{ $row['is_today'] ? 'font-bold text-primary' : 'font-medium text-on-surface' }}">
                                {{ $row['label_full'] }}
                            </td>
                            <td class="py-3.5 px-6 font-semibold {{ $rowOverCal ? 'text-error' : 'text-on-surface' }}">
                                {{ number_format((float) $row['calories'], 0, ',', '.') }} kkal
                            </td>
                            <td class="py-3.5 px-6 {{ $rowLowProtein ? 'text-tertiary font-semibold' : 'text-on-surface' }}">
                                {{ number_format((float) $row['protein_g'], 0, ',', '.') }} g
                            </td>
                            <td class="py-3.5 px-6 text-on-surface-variant">
                                {{ number_format((float) $row['carbs_g'], 0, ',', '.') }} g
                            </td>
                            <td class="py-3.5 px-6 text-on-surface-variant">
                                {{ number_format((float) $row['fat_g'], 0, ',', '.') }} g
                            </td>
                            <td class="py-3.5 px-6">
                                @if ($row['status'] === 'no_log')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container text-outline font-label-sm text-label-sm">
                                        Belum Catat
                                    </span>
                                @elseif ($row['is_today'] && $row['status'] !== 'over_calories' && $row['status'] !== 'compliant')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-primary font-label-sm text-label-sm">
                                        {{ $row['status'] === 'low_protein' ? 'Berjalan • Protein Kurang' : 'Berjalan' }}
                                    </span>
                                @elseif ($row['status'] === 'compliant')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-secondary-container/60 text-on-secondary-fixed-variant font-label-sm text-label-sm">
                                        Tepat Target
                                    </span>
                                @elseif ($row['status'] === 'low_protein')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed-variant font-label-sm text-label-sm">
                                        Protein Kurang
                                    </span>
                                @elseif ($row['status'] === 'over_calories')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm">
                                        Melebihi Target
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm">
                                        Kurang Kalori
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- 4) Kartu Catatan Pelatih untuk Atlet -->
    <section class="bg-surface-container-lowest border border-outline-variant/40 rounded-xl p-6 card-elevation">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-primary-container/15 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">edit_note</span>
                </span>
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Catatan Pelatih untuk {{ $client['name'] }}</h2>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">
                        Berikan umpan balik langsung terkait kepatuhan kalori dan asupan protein ke aplikasi atlet
                    </p>
                </div>
            </div>
            @if ($clientProfile->coach_note_updated_at)
                <span class="font-label-sm text-label-sm text-outline">
                    Diperbarui {{ $clientProfile->coach_note_updated_at->locale('id')->diffForHumans() }}
                </span>
            @endif
        </div>

        <form action="{{ route('coach.clients.note.update', $clientProfile) }}" class="space-y-4" method="POST">
            @csrf
            <textarea
                class="w-full rounded-xl border border-outline-variant/60 bg-surface-container-low/40 px-4 py-3 font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant/60 focus:bg-surface-container-lowest focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all"
                id="coach_note"
                name="coach_note"
                placeholder="Contoh: Pertahankan asupan kalori di kisaran 2.100 kkal. Tambahkan 1 porsi dada ayam atau whey protein di sore hari untuk memenuhi target protein."
                rows="3"
            >{{ old('coach_note', $client['coach_note']) }}</textarea>

            <div class="flex justify-end">
                <button
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-primary active:scale-[0.97] transition-all duration-200 shadow-xs cursor-pointer"
                    type="submit"
                >
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>Kirim Catatan ke Aplikasi Atlet</span>
                </button>
            </div>
        </form>
    </section>
</x-layouts.coach>
