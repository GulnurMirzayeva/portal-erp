<?php

namespace App\Services;

use App\Models\WorkerTimeType;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class WorkerTimeTypeService
{
    /**
     * Verilmiş ad (və varsa filial) üçün unikal slug yaradır.
     */
    public function generateUniqueSlug(string $name, ?int $branchId = null, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'time-type';
        }

        if ($branchId !== null) {
            $base .= '-b' . $branchId;
        }

        $slug = $base;
        $counter = 2;

        while (
            WorkerTimeType::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Verilmiş filial üçün keçərli aktiv iş vaxtı tiplərini qaytarır.
     * Əgər filialın özünəməxsus eyni adlı tipi varsa, o qlobal olanı üstələyə bilir.
     */
    public function getEffectiveTypesForBranch(?int $branchId, bool $onlyTimed = false): Collection
    {
        $query = WorkerTimeType::with('branch')
            ->active()
            ->forBranch($branchId)
            ->ordered();

        if ($onlyTimed) {
            $query->timed();
        }

        $all = $query->get();

        // Filiala özəl eyni adlı tip varsa, qlobal versiyanı əvəzləsin
        $branchSpecificNames = $all
            ->filter(fn (WorkerTimeType $t) => $branchId !== null && $t->attendance_branch_id === $branchId)
            ->map(fn (WorkerTimeType $t) => mb_strtolower(trim($t->name)))
            ->all();

        return $all->reject(function (WorkerTimeType $t) use ($branchSpecificNames) {
            return $t->attendance_branch_id === null
                && in_array(mb_strtolower(trim($t->name)), $branchSpecificNames, true);
        })->values();
    }
}
