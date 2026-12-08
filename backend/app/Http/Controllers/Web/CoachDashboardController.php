<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ClientProfile;
use App\Models\CoachProfile;
use App\Models\NutritionTarget;
use App\Services\CoachAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CoachDashboardController extends Controller
{
    public function clientsIndex(Request $request, CoachAnalyticsService $analyticsService): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
            'filter' => ['nullable', Rule::in(['all', 'low_protein', 'over_calories', 'no_log'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $coach = $this->currentCoachProfile($request);
        $status = $validated['status'] ?? 'active';
        $filter = $validated['filter'] ?? 'all';
        $search = $validated['search'] ?? null;

        $dashboard = $analyticsService->getClientList(
            coach: $coach,
            status: $status,
            filter: $filter,
            search: $search,
        );

        return view('coach.clients.index', [
            'coach' => $coach,
            'dashboard' => $dashboard,
            'currentStatus' => $status,
            'currentFilter' => $filter,
            'currentSearch' => $search ?? '',
        ]);
    }

    public function analyticsRedirect(Request $request): View|RedirectResponse
    {
        $coach = $this->currentCoachProfile($request);

        $firstClient = $coach->activeClients()->orderBy('id')->first()
            ?? $coach->clients()->orderBy('id')->first();

        if ($firstClient) {
            return redirect()->route('coach.clients.analytics', $firstClient);
        }

        return view('coach.analytics.empty', [
            'coach' => $coach,
        ]);
    }

    public function clientAnalytics(
        Request $request,
        ClientProfile $clientProfile,
        CoachAnalyticsService $analyticsService
    ): View {
        $coach = $this->currentCoachProfile($request);
        $this->authorizeClientOwnership($coach, $clientProfile);

        $validated = $request->validate([
            'days' => ['nullable', 'integer', Rule::in([7, 14, 30])],
        ]);

        $days = (int) ($validated['days'] ?? 14);
        $analytics = $analyticsService->getClientTimeSeries($clientProfile, $days);

        $coachedClients = $coach->clients()
            ->with('user')
            ->orderBy('id')
            ->get();

        // Hitung skala dinamis grafik deret waktu agar batang & garis target proporsional
        $targetCalories = (int) ($analytics['active_target']['daily_calories'] ?? 2000);
        $loggedCalories = collect($analytics['time_series'])
            ->pluck('calories')
            ->filter(fn (float $val): bool => $val > 0);

        $maxObserved = (int) ceil(max($targetCalories * 1.22, (float) ($loggedCalories->max() ?? $targetCalories)));
        $minObserved = (int) floor(min($targetCalories * 0.55, (float) ($loggedCalories->min() ?? ($targetCalories * 0.6))));

        $maxScale = (int) (ceil($maxObserved / 100) * 100);
        $minScale = max(0, (int) (floor($minObserved / 100) * 100));
        if ($maxScale <= $minScale) {
            $maxScale = $minScale + 1500;
        }

        $range = $maxScale - $minScale;
        $yStep = (int) round($range / 3);
        $yAxisLabels = [
            $maxScale,
            $maxScale - $yStep,
            $maxScale - ($yStep * 2),
            $minScale,
        ];

        $targetTopPct = $targetCalories > 0
            ? max(5.0, min(92.0, round((($maxScale - $targetCalories) / $range) * 100, 1)))
            : 50.0;

        return view('coach.analytics.show', [
            'coach' => $coach,
            'clientProfile' => $clientProfile,
            'coachedClients' => $coachedClients,
            'analytics' => $analytics,
            'days' => $days,
            'chartScale' => [
                'min' => $minScale,
                'max' => $maxScale,
                'y_labels' => $yAxisLabels,
                'target_top_pct' => $targetTopPct,
            ],
        ]);
    }

    public function updateCoachNote(Request $request, ClientProfile $clientProfile): RedirectResponse
    {
        $coach = $this->currentCoachProfile($request);
        $this->authorizeClientOwnership($coach, $clientProfile);

        $validated = $request->validate([
            'coach_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $note = isset($validated['coach_note']) && trim($validated['coach_note']) !== ''
            ? trim($validated['coach_note'])
            : null;

        $clientProfile->update([
            'coach_note' => $note,
            'coach_note_updated_at' => $note !== null ? now() : null,
        ]);

        $clientName = $clientProfile->user?->name ?? 'atlet';

        return back()->with('success', "Catatan pelatih untuk {$clientName} berhasil disimpan dan disinkronkan.");
    }

    public function settingsEdit(Request $request, CoachAnalyticsService $analyticsService): View
    {
        $coach = $this->currentCoachProfile($request);

        $activeClients = $coach->activeClients()
            ->with(['user', 'activeTarget'])
            ->orderBy('id')
            ->get();

        $selectedClient = null;
        if ($request->filled('client_id')) {
            $candidate = ClientProfile::with(['user', 'activeTarget'])->find($request->integer('client_id'));
            if ($candidate) {
                $this->authorizeClientOwnership($coach, $candidate);
                if ($candidate->user?->is_active) {
                    $selectedClient = $candidate;
                }
            }
        }

        $selectedClient ??= $activeClients->first();

        $overview = $analyticsService->getClientList($coach, status: 'active');

        $clientsPayload = $activeClients->mapWithKeys(function (ClientProfile $client): array {
            $target = $client->activeTarget;

            return [
                $client->id => [
                    'id' => $client->id,
                    'name' => $client->user?->name ?? 'Atlet',
                    'goal' => $client->goal,
                    'daily_calories' => $target?->daily_calories ?? 2100,
                    'protein_g' => $target?->protein_g ?? 150,
                    'carbs_g' => $target?->carbs_g ?? 210,
                    'fat_g' => $target?->fat_g ?? 70,
                ],
            ];
        });

        return view('coach.settings.edit', [
            'coach' => $coach,
            'user' => $request->user(),
            'activeClients' => $activeClients,
            'selectedClient' => $selectedClient,
            'clientsPayload' => $clientsPayload,
            'kpis' => $overview['kpis'],
        ]);
    }

    public function storeTarget(Request $request): RedirectResponse
    {
        $coach = $this->currentCoachProfile($request);

        $validated = $request->validate([
            'client_profile_id' => ['required', 'integer', 'exists:client_profiles,id'],
            'goal' => ['required', Rule::in(['cutting', 'maintenance', 'bulking'])],
            'daily_calories' => ['required', 'integer', 'min:500', 'max:10000'],
            'protein_g' => ['required', 'numeric', 'min:0', 'max:1000'],
            'carbs_g' => ['required', 'numeric', 'min:0', 'max:1500'],
            'fat_g' => ['required', 'numeric', 'min:0', 'max:500'],
        ]);

        $clientProfile = ClientProfile::with('user')->findOrFail($validated['client_profile_id']);
        $this->authorizeClientOwnership($coach, $clientProfile);

        if (! $clientProfile->user?->is_active) {
            throw ValidationException::withMessages([
                'client_profile_id' => ['Tidak dapat menetapkan target nutrisi baru karena akun atlet sedang non-aktif.'],
            ]);
        }

        $clientProfile->update([
            'goal' => $validated['goal'],
        ]);

        NutritionTarget::assignNewTarget($clientProfile, $validated, $coach->id);

        $clientName = $clientProfile->user?->name ?? 'atlet';

        return redirect()
            ->route('coach.settings.edit', ['client_id' => $clientProfile->id])
            ->with('success', "Target nutrisi untuk {$clientName} berhasil disimpan dan disinkronkan!");
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $coach = $this->currentCoachProfile($request);
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'certification' => ['nullable', 'string', 'max:255'],
            'gym_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update([
            'name' => trim($validated['name']),
        ]);

        $coach->update([
            'certification' => $validated['certification'] ? trim($validated['certification']) : null,
            'gym_name' => $validated['gym_name'] ? trim($validated['gym_name']) : null,
        ]);

        return redirect()
            ->route('coach.settings.edit')
            ->with('success', 'Profil pelatih berhasil diperbarui.');
    }

    public function releaseClient(Request $request, ClientProfile $clientProfile): RedirectResponse
    {
        $coach = $this->currentCoachProfile($request);
        $this->authorizeClientOwnership($coach, $clientProfile);

        $clientName = $clientProfile->user?->name ?? 'atlet';

        $clientProfile->update([
            'coach_id' => null,
            'coach_linked_at' => null,
        ]);

        return redirect()
            ->route('coach.clients.index')
            ->with('success', "Hubungan binaan dengan {$clientName} berhasil diakhiri. Akun dan riwayat nutrisi atlet tetap aman.");
    }

    private function currentCoachProfile(Request $request): CoachProfile
    {
        return $request->user()->coachProfile()->firstOrFail();
    }

    private function authorizeClientOwnership(CoachProfile $coach, ClientProfile $clientProfile): void
    {
        abort_unless(
            (int) $clientProfile->coach_id === (int) $coach->id,
            Response::HTTP_FORBIDDEN,
            'Akses ditolak. Atlet ini tidak berada dalam binaan aktif Anda.'
        );
    }
}
