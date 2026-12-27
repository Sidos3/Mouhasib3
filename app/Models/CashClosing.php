<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashClosing extends Model
{
    protected $fillable = ['user_id', 'expected', 'counted', 'deposited', 'withdrawn', 'note'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
