<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Une écriture comptable : un en-tête et au moins deux lignes équilibrées. */
class Journal extends Model
{
    use HasFactory;

    public const CODES = [
        'Achat' => 'Achat',
        'Vente' => 'Vente',
        'General' => 'Général',
        'Banque' => 'Banque',
    ];

    protected $fillable = ['date', 'libelle', 'code_journal', 'user_id', 'automatic'];

    protected $casts = ['date' => 'date:Y-m-d', 'automatic' => 'boolean'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function entries()
    {
        return $this->hasMany(Entry::class);
    }
}
