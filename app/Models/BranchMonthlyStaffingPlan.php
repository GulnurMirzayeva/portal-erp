<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchMonthlyStaffingPlan extends Model
{
    protected $fillable = [
        'attendance_branch_id',
        'year',
        'month',
        'planned_headcount',
        'note',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'attendance_branch_id' => 'integer',
            'year' => 'integer',
            'month' => 'integer',
            'planned_headcount' => 'integer',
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
}
