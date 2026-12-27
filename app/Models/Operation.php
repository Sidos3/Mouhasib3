<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une opération du quotidien ; son écriture comptable est créée automatiquement. */
class Operation extends Model
{
    public const TYPES = [
        'vente' => 'Vente',
        'achat' => 'Achat',
        'depense' => 'Dépense',
        'ancienne' => 'Ancienne dette',
        'encaissement' => 'Paiement reçu',
        'reglement' => 'Paiement fournisseur',
    ];

    public const MOYENS = ['especes' => 'Espèces', 'mobile' => 'Paiement mobile', 'banque' => 'Banque'];

    protected $fillable = ['user_id', 'contact_id', 'journal_id', 'type', 'number', 'date', 'total', 'paid', 'method', 'note', 'token', 'cancelled_at'];

    protected $casts = ['date' => 'date:Y-m-d', 'cancelled_at' => 'datetime'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function lines()
    {
        return $this->hasMany(OperationLine::class);
    }
}
