<?php

namespace App\Http\Controllers;

use App\Models\RendezVous;
use App\Models\User;
use App\Services\AttendanceAI;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MedecinController extends Controller
{
    public function planning(Request $request): View
    {
        /** @var User $user */
        $user      = Auth::user();
        $medecinId = optional($user->medecin)->id;

        // ── Mois courant ────────────────────────────────────────────────────
        $currentMonth = $request->filled('month')
            ? Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth()
            : Carbon::now()->startOfMonth();

        // ── RDV du mois groupés par date ────────────────────────────────────
        $rdvsByDate = RendezVous::with(['patient'])
            ->where('medecin_id', $medecinId)
            ->whereYear('date',  $currentMonth->year)
            ->whereMonth('date', $currentMonth->month)
            ->orderBy('heure')
            ->get()
            ->groupBy(fn ($rdv) => $rdv->date->format('Y-m-d'));

        // ── Navigation ──────────────────────────────────────────────────────
        $prevMonth  = $currentMonth->copy()->subMonth()->format('Y-m');
        $nextMonth  = $currentMonth->copy()->addMonth()->format('Y-m');
        $monthLabel = ucfirst($currentMonth->translatedFormat('F Y'));

        // ── Grille calendrier ───────────────────────────────────────────────
        // Du lundi de la première semaine au dimanche de la dernière
        $calStart = $currentMonth->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $calEnd   = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $days   = [];
        $cursor = $calStart->copy();
        while ($cursor->lte($calEnd)) {
            $days[] = $cursor->copy();
            $cursor->addDay();
        }
        $weeks = array_chunk($days, 7);

        // ── Stats du mois ────────────────────────────────────────────────────
        $allMonthRdvs = $rdvsByDate->flatten();
        $statTotal    = $allMonthRdvs->count();
        $statPlanifie = $allMonthRdvs->where('statut', 'planifié')->count();
        $statTermine  = $allMonthRdvs->where('statut', 'terminé')->count();
        $statAnnule   = $allMonthRdvs->where('statut', 'annulé')->count();
        $statUrgent   = $allMonthRdvs->where('statut', 'planifié')->filter(fn ($r) => ($r->urgence_score ?? 0) >= 4)->count();
        $statCritique = $allMonthRdvs->where('statut', 'planifié')->filter(fn ($r) => ($r->urgence_score ?? 0) >= 5)->count();

        // ── Urgences du jour (indépendant du mois affiché) ────────────────────
        // Interroge TOUJOURS la date du jour, quelle que soit la navigation mois.
        $urgentsToday = RendezVous::with(['patient'])
            ->where('medecin_id', $medecinId)
            ->where('date', Carbon::today()->format('Y-m-d'))
            ->where('statut', 'planifié')
            ->where('urgence_score', '>=', 4)
            ->orderByDesc('urgence_score')
            ->orderBy('heure')
            ->get();

        $urgentsCount   = $urgentsToday->count();
        $critiquesCount = $urgentsToday->where('urgence_score', 5)->count();

        // ── IA Insights — Predictive Attendance Guard ─────────────────────────
        // Récupère les RDV planifiés du jour avec relations patient pour l'algorithme.
        $rdvsTodayPlanifies = RendezVous::with(['patient.rendezVous'])
            ->where('medecin_id', $medecinId)
            ->where('date', Carbon::today()->format('Y-m-d'))
            ->where('statut', 'planifié')
            ->orderBy('heure')
            ->get();

        $iaInsights = null;
        if ($rdvsTodayPlanifies->isNotEmpty()) {
            $attendanceAI = new AttendanceAI();

            // Pour les RDV sans score sauvegardé (créés avant la fonctionnalité),
            // calculer à la volée sans persister (lecture seule).
            $scores = $rdvsTodayPlanifies->map(fn ($r) => [
                'rdv'   => $r,
                'score' => $r->presence_probability ?? $attendanceAI->calculer($r),
                'heure' => substr((string) $r->heure, 0, 5),
            ]);

            $avgPresence  = (int) round($scores->avg('score'));
            $riskiestItem = $scores->sortBy('score')->first();

            $iaInsights = [
                'avg'          => $avgPresence,
                'riskiestHeure' => $riskiestItem['heure'],
                'riskiestScore' => $riskiestItem['score'],
                'total'        => $rdvsTodayPlanifies->count(),
            ];
        }

        return view('medecin.planning', compact(
            'rdvsByDate',
            'currentMonth',
            'prevMonth',
            'nextMonth',
            'monthLabel',
            'weeks',
            'statTotal',
            'statPlanifie',
            'statTermine',
            'statAnnule',
            'statUrgent',
            'statCritique',
            'urgentsToday',
            'urgentsCount',
            'critiquesCount',
            'iaInsights'
        ));
    }

    public function exportPDF(Request $request)
    {
        /** @var User $user */
        $user      = Auth::user();
        $medecin   = $user->medecin;
        $medecinId = optional($medecin)->id;

        $date = $request->filled('date')
            ? Carbon::parse($request->query('date'))
            : Carbon::today();

        $rdvs = RendezVous::with(['patient'])
            ->where('medecin_id', $medecinId)
            ->where('date', $date->format('Y-m-d'))
            ->orderBy('heure')
            ->get();

        $pdf = Pdf::loadView('medecin.planning-pdf', [
            'rdvs'    => $rdvs,
            'date'    => $date,
            'medecin' => $medecin,
            'user'    => $user,
        ])->setPaper('a4', 'portrait');

        $filename = 'planning_' . $date->format('Y-m-d') . '.pdf';

        return $pdf->download($filename);
    }
}
