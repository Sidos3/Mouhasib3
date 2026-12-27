<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommandeLine extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'name', 'quantity', 'unit_price'];
}
