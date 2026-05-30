<?php

namespace Database\Seeders;

use App\Models\Medecin;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Services\AttendanceAI;
use App\Services\MedicalAIService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * IADemoSeeder — Données de démonstration pour toutes les fonctionnalités IA
 * ═══════════════════════════════════════════════════════════════════════════
 * Génère un planning réaliste pour le médecin dupont@rdv-medical.fr avec :
 *
 *  AUJOURD'HUI :
 *   • 2× Urgence vitale    (score 5) → bannière rouge + badge ⚡
 *   • 2× Urgence haute     (score 4) → badge URGENT
 *   • 4× Consultations normales      → badges présence verts/oranges/rouges
 *
 *  CETTE SEMAINE :
 *   • 2–3 RDV par jour (lundi–vendredi)
 *   • Mix urgence / normal pour alimenter le calendrier et les KPIs
 *
 *  LA SEMAINE PROCHAINE :
 *   • Quelques RDV pour montrer la navigation mois
 *
 * Usage : php artisan db:seed --class=IADemoSeeder
 */
class IADemoSeeder extends Seeder
{
    private MedicalAIService $medicalAI;
    private AttendanceAI     $attendanceAI;
    private Medecin          $medecin;
    /** @var \Illuminate\Database\Eloquent\Collection<Patient> */
    private $patients;

