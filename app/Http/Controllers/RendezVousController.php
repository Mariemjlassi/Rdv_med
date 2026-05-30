<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRendezVousRequest;
use App\Http\Requests\UpdateRendezVousRequest;
use App\Models\Medecin;
use App\Models\RendezVous;
use App\Models\User;
use App\Services\AttendanceAI;
use App\Services\MedicalAIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RendezVousController extends Controller
{
    // ────────────────────────────────────────────────────────────────────────
    // Helper : vérifie que l'utilisateur a le droit d'agir sur ce RDV.
    //   - Admin  : accès total.
    //   - Patient : seulement ses propres RDV (via patient_id).
    //   - Médecin : seulement les RDV qui lui sont assignés (via medecin_id).
    // ────────────────────────────────────────────────────────────────────────
    private function verifierAcces(RendezVous $rendezvous, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isPatient()) {
            $patientId = (int) optional($user->patient)->id;
            if ((int) $rendezvous->patient_id !== $patientId) {
                abort(403);
            }
            return;
        }

        if ($user->isMedecin()) {
            $medecinId = (int) optional($user->medecin)->id;
            if ((int) $rendezvous->medecin_id !== $medecinId) {
                abort(403);
            }
            return;
        }

        abort(403);
    }

    // ────────────────────────────────────────────────────────────────────────

    /**
     * Retourne en JSON les heures déjà prises pour un médecin + date donnés.
     * Utilisé en AJAX par les formulaires create/edit pour masquer les créneaux occupés.
     *
     * GET /rendezvous/creneaux-occupes?medecin_id=X&date=Y[&exclude_id=Z]
     *
     * @param exclude_id  ID du RDV en cours de modification (edit) à ignorer
     *                    pour ne pas masquer son propre créneau.
     */
    public function creneauxOccupes(Request $request): JsonResponse
    {
        $request->validate([
            'medecin_id' => 'required|exists:medecins,id',
            'date'       => 'required|date',
        ]);

        $occupes = RendezVous::where('medecin_id', $request->medecin_id)
            ->where('date', $request->date)
            ->where('statut', '!=', 'annulé')
            ->when($request->filled('exclude_id'), fn ($q) =>
                $q->where('id', '!=', (int) $request->exclude_id)
            )
            ->pluck('heure')
            ->map(fn ($h) => substr((string) $h, 0, 5))  // normalise en HH:mm
            ->values()
            ->all();

        return response()->json(['occupes' => $occupes]);
    }

    // ────────────────────────────────────────────────────────────────────────

    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isPatient()) {
            $rendezVous = RendezVous::with(['medecin'])
                ->where('patient_id', optional($user->patient)->id)
                ->orderBy('date')->orderBy('heure')
                ->get();

        } elseif ($user->isMedecin()) {
            $rendezVous = RendezVous::with(['patient'])
                ->where('medecin_id', optional($user->medecin)->id)
                ->orderBy('date')->orderBy('heure')
                ->get();

        } else {
            // Admin : tous les RDV
            $rendezVous = RendezVous::with(['patient', 'medecin'])
                ->orderBy('date')->orderBy('heure')
                ->get();
        }

        return view('rendezvous.index', compact('rendezVous'));
    }

    public function create(): View
    {
        $medecins = Medecin::orderBy('nom')->get();
        return view('rendezvous.create', compact('medecins'));
    }

    public function store(StoreRendezVousRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user      = Auth::user();
        $validated = $request->validated();

        /*
         * ── Vérification atomique du créneau ──────────────────────────────────
         * DB::transaction isole la lecture + l'écriture en une seule opération.
         * lockForUpdate() pose un verrou exclusif sur les lignes (et un gap lock
         * sur l'index composite medecin_id/date/heure si aucune ligne ne correspond),
         * ce qui bloque toute insertion concurrente identique jusqu'à la fin
         * de la transaction. Deux patients ne peuvent donc PAS obtenir le même
         * créneau même s'ils soumettent simultanément.
         *
         * Logique :
         *   1. Lire avec verrou   → conflit ?  → rollback (retourner null)
         *   2. Pas de conflit     → insérer    → commit   (retourner le modèle)
         */
        // ── Analyse IA du motif de consultation ───────────────────────────────
        // Exécutée AVANT la transaction pour ne pas prolonger le verrou DB.
        // En cas d'échec OpenAI, le service bascule sur la détection par mots-clés.
        $triage = (new MedicalAIService())->analyser($validated['motif']);

        $rendezvous = DB::transaction(function () use ($validated, $user, $triage): ?RendezVous {

            // Vérifier qu'aucun RDV actif (non-annulé) n'existe déjà
            // pour ce médecin, cette date ET cette heure.
            $conflit = RendezVous::where('medecin_id', $validated['medecin_id'])
                ->where('date',       $validated['date'])
                ->where('heure',      $validated['heure'])
                ->where('statut', '!=', 'annulé')   // les créneaux annulés sont libérables
                ->lockForUpdate()                   // verrou exclusif → empêche l'insertion concurrente
                ->exists();

            if ($conflit) {
                return null; // déclenche le rollback + retour d'erreur
            }

            return RendezVous::create([
                ...$validated,
                'patient_id'    => $user->patient->id,
                'statut'        => 'planifié',
                'urgence_score' => $triage['score'],
                'categorie_ia'  => $triage['categorie'],
            ]);
        });

        if ($rendezvous === null) {
            return back()->withInput()
                ->withErrors(['creneau' => 'Ce créneau est déjà réservé pour ce médecin. Veuillez choisir une autre heure.']);
        }

        // ── Predictive Attendance Guard ────────────────────────────────────────
        // Calculé après création pour accéder à l'historique du patient via la relation.
        // Pas dans la transaction : lecture seule, pas de risque de concurrence.
        $rendezvous->load('patient.rendezVous');
        $rendezvous->update([
            'presence_probability' => (new AttendanceAI())->calculer($rendezvous),
        ]);

        return redirect()->route('rendezvous.index')
            ->with('success', 'Votre rendez-vous a été confirmé !');
    }

    public function edit(RendezVous $rendezvous): View
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isMedecin()) {
            abort(403, 'Les médecins ne peuvent pas modifier les détails d\'un rendez-vous.');
        }

        $this->verifierAcces($rendezvous, $user);

        $medecins = Medecin::orderBy('nom')->get();
        return view('rendezvous.edit', [
            'rendezVous' => $rendezvous,
            'medecins'   => $medecins,
        ]);
    }

    public function update(UpdateRendezVousRequest $request, RendezVous $rendezvous): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isMedecin()) {
            abort(403, 'Les médecins ne peuvent pas modifier les détails d\'un rendez-vous.');
        }

        $this->verifierAcces($rendezvous, $user);

        $validated = $request->validated();

        /*
         * ── Vérification atomique du créneau (mise à jour) ────────────────────
         * Même logique que store(), avec une condition supplémentaire :
         * on exclut le rendez-vous lui-même (where id != $rendezvous->id) pour
         * permettre de modifier le motif ou d'autres champs sans déclencher
         * un faux conflit sur son propre créneau.
         */
        $updated = DB::transaction(function () use ($validated, $rendezvous): bool {

            $conflit = RendezVous::where('medecin_id', $validated['medecin_id'])
                ->where('date',       $validated['date'])
                ->where('heure',      $validated['heure'])
                ->where('statut', '!=', 'annulé')
                ->where('id', '!=',   $rendezvous->id)  // ignorer le RDV en cours de modification
                ->lockForUpdate()
                ->exists();

            if ($conflit) {
                return false;
            }

            $rendezvous->update($validated);
            return true;
        });

        if (!$updated) {
            return back()->withInput()
                ->withErrors(['creneau' => 'Ce créneau est déjà réservé pour ce médecin. Veuillez choisir une autre heure.']);
        }

        return redirect()->route('rendezvous.index')
            ->with('success', 'Rendez-vous modifié avec succès.');
    }

    public function destroy(RendezVous $rendezvous): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->verifierAcces($rendezvous, $user);

        $rendezvous->update(['statut' => 'annulé']);

        return redirect()->route('rendezvous.index')
            ->with('success', 'Rendez-vous annulé.');
    }

    public function valider(RendezVous $rendezvous): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->isMedecin()) {
            abort(403);
        }

        $this->verifierAcces($rendezvous, $user);

        $rendezvous->update(['statut' => 'terminé']);

        return redirect()->route('medecin.planning')
            ->with('success', 'Consultation marquée comme terminée.');
    }

    public function updateStatut(Request $request, RendezVous $rendezvous): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->verifierAcces($rendezvous, $user);

        $validated = $request->validate([
            'statut' => 'required|in:planifié,terminé,annulé',
        ]);

        $rendezvous->update(['statut' => $validated['statut']]);

        return redirect()->route('medecin.planning')
            ->with('success', 'Statut mis à jour avec succès.');
    }
}
