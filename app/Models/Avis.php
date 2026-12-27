<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Avis d'une entreprise sur son comptable. */
class Avis extends Model
{
    protected $table = 'avis';

    protected $fillable = ['comptable_user_id', 'stars', 'comment'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
