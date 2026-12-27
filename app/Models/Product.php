<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    public function scopeEnVente(Builder $q): void
    {
        $q->where('quantity', '>', 0)->where('price', '>', 0);
    }

    public function fournisseur()
    {
        return $this->belongsTo(User::class, 'fournisseur_user_id');
    }
}
