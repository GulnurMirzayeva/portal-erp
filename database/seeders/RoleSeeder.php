<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $allPermissions = Permission::all();

        // 0. Admin (köhnə super-admin rolu — geriyə uyğunluq üçün saxlanır)
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($allPermissions);

        // 1. Owner (Sahibkar): Hər şey, o cümlədən tariflər, ştat cədvəli və tənzimləmələr
        $ownerRole = Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $ownerRole->syncPermissions($allPermissions);

        // 2. Director (Direktor): Bütün filiallar və məbləğlər, dövr təsdiqi, tabel düzəlişi, ştat cədvəli
        $directorPermissions = Permission::whereIn('name', [
            'dashboard.view',
            'accounting.view', 'accounting.export',
            'expenses.view', 'expenses.export',
            'expense-classifications.view',
            'crm.view', 'crm.export',
            'users.view',
            'employees.view',
            'worker-types.view',
            'worker-time-types.view',
            'tabel.view', 'tabel.edit',
            'structure.view',
            'hr-documents.view',
            'attendance.view', 'attendance.export',
            'branches.view',
            'games.view',
            'staffing.manage',
            'schedule.view', 'schedule.edit',
            'explanations.review',
            'payroll.view', 'payroll.approve', 'payroll.export',
            'bonuses.propose', 'bonuses.approve',
            'audit.view',
        ])->get();
        $directorRole = Role::firstOrCreate(['name' => 'Director', 'guard_name' => 'web']);
        $directorRole->syncPermissions($directorPermissions);

        // 3. HR: Yalnız öz filialları (3–4 filial), işə qəbul, məzuniyyət və işdən çıxma qərarları
        $hrPermissions = Permission::whereIn('name', [
            'dashboard.view',
            'branches.view',
            'structure.view',
            'employees.view', 'employees.create', 'employees.edit',
            'worker-types.view', 'worker-types.edit',
            'worker-time-types.view', 'worker-time-types.create', 'worker-time-types.edit',
            'schedule.view',
            'tabel.view', 'tabel.edit',
            'attendance.view', 'attendance.export',
            'hr-documents.view', 'hr-documents.create', 'hr-documents.edit',
            'explanations.review',
            'vacations.request', 'vacations.decide',
            'offboarding.request', 'offboarding.decide',
        ])->get();
        $hrRole = Role::firstOrCreate(['name' => 'HR', 'guard_name' => 'web']);
        $hrRole->syncPermissions($hrPermissions);

        // 4. Curator (Kurator): Öz filialları, qrafik, izahatların yoxlanması, bonus təklifi
        $curatorPermissions = Permission::whereIn('name', [
            'dashboard.view',
            'branches.view',
            'games.view',
            'structure.view',
            'employees.view',
            'schedule.view', 'schedule.edit',
            'tabel.view', 'tabel.edit',
            'attendance.view',
            'hr-documents.view',
            'explanations.review',
            'bonuses.propose',
            'qr.scan',
            'cabinet.view',
            'payroll.view_own',
        ])->get();
        $curatorRole = Role::firstOrCreate(['name' => 'Curator', 'guard_name' => 'web']);
        $curatorRole->syncPermissions($curatorPermissions);

        // 5. BranchAdmin (Filial admini): Öz filialı, BAŞQALARININ ƏMƏKHAQQISI OLMADAN
        $branchAdminPermissions = Permission::whereIn('name', [
            'branches.view',
            'games.view', 'games.manage', 'games.maintenance',
            'structure.view',
            'employees.view',
            'schedule.view', 'schedule.edit',
            'tabel.view', 'tabel.edit',
            'attendance.view', 'attendance.manual-entry',
            'hr-documents.view', 'hr-documents.create',
            'explanations.review',
            'vacations.request',
            'offboarding.request',
            'qr.scan',
            'cabinet.view',
            'payroll.view_own',
        ])->get();
        $branchAdminRole = Role::firstOrCreate(['name' => 'BranchAdmin', 'guard_name' => 'web']);
        $branchAdminRole->syncPermissions($branchAdminPermissions);

        // 6. Technician (Texnik): Oyunlar və texniki hissə (nasazlıq və təmir qeydi)
        $technicianPermissions = Permission::whereIn('name', [
            'branches.view',
            'games.view', 'games.maintenance',
            'qr.scan',
            'cabinet.view',
            'payroll.view_own',
        ])->get();
        $technicianRole = Role::firstOrCreate(['name' => 'Technician', 'guard_name' => 'web']);
        $technicianRole->syncPermissions($technicianPermissions);

        // 7. Accountant (Mühasib): Bütün hesablamalar, ödənişlər, avanslar, ixrac + mövcud mühasibatlıq
        $accountantPermissions = Permission::where(function ($q) {
            $q->where('name', 'dashboard.view')
              ->orWhere('name', 'like', 'accounting.%')
              ->orWhere('name', 'like', 'expenses.%')
              ->orWhere('name', 'like', 'expense-classifications.%')
              ->orWhereIn('name', [
                  'branches.view',
                  'employees.view',
                  'tabel.view',
                  'payroll.view',
                  'payroll.pay',
                  'payroll.export',
                  'advances.manage',
              ]);
        })->get();
        $accountantRole = Role::firstOrCreate(['name' => 'Accountant', 'guard_name' => 'web']);
        $accountantRole->syncPermissions($accountantPermissions);

        // 8. Staff (Aktyor / Resepşn): Yalnız öz məlumatları, QR giriş/çıxış, öz tabeli, öz hesablamaları, ərizələr
        $staffPermissions = Permission::whereIn('name', [
            'qr.scan',
            'cabinet.view',
            'payroll.view_own',
            'vacations.request',
            'offboarding.request',
        ])->get();
        $staffRole = Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'web']);
        $staffRole->syncPermissions($staffPermissions);

        // Mövcud əlavə köməkçi rollar qorunur
        $crmPermissions = Permission::where(function ($q) {
            $q->where('name', 'dashboard.view')
              ->orWhere('name', 'like', 'crm.%');
        })->get();
        $crmRole = Role::firstOrCreate(['name' => 'CRM', 'guard_name' => 'web']);
        $crmRole->syncPermissions($crmPermissions);

        Role::firstOrCreate(['name' => 'Marketing', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Director Manager', 'guard_name' => 'web']);
    }
}
