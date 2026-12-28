<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'employee_id', 'preferred_locale', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    public const GLOBAL_BRANCH_ROLES = [
        'Admin',
        'Owner',
        'Director',
        'Accountant',
        'Technician',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'employee_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function assignedBranches(): BelongsToMany
    {
        return $this->belongsToMany(
            AttendanceBranch::class,
            'user_branches',
            'user_id',
            'attendance_branch_id'
        )->withTimestamps();
    }

    /**
     * Bütün filiallara çıxışı varmı? (Sahibkar, Direktor, Mühasib, Texnik, Admin)
     */
    public function hasGlobalBranchAccess(): bool
    {
        return $this->hasAnyRole(self::GLOBAL_BRANCH_ROLES);
    }

    /**
     * İstifadəçinin çıxışı olan filial ID-lərini qaytarır.
     * null => bütün filiallar açıqdır.
     * int[] => yalnız bu filial ID-ləri açıqdır.
     */
    public function accessibleBranchIds(): ?array
    {
        if ($this->hasGlobalBranchAccess()) {
            return null;
        }

        $branchIds = $this->assignedBranches()
            ->pluck('attendance_branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($this->employee) {
            $employeeBranchIds = $this->employee->branches()
                ->pluck('attendance_branches.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $branchIds = array_merge($branchIds, $employeeBranchIds);
        }

        return array_values(array_unique($branchIds));
    }

    /**
     * İstifadəçinin konkret filiala çıxışı varmı?
     */
    public function canAccessBranch(int $branchId): bool
    {
        $accessible = $this->accessibleBranchIds();

        if ($accessible === null) {
            return true;
        }

        return in_array($branchId, $accessible, true);
    }

    /**
     * İstifadəçi başqalarının əməkhaqqısını görə bilərmi?
     * Filial admini və Staff heç bir halda başqalarının əməkhaqqısını görmür.
     */
    public function canViewOthersPayroll(): bool
    {
        return $this->can('payroll.view');
    }

    /**
     * İstifadəçi sistemə daxil ola bilərmi? (Deaktiv və ya işdən çıxmış bloklanır)
     */
    public function isLoginAllowed(): bool
    {
        if ($this->is_active === false) {
            return false;
        }

        if ($this->employee && in_array($this->employee->status, ['dismissed', 'inactive'], true)) {
            return false;
        }

        return true;
    }
}
