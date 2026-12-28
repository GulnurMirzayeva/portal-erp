<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameMaintenanceLog extends Model
{
    public const TYPE_ISSUE = 'issue';
    public const TYPE_REPAIR = 'repair';

    public const STATUS_OPEN = 'open';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED = 'resolved';

    public const SEVERITIES = ['low', 'medium', 'high', 'critical'];

    protected $fillable = [
        'game_erp_profile_id',
        'attendance_branch_id',
        'type',
        'severity',
        'status',
        'title',
        'description',
        'resolution_note',
        'reported_by_user_id',
        'resolved_by_user_id',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function gameProfile(): BelongsTo
    {
        return $this->belongsTo(GameErpProfile::class, 'game_erp_profile_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(AttendanceBranch::class, 'attendance_branch_id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }
}
