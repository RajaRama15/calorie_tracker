<?php

namespace App\Services;

use App\Models\ClientProfile;
use App\Models\CoachProfile;
use App\Models\MealLog;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class CoachAnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function getClientList(
        CoachProfile $coach,
        string $status = 'active',
        string $filter = 'all',
        ?string $search = null,
        ?string $date = null
    ): array {
        $targetDate = $date ?: Carbon::today()->toDateString();

        $allClients = $coach->clients()->with(['user', 'activeTarget'])->get();
        $allClientIds = $allClients->pluck('id');

        $dailyTotals = MealLog::query()
            ->selectRaw('client_id, COUNT(*) as entries_count, SUM(logged_kcal) as total_kcal, SUM(logged_protein_g) as total_protein_g, SUM(logged_carbs_g) as total_carbs_g, SUM(logged_fat_g) as total_fat_g')
            ->whereIn('client_id', $allClientIds)
            ->whereDate('consumed_at', $targetDate)
            ->groupBy('client_id')
            ->get()
            ->keyBy('client_id');

        $latestActivity = MealLog::query()
            ->selectRaw('client_id, MAX(updated_at) as last_logged_at')
            ->whereIn('client_id', $allClientIds)
            ->groupBy('client_id')
            ->pluck('last_logged_at', 'client_id');

        $mappedAll = $allClients->map(function (ClientProfile $client) use ($dailyTotals, $latestActivity): array {
            $totals = $dailyTotals->get($client->id);
            $entriesToday = (int) ($totals->entries_count ?? 0);
            $consumedCalories = round((float) ($totals->total_kcal ?? 0), 2);
            $consumedProtein = round((float) ($totals->total_protein_g ?? 0), 2);
            $consumedCarbs = round((float) ($totals->total_carbs_g ?? 0), 2);
            $consumedFat = round((float) ($totals->total_fat_g ?? 0), 2);

            $target = $client->activeTarget;
            $isAccountActive = (bool) $client->user?->is_active;

            $adherence = ($isAccountActive && $target)
                ? $target->calculateAdherence($consumedCalories, $consumedProtein)
                : null;

            $warnings = [];
            $statusBadge = 'inactive';

            if ($isAccountActive) {
                if ($entriesToday === 0) {
                    $warnings[] = 'no_log';
                    $statusBadge = 'no_log';
                } elseif (! $target) {
                    $statusBadge = 'logged';
                } else {
                    if ($adherence['is_over_calories']) {
                        $warnings[] = 'over_calories';
                    }
                    if ($adherence['is_low_protein']) {
                        $warnings[] = 'low_protein';
                    }

                    if ($adherence['is_over_calories']) {
                        $statusBadge = 'over_calories';
                    } elseif ($adherence['is_low_protein']) {
                        $statusBadge = 'low_protein';
                    } elseif ($adherence['is_compliant']) {
                        $statusBadge = 'compliant';
                    } else {
                        $statusBadge = 'in_progress';
                    }
                }
            }

            $rawLastLogged = $latestActivity->get($client->id);
            $lastLoggedCarbon = $rawLastLogged ? Carbon::parse($rawLastLogged) : null;

            return [
                'client_profile_id' => $client->id,
                'user_id' => $client->user_id,
                'name' => $client->user?->name ?? 'Atlet',
                'email' => $client->user?->email,
                'is_active' => $isAccountActive,
                'coach_linked_at' => $client->coach_linked_at?->toIso8601String(),
                'goal' => $client->goal,
                'weight_kg' => $client->weight_kg,
                'height_cm' => $client->height_cm,
                'coach_note' => $client->coach_note,
                'entries_today' => $entriesToday,
                'last_logged_at' => $lastLoggedCarbon?->toIso8601String(),
                'last_logged_human' => $lastLoggedCarbon?->locale('id')->diffForHumans(),
                'active_target' => $target ? [
                    'id' => $target->id,
                    'daily_calories' => $target->daily_calories,
                    'protein_g' => $target->protein_g,
                    'carbs_g' => $target->carbs_g,
                    'fat_g' => $target->fat_g,
                ] : null,
                'today_intake' => [
                    'calories' => $consumedCalories,
                    'protein_g' => $consumedProtein,
                    'carbs_g' => $consumedCarbs,
                    'fat_g' => $consumedFat,
                ],
                'adherence' => $adherence,
                'status_badge' => $statusBadge,
                'warnings' => $warnings,
            ];
        });

        // Hitung KPI Tim berdasarkan seluruh atlet binaan yang aktif
        $activeItems = $mappedAll->where('is_active', true)->values();
        $inactiveCount = $mappedAll->where('is_active', false)->count();
        $needsAttentionCount = $activeItems->filter(
            fn (array $item): bool => in_array('low_protein', $item['warnings'], true)
                || in_array('over_calories', $item['warnings'], true)
        )->count();

        $averageAdherencePct = $this->calculateTeamAverageAdherence(
            $activeItems->pluck('client_profile_id')->all(),
            $allClients->keyBy('id'),
            $targetDate
        );

        // Terapkan filter status akun, pencarian, dan filter deviasi
        $filtered = $mappedAll
            ->when($status === 'active', fn ($c) => $c->where('is_active', true))
            ->when($status === 'inactive', fn ($c) => $c->where('is_active', false))
            ->when($search !== null && trim($search) !== '', function ($c) use ($search) {
                $needle = mb_strtolower(trim($search));

                return $c->filter(fn (array $item): bool => str_contains(mb_strtolower($item['name']), $needle)
                    || str_contains(mb_strtolower((string) $item['email']), $needle));
            });

        if (in_array($filter, ['low_protein', 'over_calories', 'no_log'], true)) {
            $filtered = $filtered->filter(fn (array $item): bool => in_array($filter, $item['warnings'], true));
        }

        return [
            'date' => $targetDate,
            'status_filter' => $status,
            'deviation_filter' => $filter,
            'kpis' => [
                'active_clients_count' => $activeItems->count(),
                'inactive_clients_count' => $inactiveCount,
                'average_adherence_pct' => $averageAdherencePct,
                'needs_attention_count' => $needsAttentionCount,
            ],
            'total' => $filtered->count(),
            'clients' => $filtered->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getClientTimeSeries(ClientProfile $client, int $days = 14, ?string $endDate = null): array
    {
        $days = max(1, min($days, 90));
        $end = $endDate ? Carbon::parse($endDate)->startOfDay() : Carbon::today();
        $start = $end->copy()->subDays($days - 1);

        $client->loadMissing(['user', 'activeTarget']);
        $target = $client->activeTarget;

        // Bab 3.3: Agregasi cepat SUM() per tanggal (GROUP BY consumed_at)
        $aggregated = MealLog::query()
            ->selectRaw('DATE(consumed_at) as log_date, SUM(logged_kcal) as total_kcal, SUM(logged_protein_g) as total_protein_g, SUM(logged_carbs_g) as total_carbs_g, SUM(logged_fat_g) as total_fat_g, COUNT(*) as entries_count')
            ->where('client_id', $client->id)
            ->whereBetween('consumed_at', [$start->toDateString(), $end->toDateString()])
            ->groupByRaw('DATE(consumed_at)')
            ->orderBy('log_date')
            ->get()
            ->keyBy('log_date');

        $series = [];
        $compliantDays = 0;
        $loggedDays = 0;
        $sumCalories = 0.0;
        $sumProtein = 0.0;

        foreach (CarbonPeriod::create($start, $end) as $day) {
            $dateStr = $day->toDateString();
            $row = $aggregated->get($dateStr);

            $calories = round((float) ($row->total_kcal ?? 0), 2);
            $protein = round((float) ($row->total_protein_g ?? 0), 2);
            $carbs = round((float) ($row->total_carbs_g ?? 0), 2);
            $fat = round((float) ($row->total_fat_g ?? 0), 2);
            $entries = (int) ($row->entries_count ?? 0);

            if ($entries > 0) {
                $loggedDays++;
                $sumCalories += $calories;
                $sumProtein += $protein;
            }

            $adherence = $target ? $target->calculateAdherence($calories, $protein) : null;
            $status = 'no_log';

            if ($entries > 0) {
                if (! $target) {
                    $status = 'logged';
                } elseif ($adherence['is_compliant']) {
                    $status = 'compliant';
                    $compliantDays++;
                } elseif ($adherence['is_over_calories']) {
                    $status = 'over_calories';
                } elseif ($adherence['is_low_protein']) {
                    $status = 'low_protein';
                } else {
                    $status = 'under_calories';
                }
            }

            $series[] = [
                'date' => $dateStr,
                'label_short' => $day->locale('id')->translatedFormat('j M'),
                'label_full' => $day->isToday() ? 'Hari Ini' : $day->locale('id')->translatedFormat('d F Y'),
                'is_today' => $day->isToday(),
                'entries_count' => $entries,
                'calories' => $calories,
                'protein_g' => $protein,
                'carbs_g' => $carbs,
                'fat_g' => $fat,
                'target_calories' => $target?->daily_calories,
                'target_protein_g' => $target?->protein_g,
                'status' => $status,
                'adherence' => $adherence,
            ];
        }

        $adherenceScorePct = $days > 0 ? round(($compliantDays / $days) * 100, 1) : 0.0;

        return [
            'client' => [
                'client_profile_id' => $client->id,
                'name' => $client->user?->name,
                'is_active' => (bool) $client->user?->is_active,
                'goal' => $client->goal,
                'weight_kg' => $client->weight_kg,
                'height_cm' => $client->height_cm,
                'coach_note' => $client->coach_note,
                'coach_note_updated_at' => $client->coach_note_updated_at?->toIso8601String(),
            ],
            'period' => [
                'days' => $days,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'active_target' => $target ? [
                'id' => $target->id,
                'daily_calories' => $target->daily_calories,
                'protein_g' => $target->protein_g,
                'carbs_g' => $target->carbs_g,
                'fat_g' => $target->fat_g,
            ] : null,
            'summary' => [
                'logged_days' => $loggedDays,
                'compliant_days' => $compliantDays,
                'adherence_score_pct' => $adherenceScorePct,
                'average_calories' => $loggedDays > 0 ? round($sumCalories / $loggedDays, 1) : 0.0,
                'average_protein_g' => $loggedDays > 0 ? round($sumProtein / $loggedDays, 1) : 0.0,
            ],
            'time_series' => $series,
        ];
    }

    /**
     * Hitung rata-rata kepatuhan 7 hari terakhir untuk seluruh atlet aktif binaan pelatih dalam 1 kueri agregasi.
     *
     * @param  array<int, int>  $activeClientIds
     * @param  Collection<int, ClientProfile>  $clientsById
     */
    private function calculateTeamAverageAdherence(array $activeClientIds, $clientsById, string $endDate): float
    {
        if ($activeClientIds === []) {
            return 0.0;
        }

        $end = Carbon::parse($endDate)->startOfDay();
        $start = $end->copy()->subDays(6);

        $rows = MealLog::query()
            ->selectRaw('client_id, DATE(consumed_at) as log_date, SUM(logged_kcal) as total_kcal, SUM(logged_protein_g) as total_protein_g')
            ->whereIn('client_id', $activeClientIds)
            ->whereBetween('consumed_at', [$start->toDateString(), $end->toDateString()])
            ->groupBy('client_id')
            ->groupByRaw('DATE(consumed_at)')
            ->get();

        if ($rows->isEmpty()) {
            return 0.0;
        }

        $evaluatedDays = 0;
        $compliantDays = 0;

        foreach ($rows as $row) {
            /** @var ClientProfile|null $client */
            $client = $clientsById->get($row->client_id);
            $target = $client?->activeTarget;
            if (! $target) {
                continue;
            }

            $evaluatedDays++;
            $adherence = $target->calculateAdherence((float) $row->total_kcal, (float) $row->total_protein_g);
            if ($adherence['is_compliant']) {
                $compliantDays++;
            }
        }

        return $evaluatedDays > 0 ? round(($compliantDays / $evaluatedDays) * 100, 1) : 0.0;
    }
}
