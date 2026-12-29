<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmTrafficStatistic extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'crm_traffic_statistics';

    protected $fillable = [
        'date',
        'year',
        'month',
        'day',
        'instagram_messages',
        'instagram_followers_new',
        'instagram_followers_lost',
        'instagram_followers_net',
        'calls',
        'tiktok_followers_net',
        'website_users',
        'website_visits',
        'notes',
        'created_by',
        'updated_by',
        'manual_saved_at',
    ];

    protected $casts = [
        'date' => 'date',
        'year' => 'integer',
        'month' => 'integer',
        'day' => 'integer',
        'instagram_messages' => 'integer',
        'instagram_followers_new' => 'integer',
        'instagram_followers_lost' => 'integer',
        'instagram_followers_net' => 'integer',
        'calls' => 'integer',
        'tiktok_followers_net' => 'integer',
        'website_users' => 'integer',
        'website_visits' => 'integer',
        'manual_saved_at' => 'datetime',
    ];

    /**
     * İnstaqram xalis izləyici artımını hesabla (Yeni - Çıxan)
     */
    public function recalculateInstagramNet(): int
    {
        $this->instagram_followers_net = (int)$this->instagram_followers_new - (int)$this->instagram_followers_lost;
        return $this->instagram_followers_net;
    }

    /**
     * Sətirdə əllə daxil edilmiş (manual) hər hansı məlumat varmı?
     */
    public function hasManualData(): bool
    {
        return (int)$this->instagram_messages !== 0
            || (int)$this->instagram_followers_new !== 0
            || (int)$this->instagram_followers_lost !== 0
            || (int)$this->calls !== 0
            || (int)$this->tiktok_followers_net !== 0
            || trim((string)$this->notes) !== '';
    }

    /**
     * Sətir redaktə üçün kilidlənibmi?
     * - Manual data yazılıb saxlanılıbsa və saxlanma tarixi bugündən əvvəldirsə (səhərisi gün) -> kilidli.
     * - Köhnə (SQL ilə yüklənmiş) sətirlərdə manual_saved_at null olsa da, manual data varsa və date < bugün -> kilidli.
     * - Hələ yazılmamış (boş) köhnə günlər isə redaktəyə açıq qalır.
     */
    public function isEditLocked(): bool
    {
        if (!$this->exists || !$this->hasManualData()) {
            return false;
        }

        $today = Carbon::today();

        if ($this->manual_saved_at !== null) {
            return Carbon::parse($this->manual_saved_at)->lt($today);
        }

        return $this->date !== null && Carbon::parse($this->date)->lt($today);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
