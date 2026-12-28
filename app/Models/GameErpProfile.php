<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameErpProfile extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REPAIR = 'repair';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_PREPARING = 'preparing';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_REPAIR,
        self::STATUS_CLOSED,
        self::STATUS_PREPARING,
    ];

    protected $fillable = [
        'portal_game_id',
        'attendance_branch_id',
        'brand',
        'area_sqm',
        'rooms_count',
        'fear_level',
        'difficulty_level',
        'scenario_actors_count',
        'scenario_roles',
        'extra_actors_count',
        'status',
        'launched_at',
        'actor_instructions',
        'prep_checklist',
        'props_costume_makeup',
        'tech_electronics',
        'safety_rules',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'portal_game_id' => 'integer',
            'attendance_branch_id' => 'integer',
            'area_sqm' => 'decimal:2',
            'rooms_count' => 'integer',
            'fear_level' => 'integer',
            'difficulty_level' => 'integer',
            'scenario_actors_count' => 'integer',
            'extra_actors_count' => 'integer',
            'launched_at' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(AttendanceBranch::class, 'attendance_branch_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(GameMaintenanceLog::class, 'game_erp_profile_id')->latest('id');
    }

    public function getStatusLabelAttribute(): string
    {
        $key = 'erp.game_statuses.' . ($this->status ?: self::STATUS_ACTIVE);
        $translated = __($key);

        return $translated !== $key ? $translated : (string) $this->status;
    }

    /**
     * TT §3.1 — Yalnız "işləyir" statuslu oyunlar ştat hesabında sayılır.
     */
    public function countsForStaffing(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
