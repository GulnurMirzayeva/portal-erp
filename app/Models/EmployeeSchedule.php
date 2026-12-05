<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSchedule extends Model
{
    protected $fillable = [
        'employee_id',
        'attendance_branch_id',
        'date',
        'worker_time_type_id',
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

    /**
     * Tabel xanasında görünən mətn (smen adı və ya status kodu).
     */
    public function getDisplayLabelAttribute(): string
    {
        if ($this->timeType) {
            return $this->timeType->name;
        }

        return $this->status_code ?: 'Off';
    }
}