    public function run(): void
    {
        $this->medecin = Medecin::whereHas(
            'user',
            fn ($q) => $q->where('email', 'dupont@rdv-medical.fr')
        )->first();

        if (! $this->medecin) {
            $this->command->error('Médecin dupont@rdv-medical.fr introuvable. Lancez d\'abord php artisan db:seed.');
            return;
        }

        $this->medicalAI    = new MedicalAIService();
        $this->attendanceAI = new AttendanceAI();
        $this->patients     = Patient::with('rendezVous')->take(30)->get();

        if ($this->patients->count() < 20) {
            $this->command->error('Pas assez de patients. Lancez d\'abord php artisan db:seed.');
            return;
        }

        // Nettoyer les RDV existants sur les 14 prochains jours pour repartir proprement
        RendezVous::where('medecin_id', $this->medecin->id)
            ->where('date', '>=', Carbon::today())
            ->delete();

        $this->command->info('🗑  RDV futurs supprimés pour Dr. ' . $this->medecin->prenom . ' ' . $this->medecin->nom);

        $today = Carbon::today();

        // ═══════════════════════════════════════════════════════════════
        //  AUJOURD'HUI — Journée chargée avec urgences visibles
        // ═══════════════════════════════════════════════════════════════
        $this->creer([
            // ── Urgences vitales (score 5) ─────────────────────────────
            [
                'date'   => $today,
                'heure'  => '08:30',
                'motif'  => 'Douleur poitrine intense irradiant vers le bras gauche, sueurs froides, difficultés à respirer depuis 30 minutes',
                'pidx'   => 0,
                'statut' => 'planifié',
            ],
            [
                'date'   => $today,
                'heure'  => '09:00',
                'motif'  => 'Perte de connaissance subite ce matin, convulsions observées par la famille, patient inconscient 5 minutes',
                'pidx'   => 1,
                'statut' => 'planifié',
            ],
            // ── Urgences hautes (score 4) ──────────────────────────────
            [
                'date'   => $today,
                'heure'  => '10:00',
                'motif'  => 'Forte fièvre 40.2°C depuis hier soir, frissons intenses, difficultés respiratoires progressives',
                'pidx'   => 2,
                'statut' => 'planifié',
            ],
            [
                'date'   => $today,
                'heure'  => '10:30',
                'motif'  => 'Douleur abdominale violente en fosse iliaque droite, abdomen rigide, nausées, suspicion appendicite',
                'pidx'   => 3,
                'statut' => 'planifié',
            ],
            // ── Consultations modérées (score 3) ──────────────────────
            [
                'date'   => $today,
                'heure'  => '11:00',
                'motif'  => 'Migraine intense depuis 3 jours avec vomissements répétés, résistante aux antalgiques habituels',
                'pidx'   => 4,
                'statut' => 'planifié',
            ],
            // ── Consultations normales (scores 1–2) ───────────────────
            [
                'date'   => $today,
                'heure'  => '14:00',
                'motif'  => 'Toux persistante depuis 10 jours, légère fièvre 37.8°C, congestion nasale, rhume automnal',
                'pidx'   => 5,
                'statut' => 'planifié',
            ],
            [
                'date'   => $today,
                'heure'  => '14:30',   // Créneau risqué → AttendanceAI le détectera
                'motif'  => 'Renouvellement ordonnance traitement hypertension artérielle, suivi mensuel',
                'pidx'   => 6,
                'statut' => 'planifié',
            ],
            [
                'date'   => $today,
                'heure'  => '17:00',   // Très risqué (fin journée) → score présence bas
                'motif'  => 'Bilan annuel de contrôle, visite de routine, résultats prise de sang',
                'pidx'   => 7,
                'statut' => 'planifié',
            ],
        ]);

        // ═══════════════════════════════════════════════════════════════
        //  DEMAIN — Mix urgence + suivi
        // ═══════════════════════════════════════════════════════════════
        $tomorrow = $today->copy()->addDay();
        $this->creer([
            [
                'date'  => $tomorrow,
                'heure' => '09:30',
                'motif' => 'Forte fièvre persistante 39.8°C, toux sèche, douleurs musculaires intenses, suspicion grippe',
                'pidx'  => 8,
                'statut' => 'planifié',
            ],
            [
                'date'  => $tomorrow,
                'heure' => '10:00',
                'motif' => 'Fracture possible du poignet suite à une chute, douleur intense, gonflement',
                'pidx'  => 9,
                'statut' => 'planifié',
            ],
            [
                'date'  => $tomorrow,
                'heure' => '14:30',
                'motif' => 'Consultation de suivi post-opératoire, renouvellement traitement',
                'pidx'  => 10,
                'statut' => 'planifié',
            ],
            [
                'date'  => $tomorrow,
                'heure' => '16:00',
                'motif' => 'Otite aiguë, douleur oreille droite depuis 2 jours, légère fièvre',
                'pidx'  => 11,
                'statut' => 'planifié',
            ],
        ]);

        // ═══════════════════════════════════════════════════════════════
        //  DANS 2 JOURS
        // ═══════════════════════════════════════════════════════════════
        $j2 = $today->copy()->addDays(2);
        $this->creer([
            [
                'date'  => $j2,
                'heure' => '08:30',
                'motif' => 'Douleur thoracique oppressante depuis ce matin, essoufflement au moindre effort',
                'pidx'  => 12,
                'statut' => 'planifié',
            ],
            [
                'date'  => $j2,
                'heure' => '11:00',
                'motif' => 'Conjonctivite bilatérale, yeux rouges et sécrétions, allergie suspectée',
                'pidx'  => 13,
                'statut' => 'planifié',
            ],
            [
                'date'  => $j2,
                'heure' => '15:00',
                'motif' => 'Vaccin de rappel tétanos, bilan général annuel',
                'pidx'  => 14,
                'statut' => 'planifié',
            ],
        ]);

        // ═══════════════════════════════════════════════════════════════
        //  DANS 3 JOURS
        // ═══════════════════════════════════════════════════════════════
        $j3 = $today->copy()->addDays(3);
        $this->creer([
            [
                'date'  => $j3,
                'heure' => '09:00',
                'motif' => 'Vomissements de sang depuis hier, douleur épigastrique intense, antécédent ulcère',
                'pidx'  => 15,
                'statut' => 'planifié',
            ],
            [
                'date'  => $j3,
                'heure' => '10:30',
                'motif' => 'Anxiété généralisée, troubles du sommeil sévères, fatigue chronique depuis 3 semaines',
                'pidx'  => 16,
                'statut' => 'planifié',
            ],
            [
                'date'  => $j3,
                'heure' => '14:00',
                'motif' => 'Sinusite chronique, maux de tête, congestion depuis 3 semaines',
                'pidx'  => 17,
                'statut' => 'planifié',
            ],
        ]);

        // ═══════════════════════════════════════════════════════════════
        //  DANS 4–5 JOURS
        // ═══════════════════════════════════════════════════════════════
        $j4 = $today->copy()->addDays(4);
        $this->creer([
            [
                'date'  => $j4,
                'heure' => '09:30',
                'motif' => 'Difficulté à respirer progressive, essoufflement sévère au repos, palpitations',
                'pidx'  => 18,
                'statut' => 'planifié',
            ],
            [
                'date'  => $j4,
                'heure' => '11:00',
                'motif' => 'Renouvellement traitement diabète, contrôle glycémie, bilan trimestriel',
                'pidx'  => 19,
                'statut' => 'planifié',
            ],
            [
                'date'  => $j4->copy()->addDay(),
                'heure' => '10:00',
                'motif' => 'Douleurs dorsales lombaires intenses, impossibilité de marcher normalement',
                'pidx'  => 20,
                'statut' => 'planifié',
            ],
            [
                'date'  => $j4->copy()->addDay(),
                'heure' => '14:00',
                'motif' => 'Angine sévère, gorge très rouge, fièvre 39°C, difficulté à avaler',
                'pidx'  => 21,
                'statut' => 'planifié',
            ],
        ]);

        // ═══════════════════════════════════════════════════════════════
        //  SEMAINE PROCHAINE — RDV distants (présence plus risquée)
        // ═══════════════════════════════════════════════════════════════
        $nextWeek = $today->copy()->addDays(7);
        $this->creer([
            [
                'date'  => $nextWeek,
                'heure' => '17:30',  // Lundi soir + 7 jours → très bas score présence
                'motif' => 'Bilan de contrôle annuel, renouvellement ordonnance cholestérol',
                'pidx'  => 22,
                'statut' => 'planifié',
            ],
            [
                'date'  => $nextWeek->copy()->addDays(2),
                'heure' => '10:00',
                'motif' => 'Vertiges intenses et étourdissements récurrents depuis une semaine, chutes',
                'pidx'  => 23,
                'statut' => 'planifié',
            ],
            [
                'date'  => $nextWeek->copy()->addDays(3),
                'heure' => '09:00',
                'motif' => 'Allergie grave, choc allergique après piqûre d\'insecte, gonflement du visage',
                'pidx'  => 24,
                'statut' => 'planifié',
            ],
            [
                'date'  => $nextWeek->copy()->addDays(4),
                'heure' => '16:30',  // Vendredi soir + 11 jours → score très bas
                'motif' => 'Visite de prévention, vaccin grippe saisonnière',
                'pidx'  => 25,
                'statut' => 'planifié',
            ],
        ]);

        $this->command->info('');
        $this->command->info('✅ Données IA générées avec succès !');
        $this->command->info('');
        $this->command->info('📋 Résumé :');
        $this->command->info('   • Aujourd\'hui    : 8 RDV (2 critiques + 2 urgents + 4 normaux)');
        $this->command->info('   • Cette semaine  : 11 RDV supplémentaires');
        $this->command->info('   • Semaine prochaine : 4 RDV (scores présence très bas)');
        $this->command->info('');
        $this->command->info('🔐 Connectez-vous avec : dupont@rdv-medical.fr / Medecin@1234');
        $this->command->info('🌐 Accédez à : http://127.0.0.1:8000/medecin/planning');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Crée un lot de RDV en calculant automatiquement les scores IA.
     */
    private function creer(array $scenarios): void
    {
        foreach ($scenarios as $s) {
            $patient = $this->patients[$s['pidx']];
            $triage  = $this->medicalAI->analyser($s['motif']);

            $rdv = RendezVous::create([
                'patient_id'    => $patient->id,
                'medecin_id'    => $this->medecin->id,
                'date'          => $s['date']->format('Y-m-d'),
                'heure'         => $s['heure'],
                'motif'         => $s['motif'],
                'statut'        => $s['statut'] ?? 'planifié',
                'urgence_score' => $triage['score'],
                'categorie_ia'  => $triage['categorie'],
            ]);

            // Charger la relation pour que l'historique patient soit disponible
            $rdv->load('patient.rendezVous');
            $presence = $this->attendanceAI->calculer($rdv);
            $rdv->update(['presence_probability' => $presence]);

            $icon = match(true) {
                $triage['score'] >= 5 => '🔴',
                $triage['score'] >= 4 => '🟠',
                $triage['score'] >= 3 => '🟡',
                default               => '🟢',
            };
            $presIcon = $presence >= 80 ? '✅' : ($presence >= 50 ? '🟡' : '🔴');

            $this->command->line(sprintf(
                '  %s Urgence %d/5 | Présence %s %3d%% | %s — %s %s',
                $icon,
                $triage['score'],
                $presIcon,
                $presence,
                $s['date']->format('d/m') . ' ' . $s['heure'],
                $patient->prenom,
                $patient->nom,
            ));
        }
    }
}
