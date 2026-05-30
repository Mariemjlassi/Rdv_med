<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RendezVous extends Model
{
    use HasFactory;

    protected $table = 'rendez_vous';
    protected $fillable = [
        'patient_id', 'medecin_id', 'date', 'heure', 'motif', 'statut',
        'urgence_score', 'categorie_ia', 'presence_probability',
    ];

    protected $casts = [
        'date' => 'date'
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medecin()
    {
        return $this->belongsTo(Medecin::class);
    }
}