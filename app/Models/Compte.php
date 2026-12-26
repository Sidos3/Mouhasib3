<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compte extends Model
{
    use HasFactory;

    public const TYPES = ['Actif', 'Passif', 'Capitaux propres', 'Revenu', 'Dépense'];

    public const CLASSES = [
        1 => 'Comptes de capitaux',
        2 => "Comptes d'immobilisations",
        3 => 'Comptes de stocks et en-cours',
        4 => 'Comptes de tiers',
        5 => 'Comptes financiers',
        6 => 'Comptes de charges',
        7 => 'Comptes de produits',
    ];

    protected $fillable = ['nom', 'type', 'classe', 'numero_compte'];

    protected $casts = ['classe' => 'integer'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function entries()
    {
        return $this->hasMany(Entry::class);
    }
}
