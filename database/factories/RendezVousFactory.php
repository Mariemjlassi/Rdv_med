<?php

namespace Database\Factories;

use App\Models\Medecin;
use App\Models\Patient;
use App\Models\RendezVous;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RendezVous>
 */
class RendezVousFactory extends Factory
{
    // Créneaux horaires identiques à ceux du formulaire de réservation
    private const CRENEAUX = [
        '08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00',
    ];

    private const MOTIFS = [
        'Consultation de routine',
        'Douleurs abdominales',
        'Maux de tête persistants',
        'Suivi de tension artérielle',
        'Contrôle diabète',
        'Douleurs articulaires',
        'Fatigue chronique',
        'Toux persistante',
        'Problèmes de peau',
        'Bilan de santé annuel',
        'Douleurs dorsales',
        'Troubles du sommeil',
        'Renouvellement d\'ordonnance',
        'Suivi post-opératoire',
        'Fièvre et frissons',
        'Palpitations cardiaques',
        'Troubles de la vision',
        'Douleurs dentaires',
        'Vaccination',
        'Résultats d\'analyses',
    ];

    public function definition(): array
    {
        // 60 % de RDV dans le futur, 40 % dans le passé (données réalistes)
        $estFutur = $this->faker->boolean(60);
        $date     = $estFutur
            ? $this->faker->dateTimeBetween('+1 day', '+4 months')->format('Y-m-d')
            : $this->faker->dateTimeBetween('-4 months', '-1 day')->format('Y-m-d');

        // Statut cohérent avec la date
        if ($estFutur) {
            $statut = 'planifié';
        } else {
            // Passé : 75 % terminé, 25 % annulé
            $statut = $this->faker->boolean(75) ? 'terminé' : 'annulé';
        }

        return [
            // patient_id et medecin_id seront écrasés par recycle() dans le seeder
            'patient_id' => Patient::factory(),
            'medecin_id' => Medecin::factory(),
            'date'       => $date,
            'heure'      => $this->faker->randomElement(self::CRENEAUX),
            'motif'      => $this->faker->randomElement(self::MOTIFS),
            'statut'     => $statut,
        ];
    }
}
