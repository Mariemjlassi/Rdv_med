<?php

namespace Database\Seeders;

use App\Models\Medecin;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ════════════════════════════════════════════════════════════════════
        // 1. Comptes fixes (idempotents — sûrs à relancer)
        // ════════════════════════════════════════════════════════════════════

        User::firstOrCreate(
            ['email' => 'admin@rdv-medical.fr'],
            [
                'name'              => 'Administrateur',
                'password'          => 'Admin@1234',
                'role'              => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $medecinUser = User::firstOrCreate(
            ['email' => 'dupont@rdv-medical.fr'],
            [
                'name'              => 'Dr. Dupont',
                'password'          => 'Medecin@1234',
                'role'              => 'medecin',
                'email_verified_at' => now(),
            ]
        );
        Medecin::firstOrCreate(
            ['user_id' => $medecinUser->id],
            [
                'nom'        => 'Dupont',
                'prenom'     => 'Jean',
                'specialite' => 'Médecine générale',
                'telephone'  => '0600000001',
                'email'      => 'dupont@rdv-medical.fr',
            ]
        );

        $patientUser = User::firstOrCreate(
            ['email' => 'patient@rdv-medical.fr'],
            [
                'name'              => 'Alice Martin',
                'password'          => 'Patient@1234',
                'role'              => 'patient',
                'email_verified_at' => now(),
            ]
        );
        Patient::firstOrCreate(
            ['user_id' => $patientUser->id],
            [
                'nom'            => 'Martin',
                'prenom'         => 'Alice',
                'telephone'      => '0600000002',
                'date_naissance' => '1990-06-15',
                'adresse'        => '12 rue de la Paix, Paris',
            ]
        );

        // ════════════════════════════════════════════════════════════════════
        // 2. Médecins (15 fiches + comptes User liés)
        //    User::factory()->has(Medecin::factory(), 'medecin') crée
        //    automatiquement chaque User avec son profil Medecin (user_id injecté).
        // ════════════════════════════════════════════════════════════════════
        $this->command->info('Création de 15 médecins…');

        User::factory(15)
            ->has(Medecin::factory(), 'medecin')
            ->create([
                'role'              => 'medecin',
                'password'          => 'password',
                'email_verified_at' => now(),
            ]);

        // ════════════════════════════════════════════════════════════════════
        // 3. Patients (100 fiches + comptes User liés)
        //    On laisse PatientFactory piloter la création du User afin que
        //    l'email User soit dérivé du vrai nom du patient (prenom.nom@patient.tn).
        // ════════════════════════════════════════════════════════════════════
        $this->command->info('Création de 100 patients…');

        $patientsGeneres = Patient::factory(100)->create();

        $exampleEmail = $patientsGeneres->first()->user->email;
        $this->command->info(
            "Comptes patients générés avec succès. Exemple : {$exampleEmail} / password"
        );

        // ════════════════════════════════════════════════════════════════════
        // 4. Rendez-vous (150 RDV répartis aléatoirement)
        //    recycle() réutilise les Patients/Médecins existants au lieu d'en
        //    créer de nouveaux, ce qui évite les cascades inutiles en base.
        // ════════════════════════════════════════════════════════════════════
        $this->command->info('Création de 150 rendez-vous…');

        $patients = Patient::all();
        $medecins = Medecin::all();

        RendezVous::factory(150)
            ->recycle($patients)
            ->recycle($medecins)
            ->create();

        // ════════════════════════════════════════════════════════════════════
        // 5. Résumé
        // ════════════════════════════════════════════════════════════════════
        $this->command->newLine();
        $this->command->info('✔ Base de données alimentée avec succès.');
        $this->command->table(
            ['Entité', 'Total en base'],
            [
                ['Users',        User::count()],
                ['Médecins',     Medecin::count()],
                ['Patients',     Patient::count()],
                ['Rendez-vous',  RendezVous::count()],
            ]
        );

        $this->command->newLine();
        $this->command->info('Comptes de test (mot de passe : password) :');
        $this->command->table(
            ['Rôle', 'Email', 'Mot de passe'],
            [
                ['Admin',   'admin@rdv-medical.fr',   'Admin@1234'],
                ['Médecin', 'dupont@rdv-medical.fr',  'Medecin@1234'],
                ['Patient', 'patient@rdv-medical.fr', 'Patient@1234'],
                ['Patient (généré)', 'prenom.nom{N}@patient.tn', 'password'],
                ['Médecin (généré)', 'prenom.nom{N}@clinique-medical.tn', 'password'],
            ]
        );
    }
}
