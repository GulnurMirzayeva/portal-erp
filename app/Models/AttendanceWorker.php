<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceWorker extends Model
{
    protected $fillable = [
        'portal_worker_id',
        'portal_branch_id',
        'attendance_branch_id',
        'name',
        'phone',
        'pin_code',
        'registered_device_uuid',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(AttendanceBranch::class, 'attendance_branch_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'worker_id');
    }

    /**
     * Bu QR işçisinə uyğun ERP Employee kartını tapır.
     */
    public function resolveEmployee(): ?Employee
    {
        if ($this->portal_worker_id) {
            $emp = Employee::with(['workerTypes', 'branches', 'games'])
                ->where(function ($q) {
                    $q->where('id', $this->portal_worker_id)
                      ->orWhere('portal_worker_id', $this->portal_worker_id);
                })
                ->first();
            if ($emp) {
                return $emp;
            }
        }

        if ($this->phone) {
            return Employee::with(['workerTypes', 'branches', 'games'])
                ->where('phone', $this->phone)
                ->first();
        }

        return null;
    }

    /**
     * İşçinin son uğurlu logunu qaytarır.
     */
    public function lastSuccessLog(): ?AttendanceLog
    {
        return $this->logs()
            ->where('status', 'success')
            ->latest('scanned_at')
            ->latest('id')
            ->first();
    }

    /**
     * İşçinin bu gün üçün son qeydiyyatını qaytarır.
     */
    public function todayLastLog()
    {
        return $this->logs()
            ->where('date', date('Y-m-d'))
            ->where('status', 'success')
            ->latest('scanned_at')
            ->first();
    }

    public const MAX_SESSION_HOURS = 18;
    public const OVERNIGHT_CUTOFF_HOUR = 7;

    /**
     * İşçi hazırda qısa müddətlik fasilədədirmi?
     */
    public function isOnBreak(): bool
    {
        $lastLog = $this->lastSuccessLog();
        return $lastLog && $lastLog->type === 'break_out' && $this->currentCheckInLog() !== null;
    }

    /**
     * İşçinin hal-hazırda açıq olan (tam çıxış edilməmiş) giriş logunu qaytarır.
     * Dünənki bağlanmamış girişlər növbəti gün saat 07:00-dan sonra (və ya 18 saatı keçdikdə)
     * avtomatik bitmiş sayılır ki, işçi səhər gələndə yenidən "Giriş" edə bilsin.
     */
    public function currentCheckInLog(): ?AttendanceLog
    {
        $lastLog = $this->lastSuccessLog();

        if (!$lastLog || $lastLog->type === 'check_out') {
            return null;
        }

        $checkIn = $lastLog->type === 'check_in'
            ? $lastLog
            : $this->logs()
                ->where('status', 'success')
                ->where('type', 'check_in')
                ->latest('scanned_at')
                ->latest('id')
                ->first();

        if (!$checkIn || !$checkIn->scanned_at) {
            return null;
        }

        $now = \Carbon\Carbon::now();
        $checkInDate = $checkIn->date ? $checkIn->date->toDateString() : $checkIn->scanned_at->toDateString();
        $todayStr = $now->toDateString();

        if ($checkInDate === $todayStr) {
            return $checkIn;
        }

        $yesterdayStr = (clone $now)->subDay()->toDateString();
        $isValidOvernight = $checkInDate === $yesterdayStr
            && $now->hour < self::OVERNIGHT_CUTOFF_HOUR
            && $checkIn->scanned_at->diffInMinutes($now) <= self::MAX_SESSION_HOURS * 60;

        return $isValidOvernight ? $checkIn : null;
    }

    /**
     * Növbəti gözlənilən hərəkət (check_in, break_in, yoxsa check_out).
     */
    public function getNextActionAttribute(): string
    {
        $lastLog = $this->lastSuccessLog();

        if (!$lastLog || $lastLog->type === 'check_out') {
            return 'check_in';
        }

        if ($lastLog->type === 'break_out') {
            return 'break_in';
        }

        return 'check_out';
    }
}
