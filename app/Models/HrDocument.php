<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrDocument extends Model
{
    use SoftDeletes;

    public const TYPE_EXPLANATION = 'explanation';
    public const TYPE_APPLICATION = 'application';
    public const TYPE_LEAVE = 'leave';
    public const TYPE_VACATION = 'vacation';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const TYPES = [
        self::TYPE_EXPLANATION => 'İzahat',
        self::TYPE_APPLICATION => 'Ərizə',
        self::TYPE_LEAVE => 'İcazə',
        self::TYPE_VACATION => 'Məzuniyyət',
    ];

    public const TYPE_PLURALS = [
        self::TYPE_EXPLANATION => 'İzahatlar',
        self::TYPE_APPLICATION => 'Ərizələr',
        self::TYPE_LEAVE => 'İcazələr',
        self::TYPE_VACATION => 'Məzuniyyətlər',
    ];

    public const SUB_TYPES = [
        self::TYPE_EXPLANATION => [
            'late_arrival' => 'Gecikmə izahatı',
            'absence' => 'İşə gəlməmə izahatı',
            'discipline' => 'İntizam / İşdaxili izahat',
            'other' => 'Digər izahat',
        ],
        self::TYPE_APPLICATION => [
            'early_leave' => 'Tez çıxma ərizəsi',
            'hire' => 'İşə qəbul ərizəsi',
            'resignation' => 'İşdən çıxma ərizəsi',
            'transfer' => 'Filial / Vəzifə dəyişikliyi',
            'other' => 'Digər ərizə',
        ],
        self::TYPE_LEAVE => [
            'daily_leave' => 'Günlük icazə',
            'hourly_leave' => 'Saatlıq icazə',
            'family_leave' => 'Ailə / Şəxsi icazə',
        ],
        self::TYPE_VACATION => [
            'annual_vacation' => 'Əmək məzuniyyəti (ödənişli)',
            'unpaid_vacation' => 'Öz hesabına məzuniyyət',
            'sick_leave' => 'Xəstəlik / Bülleten',
        ],
    ];

    protected $fillable = [
        'employee_id',
        'type',
        'sub_type',
        'title',
        'start_date',
        'end_date',
        'days_count',
        'hours_count',
        'description',
        'file_path',
        'file_original_name',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'review_note',
        'synced_to_tabel',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'days_count' => 'integer',
            'hours_count' => 'float',
            'reviewed_at' => 'datetime',
            'synced_to_tabel' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getSubTypeLabelAttribute(): string
    {
        if (!$this->sub_type) {
            return $this->title ?: $this->type_label;
        }

        return self::SUB_TYPES[$this->type][$this->sub_type] ?? $this->sub_type;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Təsdiqləndi',
            self::STATUS_REJECTED => 'Rədd edildi',
            default => 'Gözləmədə',
        };
    }

    /**
     * Bu sənəd illik ödənişli məzuniyyət balansından çıxılmalıdırmı?
     */
    public function deductsFromAnnualVacation(): bool
    {
        return $this->type === self::TYPE_VACATION
            && $this->sub_type === 'annual_vacation'
            && $this->status === self::STATUS_APPROVED;
    }
}
