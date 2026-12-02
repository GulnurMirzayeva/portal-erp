<?php

namespace App\Models;

use App\Services\WorkerTimeTypeService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkerTimeType extends Model
{
    use SoftDeletes;

    protected $table = 'worker_time_types';

    protected $fillable = [
        'name',
        'short_code',
        'slug',
        'attendance_branch_id',
        'has_time',
        'start_time',
        'end_time',
        'weekend_start_time',
        'weekend_end_time',
        'holiday_start_time',
        'holiday_end_time',
        'grace_period_minutes',
        'is_working_day',
        'is_paid',
        'badge_color',
        'sort_order',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'attendance_branch_id' => 'integer',
            'has_time' => 'boolean',
            'grace_period_minutes' => 'integer',
            'is_working_day' => 'boolean',
            'is_paid' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Spesifik filial (null olduqda bütün filiallara aiddir).
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(AttendanceBranch::class, 'attendance_branch_id');
    }

    /* =====================================================================
     * SCOPES
     * ===================================================================== */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeTimed(Builder $query): Builder
    {
        return $query->where('has_time', true);
    }

    public function scopeUntimed(Builder $query): Builder
    {
        return $query->where('has_time', false);
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('attendance_branch_id');
    }

    /**
     * Müəyyən filiala uyğun olan bütün vaxt tiplərini qaytarır
     * (həm qlobal / bütün filiallar, həm də məhz bu filiala aid olanlar).
     */
    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        return $query->where(function (Builder $q) use ($branchId) {
            $q->whereNull('attendance_branch_id');
            if ($branchId !== null) {
                $q->orWhere('attendance_branch_id', $branchId);
            }
        });
    }

    /* =====================================================================
     * ACCESSORS & HELPERS
     * ===================================================================== */

    /**
     * Saat aralığını formatlı qaytarır (məs: "10:00 – 19:00").
     */
    public function getTimeRangeAttribute(): ?string
    {
        if (!$this->has_time || !$this->start_time || !$this->end_time) {
            return null;
        }

        return "{$this->start_time} – {$this->end_time}";
    }

    public function getWeekendTimeRangeAttribute(): ?string
    {
        if (!$this->has_time || !$this->weekend_start_time || !$this->weekend_end_time) {
            return null;
        }

        return "{$this->weekend_start_time} – {$this->weekend_end_time}";
    }

    public function getHolidayTimeRangeAttribute(): ?string
    {
        if (!$this->has_time || !$this->holiday_start_time || !$this->holiday_end_time) {
            return null;
        }

        return "{$this->holiday_start_time} – {$this->holiday_end_time}";
    }

    /**
     * Verilmiş tarix üçün keçərli başlama/bitmə saatını qaytarır.
     * Prioritet: Bayram (PortalWebsite holiday_days) -> Həftəsonu -> Həftəiçi.
     */
    public function resolveScheduleForDate(Carbon $date, ?bool $isHoliday = null): ?array
    {
        if (!$this->has_time || !$this->start_time || !$this->end_time) {
            return null;
        }

        $holiday = $isHoliday ?? app(WorkerTimeTypeService::class)->isHoliday($date);

        if ($holiday) {
            if ($this->holiday_start_time && $this->holiday_end_time) {
                return [
                    'start_time' => $this->holiday_start_time,
                    'end_time' => $this->holiday_end_time,
                    'source' => 'holiday',
                ];
            }
            if ($this->weekend_start_time && $this->weekend_end_time) {
                return [
                    'start_time' => $this->weekend_start_time,
                    'end_time' => $this->weekend_end_time,
                    'source' => 'holiday_weekend_fallback',
                ];
            }
        }

        if ($date->isWeekend() && $this->weekend_start_time && $this->weekend_end_time) {
            return [
                'start_time' => $this->weekend_start_time,
                'end_time' => $this->weekend_end_time,
                'source' => 'weekend',
            ];
        }

        return [
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'source' => 'weekday',
        ];
    }

    /**
     * Smenin gecəyarısını keçib-keçmədiyini yoxlayır (məs: 22:00 – 06:00).
     */
    public function isOvernightShift(): bool
    {
        if (!$this->has_time || !$this->start_time || !$this->end_time) {
            return false;
        }

        return $this->timeToMinutes($this->end_time) <= $this->timeToMinutes($this->start_time);
    }

    /**
     * Smenin müddətini dəqiqə ilə hesablayır (gecə növbələrini dəstəkləyir).
     */
    public function getDurationMinutesAttribute(): ?int
    {
        if (!$this->has_time || !$this->start_time || !$this->end_time) {
            return null;
        }

        $start = $this->timeToMinutes($this->start_time);
        $end = $this->timeToMinutes($this->end_time);

        if ($end <= $start) {
            $end += 24 * 60;
        }

        return $end - $start;
    }

    /**
     * Smenin müddətini oxunaqlı mətn kimi qaytarır (məs: "9 saat", "8 saat 30 dəq").
     */
    public function getDurationLabelAttribute(): ?string
    {
        $minutes = $this->duration_minutes;
        if ($minutes === null) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        if ($hours > 0 && $rem > 0) {
            return "{$hours} saat {$rem} dəq";
        }
        if ($hours > 0) {
            return "{$hours} saat";
        }

        return "{$rem} dəq";
    }

    /**
     * Filial əhatə dairəsinin adını qaytarır.
     */
    public function getBranchScopeLabelAttribute(): string
    {
        if (!$this->attendance_branch_id) {
            return 'Bütün filiallar';
        }

        return $this->branch?->name ?? "Filial #{$this->attendance_branch_id}";
    }

    private function timeToMinutes(string $hhmm): int
    {
        $parts = explode(':', $hhmm);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);

        return ($h * 60) + $m;
    }
}
