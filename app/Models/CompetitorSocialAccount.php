<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitorSocialAccount extends Model
{
    protected $fillable = [
        'year',
        'category',
        'company_name',
        'platform',
        'profile_url',
        'sort_order',
        'is_own',
    ];

    protected $casts = [
        'year' => 'integer',
        'sort_order' => 'integer',
        'is_own' => 'boolean',
    ];

    public function metrics()
    {
        return $this->hasMany(CompetitorSocialMetric::class);
    }
}
