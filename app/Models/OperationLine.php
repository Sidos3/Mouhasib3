<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationLine extends Model
{
    public $timestamps = false;

    protected $fillable = ['article_id', 'name', 'quantity', 'unit_price', 'unit_cost', 'stocked', 'total'];

    protected $casts = ['stocked' => 'boolean'];
}
