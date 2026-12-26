<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une ligne d'écriture : un compte, au débit ou au crédit. */
class Entry extends Model
{
    protected $fillable = ['compte_id', 'debit', 'credit'];

    protected $casts = ['debit' => 'decimal:2', 'credit' => 'decimal:2'];

    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }

    public function compte()
    {
        return $this->belongsTo(Compte::class);
    }
}
