<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSchedule extends Model
{
    public const SHIFT_FIRST = 1;
    public const SHIFT_SECOND = 2;
    public const SHIFT_DOUBLE = 3; // 1+2 ikiqat növbə

    public const ROLE_ACTOR = 'actor';
    public const ROLE_RECEPTION = 'reception';

    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_REJECTED = 'rejected';

    protected $fillable = [
        'employee_id',
        'attendance_branch_id',
        'date',
        'worker_time_type_id',
        'shift_number',
        'role_slot',
        'is_branch_admin',
        'is_substitution',
        'is_double_shift',
        'approval_status',
        'approved_by_user_id',
        'status_code',
        'source',
        'is_edited',
        'edited_by_user_id',
        'edited_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'shift_number' => 'integer',
            'is_branch_admin' => 'boolean',
            'is_substitution' => 'boolean',
            'is_double_shift' => 'boolean',
            'is_edited' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(AttendanceBranch::class, 'attendance_branch_id');
    }

    public function timeType(): BelongsTo
    {
        return $this->belongsTo(WorkerTimeType::class, 'worker_time_type_id');
    }

    public function editedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function coversShift(int $shiftNum): bool
    {
        if ($this->shift_number === self::SHIFT_DOUBLE || $this->is_double_shift) {
            return in_array($shiftNum, [1, 2], true);
        }

        return $this->shift_number === $shiftNum;
    }

    public function isWorkingShift(): bool
    {
        return in_array($this->shift_number, [self::SHIFT_FIRST, self::SHIFT_SECOND, self::SHIFT_DOUBLE], true);
    }

    /**
     * Tabel / Qrafik xanasında görünən mətn.
     */
    public function getDisplayLabelAttribute(): string
    {
        if ($this->shift_number === self::SHIFT_DOUBLE || $this->is_double_shift) {
            return '1+2';
        }
        if ($this->shift_number === self::SHIFT_FIRST) {
            return '1-ci';
        }
        if ($this->shift_number === self::SHIFT_SECOND) {
            return '2-ci';
        }
        if ($this->timeType) {
            return $this->timeType->name;
        }

        return $this->status_code ?: 'Off';
    }
}
