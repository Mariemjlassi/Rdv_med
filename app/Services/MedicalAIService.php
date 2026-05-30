<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service de triage médical par IA.
 *
 * Option A (Réelle) : appelle l'API OpenAI (gpt-4o-mini) si OPENAI_API_KEY est définie.
 * Option B (Mock)   : détection par mots-clés si aucune clé n'est configurée,
 *                     ou en cas d'échec de l'appel API (fallback automatique).
 *
 * Retourne toujours : ['score' => int(1-5), 'categorie' => string]
 *
 * Barème des scores :
 *   5 = Urgence vitale   → orienter vers les urgences immédiatement
 *   4 = Urgence haute    → prise en charge rapide requise
 *   3 = Urgence modérée  → consultation dans la journée
 *   2 = Consultation normale
 *   1 = Suivi / Routine / Prévention
 */
class MedicalAIService
{
    // ─── Point d'entrée public ────────────────────────────────────────────────

    /**
     * Analyse le motif de consultation et retourne le triage IA.
     *
     * @return array{score: int, categorie: string}
     */
    public function analyser(string $motif): array
    {
        $apiKey = config('services.openai.key');

        if ($apiKey) {
            try {
                return $this->analyserViaOpenAI($motif, $apiKey);
            } catch (\Throwable $e) {
                Log::warning('[MedicalAIService] Échec OpenAI, bascule sur mock. Raison : ' . $e->getMessage());
            }
        }

        return $this->analyserViaMock($motif);
    }

    // ─── Option A : Appel réel à l'API OpenAI ────────────────────────────────

    private function analyserViaOpenAI(string $motif, string $apiKey): array
    {
        $systemPrompt = <<<PROMPT
Tu es un assistant de triage médical. Analyse le motif de consultation fourni et réponds UNIQUEMENT en JSON valide avec ce format exact :
{"score": <entier entre 1 et 5>, "categorie": "<libellé court en français>"}

Barème obligatoire :
5 = Urgence vitale (risque vital immédiat : arrêt cardiaque, AVC, hémorragie grave, étouffement…)
4 = Urgence haute (nécessite une prise en charge dans l'heure : forte fièvre, douleur thoracique, dyspnée…)
3 = Urgence modérée (consultation urgente dans la journée : fracture simple, fièvre, vomissements…)
2 = Consultation normale (symptômes courants : toux, rhume, angine, fatigue…)
1 = Suivi / Routine (bilan, renouvellement d'ordonnance, prévention, vaccin…)

Catégories autorisées : "Urgence vitale", "Urgence haute", "Urgence modérée", "Consultation standard", "Suivi / Routine"
Ne fournis rien d'autre que le JSON.
PROMPT;

        $response = Http::withToken($apiKey)
            ->timeout(12)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model'       => 'gpt-4o-mini',
                'temperature' => 0,
                'max_tokens'  => 80,
                'messages'    => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user',   'content' => 'Motif : ' . $motif],
                ],
            ]);

        $response->throw(); // lève une exception si statut HTTP >= 400

        $content = $response->json('choices.0.message.content', '{}');
        $parsed  = json_decode(trim($content), true);

        $score     = (int)   ($parsed['score']     ?? 1);
        $categorie = (string)($parsed['categorie'] ?? 'Non classifié');

        // Sécurité : borner entre 1 et 5
        $score = max(1, min(5, $score));

        return compact('score', 'categorie');
    }

    // ─── Option B : Mock IA basée sur des mots-clés ──────────────────────────

    private function analyserViaMock(string $motif): array
    {
        $lower = mb_strtolower($motif, 'UTF-8');

        // ── Niveau 5 : Urgence vitale ─────────────────────────────────────────
        $keywords5 = [
            'douleur poitrine', 'douleur thoracique', 'oppression thoracique',
            'infarctus', 'crise cardiaque', 'arrêt cardiaque',
            'avc', 'accident vasculaire cérébral', 'paralysie soudaine', 'hémiplégie',
            'sang abondant', 'hémorragie', 'saignement abondant',
            'étouffement', 'asphyxie', 'ne peut pas respirer', 'ne respire plus',
            'perte de connaissance', 'inconscient', 'sans connaissance',
            'convulsion', 'convulsions', 'crise d\'épilepsie',
            'overdose', 'surdose', 'intoxication grave',
            'tentative de suicide', 'ingestion de produit',
        ];

        // ── Niveau 4 : Urgence haute ──────────────────────────────────────────
        $keywords4 = [
            'forte fièvre', 'fièvre 40', 'fièvre très haute', 'fièvre élevée',
            'difficulté à respirer', 'difficultés respiratoires', 'essoufflement sévère',
            'douleur intense', 'douleur aiguë', 'douleur insupportable',
            'vomissements de sang', 'sang dans les selles', 'sang dans les urines',
            'fracture ouverte', 'os cassé', 'os brisé',
            'brûlure grave', 'brûlure étendue', 'brûlure profonde',
            'douleur abdominale violente', 'abdomen rigide', 'appendicite',
            'allergie grave', 'choc allergique', 'anaphylaxie',
            'gonflement du visage', 'gonflement de la gorge',
        ];

        // ── Niveau 3 : Urgence modérée ────────────────────────────────────────
        $keywords3 = [
            'vomissement', 'vomissements', 'nausées et vomissements',
            'diarrhée persistante', 'diarrhée sévère',
            'migraine', 'céphalée intense', 'maux de tête violents',
            'fièvre', 'température', 'pyrexie',
            'infection', 'plaie infectée', 'abcès',
            'chute', 'traumatisme', 'contusion',
            'vertiges intenses', 'étourdissements',
            'palpitations', 'tachycardie',
            'douleur dos', 'lombalgie aiguë',
            'fracture', 'entorse grave',
        ];

        // ── Niveau 2 : Consultation normale ───────────────────────────────────
        $keywords2 = [
            'toux', 'rhume', 'grippe', 'sinusite',
            'maux de gorge', 'gorge', 'angine', 'pharyngite',
            'otite', 'oreille', 'conjonctivite', 'oeil rouge',
            'éruption', 'bouton', 'urticaire', 'allergie légère',
            'fatigue', 'insomnie', 'troubles du sommeil',
            'anxiété', 'stress', 'déprime',
            'douleur légère', 'gêne', 'inconfort',
            'constipation', 'ballonnements',
        ];

        // ── Niveau 1 : Suivi / Routine (défaut) ──────────────────────────────
        // Pas de recherche, c'est la valeur par défaut si aucun autre mot-clé ne matche.

        foreach ($keywords5 as $kw) {
            if (str_contains($lower, $kw)) {
                return ['score' => 5, 'categorie' => 'Urgence vitale'];
            }
        }

        foreach ($keywords4 as $kw) {
            if (str_contains($lower, $kw)) {
                return ['score' => 4, 'categorie' => 'Urgence haute'];
            }
        }

        foreach ($keywords3 as $kw) {
            if (str_contains($lower, $kw)) {
                return ['score' => 3, 'categorie' => 'Urgence modérée'];
            }
        }

        foreach ($keywords2 as $kw) {
            if (str_contains($lower, $kw)) {
                return ['score' => 2, 'categorie' => 'Consultation standard'];
            }
        }

        return ['score' => 1, 'categorie' => 'Suivi / Routine'];
    }
}
