<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AttendanceBranch extends Model
{
    public const BRAND_PORTAL_GAMES = 'portal_games';
    public const BRAND_PORTAL_KIDS = 'portal_kids';

    public const BRANDS = [
        self::BRAND_PORTAL_GAMES,
        self::BRAND_PORTAL_KIDS,
    ];

    public const STATUSES = ['active', 'repair', 'closed'];

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $branchIds = $user->accessibleBranchIds();

        if ($branchIds === null) {
            return $query;
        }

        if (empty($branchIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('attendance_branches.id', $branchIds);
    }

    protected $fillable = [
        'portal_branch_id',
        'name',
        'slug',
        'brand',
        'cover_image',
        'address',
        'phone',
        'area_sqm',
        'opened_at',
        'status',
        'qr_token',
        'latitude',
        'longitude',
        'map_url',
        'work_time_weekdays_start',
        'work_time_weekdays_end',
        'work_time_weekend_start',
        'work_time_weekend_end',
        'shift_boundary_time',
        'hr_user_id',
        'curator_employee_id',
        'admin_employee_id',
        'radius_meters',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'area_sqm' => 'decimal:2',
            'opened_at' => 'date',
            'radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hrUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_user_id');
    }

    public function curator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'curator_employee_id');
    }

    public function branchAdmin(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'admin_employee_id');
    }

    public function getBrandLabelAttribute(): string
    {
        $key = 'erp.brands.' . ($this->brand ?: self::BRAND_PORTAL_GAMES);
        $translated = __($key);

        return $translated !== $key ? $translated : 'Portal Games';
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (empty($this->cover_image)) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')) {
            return $this->cover_image;
        }

        return asset('storage/' . ltrim($this->cover_image, '/'));
    }

    /**
     * Cari gün üçün (həftəiçi və ya həftəsonu) işin başlama saatını qaytarır.
     */
    public function getTodayWorkStartTime(): ?string
    {
        $isWeekend = \Carbon\Carbon::now()->isWeekend();

        if ($isWeekend && !empty($this->work_time_weekend_start)) {
            return $this->work_time_weekend_start;
        }

        return $this->work_time_weekdays_start;
    }

    /**
     * Cari gün üçün (həftəiçi və ya həftəsonu) işin bitmə saatını qaytarır.
     */
    public function getTodayWorkEndTime(): ?string
    {
        $isWeekend = \Carbon\Carbon::now()->isWeekend();

        if ($isWeekend && !empty($this->work_time_weekend_end)) {
            return $this->work_time_weekend_end;
        }

        return $this->work_time_weekdays_end;
    }

    public function workers(): HasMany
    {
        return $this->hasMany(AttendanceWorker::class, 'attendance_branch_id');
    }

    public function activeWorkers(): HasMany
    {
        return $this->hasMany(AttendanceWorker::class, 'attendance_branch_id')->where('is_active', true);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'branch_id');
    }

    /**
     * Unikal QR token generasiya edir.
     */
    public static function generateUniqueToken(): string
    {
        do {
            $token = Str::random(24);
        } while (static::where('qr_token', $token)->exists());

        return $token;
    }

    /**
     * Skan üçün URL-i qaytarır.
     */
    public function getScanUrlAttribute(): string
    {
        return route('attendance.scan', ['token' => $this->qr_token]);
    }

    /**
     * Tənzimləmələrdəki vahid filial radiusunu qaytarır.
     */
    public function getRadiusMetersAttribute($value): int
    {
        return (int) AttendanceSetting::get('default_radius_meters', $value ?: 100);
    }
}
