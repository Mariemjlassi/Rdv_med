<?php

namespace App\Services;

use App\Models\RendezVous;
use Carbon\Carbon;

/**
 * Predictive Attendance Guard
 * ═══════════════════════════════════════════════════════════════════
 * Prédit la probabilité de présence d'un patient à son rendez-vous.
 * Retourne un score de 0 à 100 basé sur un algorithme multi-critères.
 *
 * Critères pondérés :
 *   1. Délai avant le RDV          (présence proche = plus fiable)
 *   2. Jour de la semaine          (lundi & vendredi = plus d'absences)
 *   3. Heure du créneau            (fin de journée = plus de risque)
 *   4. Contenu du motif            (urgence → présence quasi-certaine)
 *   5. Historique du patient        (taux d'annulation passé)
 *   6. Heure de "golden zone"       (créneaux 10h–12h = très fiables)
 */
class AttendanceAI
{
    // ─── Score de base ────────────────────────────────────────────────────────
    private const BASE_SCORE = 72;

    // ─── Mots-clés IA (synchronisés avec MedicalAIService) ───────────────────
    private const URGENCE_KEYWORDS = [
        'urgence', 'urgent', 'douleur', 'douleurs', 'sang', 'fièvre',
        'étouffement', 'asphyxie', 'convulsion', 'perte de connaissance',
        'infarctus', 'avc', 'hémorragie', 'fracture', 'brûlure',
        'difficultés respiratoires', 'essoufflement',
    ];
    private const ROUTINE_KEYWORDS = [
        'suivi', 'routine', 'renouvellement', 'bilan', 'contrôle',
        'ordonnance', 'visite annuelle', 'prévention', 'vaccin', 'rappel',
    ];

    // ─── Point d'entrée public ────────────────────────────────────────────────

    /**
     * Calcule la probabilité de présence pour un rendez-vous donné.
     *
     * @return int Score de 0 à 100
     */
    public function calculer(RendezVous $rdv): int
    {
        $score = self::BASE_SCORE;

        $score += $this->adjustPourDelai($rdv->date);
        $score += $this->adjustPourJour($rdv->date);
        $score += $this->adjustPourHeure((string) $rdv->heure);
        $score += $this->adjustPourMotif((string) ($rdv->motif ?? ''));
        $score += $this->adjustPourHistorique($rdv);

        // Borner strictement entre 5 et 100
        return max(5, min(100, $score));
    }

    // ─── Critère 1 : Délai avant le rendez-vous ───────────────────────────────

    /**
     * Plus le RDV est proche, plus le patient est engagé.
     * Un RDV très lointain (> 1 mois) est souvent oublié ou annulé.
     */
    private function adjustPourDelai(Carbon $date): int
    {
        $daysUntil = (int) now()->startOfDay()->diffInDays($date->startOfDay(), false);

        return match(true) {
            $daysUntil === 0 => +18,   // Aujourd'hui : le patient est déjà mobilisé
            $daysUntil <= 2  => +10,   // Dans 1-2 jours : engagement fort
            $daysUntil <= 7  => +4,    // Cette semaine : raisonnable
            $daysUntil <= 14 => 0,     // Semaine prochaine : neutre
            $daysUntil <= 30 => -8,    // Dans le mois : risque modéré
            default          => -15,   // > 1 mois : risque élevé d'oubli/annulation
        };
    }

    // ─── Critère 2 : Jour de la semaine ──────────────────────────────────────

    /**
     * Statistiquement :
     *   - Lundi : beaucoup d'annulations (oubli du week-end, motivation basse)
     *   - Vendredi : départs anticipés, fin de semaine
     *   - Mardi–Jeudi : jours les plus fiables
     *   - Week-end (rare mais possible) : participation très variable
     */
    private function adjustPourJour(Carbon $date): int
    {
        return match($date->dayOfWeek) {
            Carbon::MONDAY    => -10,
            Carbon::FRIDAY    => -6,
            Carbon::SATURDAY  => -12,
            Carbon::SUNDAY    => -18,
            Carbon::TUESDAY   => +3,
            Carbon::WEDNESDAY => +3,
            Carbon::THURSDAY  => +2,
            default           => 0,
        };
    }

    // ─── Critère 3 : Heure du créneau ────────────────────────────────────────

    /**
     * Plages horaires et leur impact :
     *   - 08h–09h : très tôt, risque de retard/absence
     *   - 09h–12h : "golden zone", taux de présence maximal
     *   - 12h–14h : heure du déjeuner, quelques absences
     *   - 14h–17h : après-midi, bon taux
     *   - 17h+     : fin de journée, fatigue, embouteillages → risque élevé
     */
    private function adjustPourHeure(string $heure): int
    {
        $h = (int) substr($heure, 0, 2);

        return match(true) {
            $h < 8          => -12,
            $h < 9          => -6,
            $h < 10         => +3,
            $h < 12         => +8,   // Golden zone matinale
            $h < 14         => -5,   // Pause déjeuner
            $h < 17         => +2,
            $h < 18         => -10,  // 17h–18h : risque
            default         => -15,  // Après 18h
        };
    }

    // ─── Critère 4 : Analyse du motif ────────────────────────────────────────

    /**
     * Un motif urgent → présence quasi-certaine (le patient a vraiment besoin).
     * Un motif de routine → plus susceptible d'être déprioritisé.
     */
    private function adjustPourMotif(string $motif): int
    {
        $lower = mb_strtolower($motif, 'UTF-8');

        foreach (self::URGENCE_KEYWORDS as $kw) {
            if (str_contains($lower, $kw)) {
                return +20; // Urgence confirmée : présence très probable
            }
        }

        foreach (self::ROUTINE_KEYWORDS as $kw) {
            if (str_contains($lower, $kw)) {
                return -7; // Suivi non-urgent : peut être reporté facilement
            }
        }

        return 0; // Motif neutre
    }

    // ─── Critère 5 : Historique du patient ───────────────────────────────────

    /**
     * Analyse le taux d'annulation passé du patient.
     * Un patient ayant annulé souvent → score dégradé.
     * Un patient toujours présent → bonus de fiabilité.
     */
    private function adjustPourHistorique(RendezVous $rdv): int
    {
        if (! $rdv->patient) {
            return 0;
        }

        $total = $rdv->patient->rendezVous()
            ->where('id', '!=', $rdv->id) // exclure le RDV en cours
            ->whereIn('statut', ['planifié', 'terminé', 'annulé'])
            ->count();

        if ($total === 0) {
            return 0; // Premier RDV — aucune donnée historique
        }

        $annules = $rdv->patient->rendezVous()
            ->where('id', '!=', $rdv->id)
            ->where('statut', 'annulé')
            ->count();

        $tauxAnnulation = $annules / $total;

        return match(true) {
            $tauxAnnulation > 0.60 => -18, // Patient très peu fiable (> 60% annulé)
            $tauxAnnulation > 0.40 => -12, // Peu fiable (> 40%)
            $tauxAnnulation > 0.25 => -6,  // Taux modéré
            $tauxAnnulation > 0.10 => 0,   // Neutre
            $total >= 3            => +6,  // Patient très fiable (≥ 3 RDV, < 10% annulé)
            default                => +3,
        };
    }
}
