<?php

namespace App\Models;

use App\Services\WorkerTypeService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_INTERN = 'intern';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ON_VACATION = 'on_vacation';
    public const STATUS_SICK_LEAVE = 'sick_leave';
    public const STATUS_OFFBOARDING = 'offboarding';
    public const STATUS_DISMISSED = 'dismissed';
    public const STATUS_INACTIVE = 'inactive';

    public const ALL_STATUSES = [
        self::STATUS_INTERN,
        self::STATUS_ACTIVE,
        self::STATUS_ON_VACATION,
        self::STATUS_SICK_LEAVE,
        self::STATUS_OFFBOARDING,
        self::STATUS_DISMISSED,
        self::STATUS_INACTIVE,
    ];

    public const QR_ALLOWED_STATUSES = [
        self::STATUS_INTERN,
        self::STATUS_ACTIVE,
        self::STATUS_OFFBOARDING,
    ];

    protected $fillable = [
        'portal_worker_id',
        'first_name',
        'last_name',
        'father_name',
        'photo_path',
        'full_name',
        'tabel_display_name',
        'phone',
        'pin_code',
        'gender',
        'is_intern',
        'branch_id',
        'status',
        'hire_date',
        'dismissal_date',
        'requires_qr',
        'work_start_time',
        'work_end_time',
        'weekend_work_start_time',
        'weekend_work_end_time',
        'grace_period_minutes',
        'weekly_off_days',
        'annual_vacation_days',
        'personal_tariff',
        'registered_device_uuid',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'is_intern' => 'boolean',
            'requires_qr' => 'boolean',
            'grace_period_minutes' => 'integer',
            'weekly_off_days' => 'integer',
            'annual_vacation_days' => 'integer',
            'personal_tariff' => 'decimal:2',
            'hire_date' => 'date',
            'dismissal_date' => 'date',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id');
    }

    /**
     * Stajçı ştatda yer tutmur (TT §1), amma QR ilə qeyd olunur.
     */
    public function occupiesStaffSlot(): bool
    {
        return !$this->is_intern && $this->status !== self::STATUS_INTERN;
    }

    /**
     * Əməkdaş cari statusuna görə QR giriş edə bilərmi? (TT §3.6)
     */
    public function canCheckInByQr(): bool
    {
        return in_array($this->status, self::QR_ALLOWED_STATUSES, true);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (empty($this->photo_path)) {
            return null;
        }

        if (str_starts_with($this->photo_path, 'http://') || str_starts_with($this->photo_path, 'https://')) {
            return $this->photo_path;
        }

        return asset('storage/' . ltrim($this->photo_path, '/'));
    }

    /**
     * Vəzifələr (Çoxlu vəzifə: məs. Administrator + Resepşn)
     */
    public function workerTypes(): BelongsToMany
    {
        return $this->belongsToMany(WorkerType::class, 'employee_worker_types')
            ->withPivot('is_primary')
            ->withTimestamps()
            ->orderByPivot('is_primary', 'desc')
            ->orderBy('tabel_sort_order');
    }

    /**
     * Əsas vəzifə
     */
    public function primaryWorkerType(): ?WorkerType
    {
        return $this->workerTypes()->wherePivot('is_primary', true)->first()
            ?: $this->workerTypes()->first();
    }

    /**
     * Filiallar (1 əsas filial + Kuratorlar üçün əlavə idarə etdiyi filiallar)
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(AttendanceBranch::class, 'employee_branches', 'employee_id', 'attendance_branch_id')
            ->withPivot(['portal_branch_id', 'is_primary'])
            ->withTimestamps()
            ->orderByPivot('is_primary', 'desc');
    }

    /**
     * Əsas filial
     */
    public function primaryBranch(): ?AttendanceBranch
    {
        return $this->branches()->wherePivot('is_primary', true)->first()
            ?: $this->branches()->first();
    }

    /**
     * İdarə etdiyi əlavə filiallar (Kurator üçün)
     */
    public function managedBranches(): BelongsToMany
    {
        return $this->branches()->wherePivot('is_primary', false);
    }

    /**
     * Baxdığı oyunlar (Aktyor / Oyun rolları üçün)
     */
    public function games(): HasMany
    {
        return $this->hasMany(EmployeeGame::class, 'employee_id');
    }

    /**
     * Status və vəzifə keçid tarixçələri (Stajorluqdan daimiyə və s.)
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(EmployeeStatusHistory::class, 'employee_id')->latest('effective_date');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EmployeeSchedule::class, 'employee_id');
    }

    public function hrDocuments(): HasMany
    {
        return $this->hasMany(HrDocument::class, 'employee_id')->latest('start_date')->latest('id');
    }

    /**
     * Cari (və ya seçilmiş) təqvim ili üzrə ödənişli əmək məzuniyyəti balansını qaytarır.
     * Hər yeni ildə avtomatik sıfırlanır.
     */
    public function getVacationBalance(?int $year = null): array
    {
        $year = $year ?: (int) Carbon::now()->year;
        $limit = (int) ($this->annual_vacation_days ?? 21);

        $used = (int) HrDocument::where('employee_id', $this->id)
            ->where('type', HrDocument::TYPE_VACATION)
            ->where('sub_type', 'annual_vacation')
            ->where('status', HrDocument::STATUS_APPROVED)
            ->whereYear('start_date', $year)
            ->sum('days_count');

        return [
            'year' => $year,
            'limit' => $limit,
            'used' => $used,
            'remaining' => max(0, $limit - $used),
        ];
    }

    /**
     * İşçinin əsas vəzifəsini (yüklü münasibətdən) qaytarır.
     */
    public function resolvedPrimaryRole(): ?WorkerType
    {
        $types = $this->relationLoaded('workerTypes') ? $this->workerTypes : $this->workerTypes()->get();
        return $types->firstWhere('pivot.is_primary', true) ?: $types->first();
    }

    /**
     * İşçinin Kurator vəzifəsində olub-olmadığını yoxlayır.
     */
    public function isCurator(): bool
    {
        $types = $this->relationLoaded('workerTypes') ? $this->workerTypes : $this->workerTypes()->get();
        return $types->contains(fn (WorkerType $t) => $t->slug === 'kurator' || mb_strtolower($t->name) === 'kurator');
    }

    /**
     * Verilmiş tarix üçün işçinin standart iş saatını (həftəsonu / həftəiçi) qaytarır.
     */
    public function resolveWorkTimesForDate(Carbon $date): ?array
    {
        if ($date->isWeekend() && !empty($this->weekend_work_start_time) && !empty($this->weekend_work_end_time)) {
            return [
                'start_time' => $this->weekend_work_start_time,
                'end_time' => $this->weekend_work_end_time,
                'is_weekend' => true,
            ];
        }

        if (!empty($this->work_start_time) && !empty($this->work_end_time)) {
            return [
                'start_time' => $this->work_start_time,
                'end_time' => $this->work_end_time,
                'is_weekend' => false,
            ];
        }

        return null;
    }

    /**
     * QR oxudanda işçi smen seçməlidirmi? (Vəzifə qaydasına əsasən)
     */
    public function shouldSelectShiftOnQr(): bool
    {
        $primary = $this->resolvedPrimaryRole();
        return $primary ? (bool) $primary->select_shift_on_qr : true;
    }

    /**
     * Gecikməyə görə izahat tələb olunurmu? (Vəzifə qaydasına əsasən)
     */
    public function requiresLateExplanation(): bool
    {
        $primary = $this->resolvedPrimaryRole();
        return $primary ? (bool) $primary->require_late_explanation : false;
    }

    /**
     * Tez çıxmağa görə icazə ərizəsi tələb olunurmu? (Vəzifə qaydasına əsasən)
     */
    public function requiresEarlyLeaveRequest(): bool
    {
        $primary = $this->resolvedPrimaryRole();
        return $primary ? (bool) $primary->require_early_leave_request : false;
    }

    /**
     * Tabel üçün formatlanmış qısa etiket (məs: Əliyev / akt, Səlimova / staj-res, adm-res)
     */
    public function getTabelRoleLabelAttribute(): string
    {
        $types = $this->relationLoaded('workerTypes') ? $this->workerTypes : $this->workerTypes()->get();
        return app(WorkerTypeService::class)->composeTabelLabel(
            $types,
            $this->gender,
            $this->is_intern,
            false
        );
    }

    /**
     * Tabeldə görünən ad (Soyad və ya Qısa ad)
     */
    public function getTabelNameAttribute(): string
    {
        if (!empty($this->tabel_display_name)) {
            return $this->tabel_display_name;
        }

        if (!empty($this->last_name)) {
            return $this->last_name;
        }

        return $this->full_name;
    }

    /**
     * Cinsiyyət adı (Azərbaycan dilində)
     */
    public function getGenderLabelAttribute(): string
    {
        return $this->gender === 'female' ? 'Qadın' : 'Kişi';
    }

    /**
     * Status adı (cari dilə uyğun: AZ / RU)
     */
    public function getStatusLabelAttribute(): string
    {
        $key = 'erp.employee_statuses.' . $this->status;
        $translated = __($key);

        return $translated !== $key ? $translated : (string) $this->status;
    }

    /**
     * İşçinin hal-hazırda açıq olan QR giriş logunu qaytarır (yalnız unikal worker ID üzrə)
     */
    public function currentCheckInLog(): ?AttendanceLog
    {
        $portalWorkerId = $this->portal_worker_id ?: $this->id;

        $attWorker = AttendanceWorker::where('portal_worker_id', $portalWorkerId)->first();

        if (!$attWorker && !empty($this->registered_device_uuid)) {
            $attWorker = AttendanceWorker::where('registered_device_uuid', $this->registered_device_uuid)->first();
        }

        return $attWorker?->currentCheckInLog();
    }

    /**
     * Növbəti gözlənilən QR hərəkəti (check_in yoxsa check_out)
     */
    public function getNextActionAttribute(): string
    {
        return $this->currentCheckInLog() ? 'check_out' : 'check_in';
    }
}
