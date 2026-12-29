<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitorPrice extends Model
{
    protected $fillable = [
        'competitor_item_id',
        'year',
        'month',
        'weekday_price',
        'weekend_price',
        'promo_note',
        'weekday_color',
        'weekend_color',
        'promo_color',
        'updated_by',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function item()
    {
        return $this->belongsTo(CompetitorItem::class, 'competitor_item_id');
    }
}
