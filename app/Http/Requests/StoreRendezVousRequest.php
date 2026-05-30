<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreRendezVousRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Règles de validation des champs uniquement.
     * La vérification anti-doublon (conflit de créneau) est volontairement
     * exclue d'ici et gérée dans le contrôleur via DB::transaction + lockForUpdate
     * pour garantir l'atomicité et éviter les race conditions.
     */
    public function rules(): array
    {
        return [
            'medecin_id' => ['required', 'exists:medecins,id'],
            'date'       => ['required', 'date', 'after_or_equal:today'],
            'heure'      => ['required', 'date_format:H:i', $this->heureOuvertureClosure()],
            'motif'      => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'medecin_id.required' => 'Veuillez sélectionner un médecin.',
            'medecin_id.exists'   => 'Ce médecin n\'existe pas dans le système.',
            'date.required'       => 'La date est obligatoire.',
            'date.date'           => 'La date fournie n\'est pas valide.',
            'date.after_or_equal' => 'La date doit être aujourd\'hui ou dans le futur.',
            'heure.required'      => 'L\'heure est obligatoire.',
            'heure.date_format'   => 'L\'heure doit être au format HH:mm (ex : 09:30).',
            'motif.required'      => 'Le motif de consultation est obligatoire.',
            'motif.min'           => 'Le motif doit contenir au moins :min caractères.',
            'motif.max'           => 'Le motif ne peut pas dépasser :max caractères.',
        ];
    }

    /**
     * Vérifie que l'heure est dans les horaires d'ouverture (08:00 – 18:00).
     */
    private function heureOuvertureClosure(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (!preg_match('/^\d{2}:\d{2}$/', (string) $value)) {
                return; // déjà couvert par date_format:H:i
            }
            [$h, $m] = array_map('intval', explode(':', (string) $value));
            $minutes = $h * 60 + $m;
            if ($minutes < 8 * 60 || $minutes > 18 * 60) {
                $fail('Les consultations sont disponibles entre 08h00 et 18h00 uniquement.');
            }
        };
    }
}
