<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    private static array $prenomsH = [
        'Ahmed', 'Mohamed', 'Yassine', 'Karim', 'Sami', 'Nabil', 'Tarek',
        'Walid', 'Hamza', 'Bilal', 'Raouf', 'Anis', 'Hichem', 'Sofiane',
        'Fares', 'Amine', 'Ghassen', 'Maher', 'Aymen', 'Bassem', 'Oussama',
        'Chiheb', 'Zied', 'Hatem', 'Mondher',
    ];

    private static array $prenomsF = [
        'Mariem', 'Lina', 'Yasmine', 'Sonia', 'Nour', 'Amira', 'Rania',
        'Ines', 'Salma', 'Fatma', 'Asma', 'Dorra', 'Rim', 'Hana', 'Wafa',
        'Emna', 'Maissa', 'Chaima', 'Rym', 'Houda', 'Olfa', 'Sarra',
        'Manel', 'Sabrine', 'Nesrine',
    ];

    private static array $noms = [
        'Ben Salem', 'Trabelsi', 'Chabbi', 'Mansouri', 'Oueslati', 'Ayari',
        'Jebali', 'Riahi', 'Belhaj', 'Ferchichi', 'Hammami', 'Khalfaoui',
        'Mezghani', 'Dridi', 'Nasri', 'Guesmi', 'Snoussi', 'Mahjoub',
        'Cherif', 'Hamdi', 'Ben Amor', 'Ben Ali', 'Ben Salah', 'Kchouk',
        'Bouazizi', 'Saidi', 'Khelifi', 'Zouari', 'Lassoued', 'Turki',
    ];

    private static array $villes = [
        'Tunis', 'Sfax', 'Sousse', 'Kairouan', 'Bizerte',
        'Gabès', 'Ariana', 'Gafsa', 'Monastir', 'Nabeul',
    ];

    private static array $rues = [
        'Habib Bourguiba', 'de la République', 'Ibn Khaldoun',
        'du 20 Mars', 'de Carthage', "de l'Indépendance",
        'Ali Belhouane', 'du 7 Novembre', 'Farhat Hached',
    ];

    public function definition(): array
    {
        $estHomme = $this->faker->boolean();
        $prenom   = $estHomme
            ? $this->faker->randomElement(self::$prenomsH)
            : $this->faker->randomElement(self::$prenomsF);
        $nom   = $this->faker->randomElement(self::$noms);
        $ville = $this->faker->randomElement(self::$villes);
        $rue   = $this->faker->randomElement(self::$rues);

        // Email lisible dérivé du prénom et du nom.
        // Le suffixe numérique unique évite les collisions quand deux patients
        // partagent le même prénom+nom (tables de noms limitées).
        $slug  = Str::lower(Str::ascii("{$prenom}.{$nom}"));
        $slug  = preg_replace('/\s+/', '-', $slug);
        $email = $slug . $this->faker->unique()->numberBetween(1, 9999) . '@patient.tn';

        return [
            'user_id' => User::factory()->state([
                'role'  => 'patient',
                'name'  => "{$prenom} {$nom}",
                'email' => $email,
                // 'password' et 'email_verified_at' viennent des defaults
                // de UserFactory — plain text 'password', haché une seule fois
                // par le cast 'hashed' du modèle User.
            ]),
            'nom'            => $nom,
            'prenom'         => $prenom,
            'telephone'      => $this->faker->randomElement(['2', '4', '5', '7', '9'])
                                . $this->faker->numerify('######'),
            'date_naissance' => $this->faker->dateTimeBetween('-65 years', '-18 years')
                                    ->format('Y-m-d'),
            'adresse'        => $this->faker->numberBetween(1, 120)
                                . ', Rue ' . $rue . ', ' . $ville,
        ];
    }
}
