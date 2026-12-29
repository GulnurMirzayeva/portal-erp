<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitorItem extends Model
{
    protected $fillable = [
        'year',
        'category',
        'company_name',
        'item_name',
        'sort_order',
        'is_own',
    ];

    protected $casts = [
        'year' => 'integer',
        'sort_order' => 'integer',
        'is_own' => 'boolean',
    ];

    public function prices()
    {
        return $this->hasMany(CompetitorPrice::class);
    }
}
