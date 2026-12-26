<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'fournisseur_user_id',
        'product_name',
        'product_type',
        'price',
        'quantity',
    ];

    protected $casts = ['price' => 'decimal:2', 'quantity' => 'integer'];

    public function fournisseur()
    {
        return $this->belongsTo(User::class, 'fournisseur_user_id');
    }
}
