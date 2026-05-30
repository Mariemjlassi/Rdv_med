<?php

namespace App\Http\Controllers;

use App\Models\Medecin;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $total    = RendezVous::count();
        $annules  = RendezVous::where('statut', 'annulé')->count();

        $stats = [
            'patients'        => Patient::count(),
            'medecins'        => Medecin::count(),
            'rdv_total'       => $total,
            'rdv_today'       => RendezVous::whereDate('date', today())->count(),
            'rdv_planifie'    => RendezVous::where('statut', 'planifié')->count(),
            'rdv_termine'     => RendezVous::where('statut', 'terminé')->count(),
            'rdv_annule'      => $annules,
            'taux_annulation' => $total > 0 ? round($annules / $total * 100, 1) : 0,
        ];

        $prochains = RendezVous::with(['patient', 'medecin'])
            ->where('date', '>=', today())
            ->where('statut', 'planifié')
            ->orderBy('date')->orderBy('heure')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'prochains'));
    }

    // ── Gestion médecins ────────────────────────────────────────────────────

    public function gestionMedecins(Request $request): View
    {
        $search = $request->query('q', '');
        $term   = mb_strtolower(trim($search));

        $medecins = Medecin::with('user')
            ->when($term, fn ($q) =>
                $q->whereRaw('LOWER(nom) LIKE ?', ["%{$term}%"])
                  ->orWhereRaw('LOWER(prenom) LIKE ?', ["%{$term}%"])
                  ->orWhereRaw('LOWER(specialite) LIKE ?', ["%{$term}%"])
            )
            ->orderBy('nom')
            ->paginate(15)
            ->withQueryString();

        return view('admin.medecins.index', compact('medecins', 'search'));
    }

    public function createMedecin(): View
    {
        return view('admin.medecins.create');
    }

    public function storeMedecin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nom'        => 'required|string|max:100',
            'prenom'     => 'required|string|max:100',
            'specialite' => 'required|string|max:150',
            'telephone'  => 'required|string|max:20',
            'email'      => 'required|email|unique:users,email|unique:medecins,email',
            'password'   => 'required|string|min:8|confirmed',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'              => $validated['prenom'] . ' ' . $validated['nom'],
                'email'             => $validated['email'],
                'password'          => $validated['password'],
                'role'              => 'medecin',
                'email_verified_at' => now(),
            ]);

            Medecin::create([
                'user_id'    => $user->id,
                'nom'        => $validated['nom'],
                'prenom'     => $validated['prenom'],
                'specialite' => $validated['specialite'],
                'telephone'  => $validated['telephone'],
                'email'      => $validated['email'],
            ]);
        });

        return redirect()->route('admin.medecins.index')
            ->with('success', 'Compte médecin créé avec succès.');
    }

    public function editMedecin(Medecin $medecin): View
    {
        $medecin->load('user');
        return view('admin.medecins.edit', compact('medecin'));
    }

    public function updateMedecin(Request $request, Medecin $medecin): RedirectResponse
    {
        $medecin->load('user');

        $validated = $request->validate([
            'nom'        => 'required|string|max:100',
            'prenom'     => 'required|string|max:100',
            'specialite' => 'required|string|max:150',
            'telephone'  => 'required|string|max:20',
            'email'      => 'required|email|unique:users,email,' . $medecin->user_id . '|unique:medecins,email,' . $medecin->id,
            'password'   => 'nullable|string|min:8|confirmed',
        ]);

        DB::transaction(function () use ($validated, $medecin) {
            $userData = [
                'name'  => $validated['prenom'] . ' ' . $validated['nom'],
                'email' => $validated['email'],
            ];
            if (!empty($validated['password'])) {
                $userData['password'] = $validated['password'];
            }
            $medecin->user->update($userData);

            $medecin->update([
                'nom'        => $validated['nom'],
                'prenom'     => $validated['prenom'],
                'specialite' => $validated['specialite'],
                'telephone'  => $validated['telephone'],
                'email'      => $validated['email'],
            ]);
        });

        return redirect()->route('admin.medecins.index')
            ->with('success', 'Médecin mis à jour avec succès.');
    }

    public function destroyMedecin(Medecin $medecin): RedirectResponse
    {
        // Supprime le User lié (cascade via FK ou manuellement)
        if ($medecin->user) {
            $medecin->user->delete();
        } else {
            $medecin->delete();
        }

        return redirect()->route('admin.medecins.index')
            ->with('success', 'Médecin supprimé.');
    }

    // ── Gestion patients ───────────────────────────────────────────────────

    public function gestionPatients(Request $request): View
    {
        $search   = $request->query('q', '');
        $patients = Patient::with('user')
            ->when($search, fn ($q) =>
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$search}%"))
            )
            ->orderBy('nom')
            ->paginate(15)
            ->withQueryString();

        return view('admin.patients.index', compact('patients', 'search'));
    }

    public function editPatient(Patient $patient): View
    {
        $patient->load('user');
        return view('admin.patients.edit', compact('patient'));
    }

    public function updatePatient(Request $request, Patient $patient): RedirectResponse
    {
        $patient->load('user');

        $validated = $request->validate([
            'nom'             => 'required|string|max:100',
            'prenom'          => 'required|string|max:100',
            'telephone'       => 'nullable|string|max:20',
            'date_naissance'  => 'nullable|date',
            'adresse'         => 'nullable|string|max:255',
            'email'           => 'required|email|unique:users,email,' . $patient->user_id,
        ]);

        DB::transaction(function () use ($validated, $patient) {
            $patient->user->update([
                'name'  => $validated['prenom'] . ' ' . $validated['nom'],
                'email' => $validated['email'],
            ]);

            $patient->update([
                'nom'            => $validated['nom'],
                'prenom'         => $validated['prenom'],
                'telephone'      => $validated['telephone'],
                'date_naissance' => $validated['date_naissance'],
                'adresse'        => $validated['adresse'],
            ]);
        });

        return redirect()->route('admin.patients.index')
            ->with('success', 'Patient mis à jour avec succès.');
    }

    public function destroyPatient(Patient $patient): RedirectResponse
    {
        if ($patient->user) {
            $patient->user->delete();
        } else {
            $patient->delete();
        }

        return redirect()->route('admin.patients.index')
            ->with('success', 'Patient supprimé.');
    }

    // ── Gestion rendez-vous globale ─────────────────────────────────────────

    public function gestionRendezVous(Request $request): View
    {
        $medecins = Medecin::orderBy('nom')->get();

        $rdvs = RendezVous::with(['patient', 'medecin'])
            ->when($request->filled('medecin_id'), fn ($q) =>
                $q->where('medecin_id', $request->medecin_id)
            )
            ->when($request->filled('statut'), fn ($q) =>
                $q->where('statut', $request->statut)
            )
            ->when($request->filled('date_from'), fn ($q) =>
                $q->whereDate('date', '>=', $request->date_from)
            )
            ->when($request->filled('date_to'), fn ($q) =>
                $q->whereDate('date', '<=', $request->date_to)
            )
            ->orderBy('date', 'desc')->orderBy('heure', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.rendezvous.index', compact('rdvs', 'medecins'));
    }
}
