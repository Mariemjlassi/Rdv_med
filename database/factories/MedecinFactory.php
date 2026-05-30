<?php

namespace Database\Factories;

use App\Models\Medecin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Medecin>
 */
class MedecinFactory extends Factory
{
    private static array $prenomsH = [
        'Khaled', 'Mourad', 'Lotfi', 'Taoufik', 'Adel',
        'Farouk', 'Mounir', 'Ridha', 'Slim', 'Fethi',
        'Habib', 'Jamel', 'Nizar', 'Samir', 'Rachid',
    ];

    private static array $prenomsF = [
        'Leila', 'Radhia', 'Najet', 'Sihem', 'Monia',
        'Saoussen', 'Ahlem', 'Besma', 'Hedia', 'Jamila',
    ];

    private static array $noms = [
        'Ben Romdhane', 'Achour', 'Sellami', 'Baccouche', 'Tlili',
        'Rekik', 'Ghazali', 'Haddad', 'Chaker', 'Maatoug',
        'Ben Fredj', 'Jeridi', 'Hamdani', 'Barhoumi', 'Soussi',
    ];

    private static array $specialites = [
        'Médecine générale',
        'Cardiologie',
        'Dermatologie',
        'Pédiatrie',
        'Gynécologie-Obstétrique',
        'Ophtalmologie',
        'Orthopédie',
        'Neurologie',
        'Psychiatrie',
        'ORL',
        'Gastro-entérologie',
        'Endocrinologie',
        'Rhumatologie',
        'Urologie',
        'Pneumologie',
    ];

    public function definition(): array
    {
        $estHomme   = $this->faker->boolean(60);
        $prenom     = $estHomme
            ? $this->faker->randomElement(self::$prenomsH)
            : $this->faker->randomElement(self::$prenomsF);
        $nom        = $this->faker->randomElement(self::$noms);
        $specialite = $this->faker->randomElement(self::$specialites);

        // Slug dérivé du nom + suffixe unique pour éviter les collisions
        // quand deux médecins ont le même prénom+nom (petits tableaux).
        $slug  = Str::lower(Str::ascii("{$prenom}.{$nom}"));
        $slug  = preg_replace('/\s+/', '-', $slug);
        $email = $slug . $this->faker->unique()->numberBetween(1, 9999)
                 . '@clinique-medical.tn';

        return [
            'user_id'    => User::factory()->state([
                'role' => 'medecin',
                'name' => "Dr. {$prenom} {$nom}",
                'email' => $email, // <--- On force l'email de l'User aussi !
            ]),
            'nom'        => $nom,
            'prenom'     => $prenom,
            'specialite' => $specialite,
            'telephone'  => $this->faker->randomElement(['2','5','9'])
                            . $this->faker->numerify('######'),
            
            // 3. ICI : Utilisez la variable $email au lieu de Faker
            'email'      => $email, 
        ];
    }
}
