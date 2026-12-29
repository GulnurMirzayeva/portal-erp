<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitorSocialMetric extends Model
{
    protected $fillable = [
        'competitor_social_account_id',
        'year',
        'month',
        'value',
        'cell_color',
        'updated_by',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function account()
    {
        return $this->belongsTo(CompetitorSocialAccount::class, 'competitor_social_account_id');
    }
}
