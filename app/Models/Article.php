<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    public const JOURS_ALERTE = 60;

    protected $fillable = ['name', 'category', 'barcode', 'sale_price', 'cost_price', 'track_stock', 'quantity', 'min_quantity', 'expires_at', 'active'];

    protected $casts = ['track_stock' => 'boolean', 'active' => 'boolean', 'expires_at' => 'date:Y-m-d'];

    public function scopeStockBas(Builder $q): void
    {
        $q->where('active', true)->where('track_stock', true)->whereColumn('quantity', '<=', 'min_quantity');
    }

    public function scopePerimeBientot(Builder $q): void
    {
        $q->where('active', true)->where('quantity', '>', 0)->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', now()->addDays(self::JOURS_ALERTE));
    }

    /** 12.500 → « 12,5 » */
    public static function qte($quantite): string
    {
        return rtrim(rtrim(number_format((float) $quantite, 3, ',', ' '), '0'), ',');
    }
}
