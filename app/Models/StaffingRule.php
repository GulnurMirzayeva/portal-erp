<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffingRule extends Model
{
    protected $fillable = [
        'games_count',
        'actors_per_shift',
        'receptionists_per_shift',
        'admins_per_branch',
        'effective_from',
        'created_by_user_id',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'games_count' => 'integer',
            'actors_per_shift' => 'integer',
            'receptionists_per_shift' => 'integer',
            'admins_per_branch' => 'integer',
            'effective_from' => 'date',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Gün ərzində cəmi yer sayı (2 növbə × (aktyor + resepşn)).
     * Admin işçilərin sırasındandır, əlavə yer tutmur (TT §3.1).
     */
    public function getDailyTotalAttribute(): int
    {
        return ($this->actors_per_shift + $this->receptionists_per_shift) * 2;
    }
}
