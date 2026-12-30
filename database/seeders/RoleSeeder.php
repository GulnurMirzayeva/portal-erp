<?php

namespace Database\Seeders;

use App\Models\User;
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

        // 1. Owner (Sahibkar — tam məhdudiyyətsiz çıxış, Gate::before ilə də qorunur)
        $ownerRole = Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $ownerRole->syncPermissions($allPermissions);

        // Köhnə Admin rolundan istifadəçiləri Owner-ə keçir və Admin rolunu sil
        $legacyAdmin = Role::where('name', 'Admin')->where('guard_name', 'web')->first();
        if ($legacyAdmin) {
            foreach (User::role('Admin')->get() as $u) {
                $u->syncRoles(['Owner']);
            }
            $legacyAdmin->delete();
        }

        // 2. Director (Direktor — bütün bölmələrə YALNIZ BAXIŞ / view + export)
        $directorPermissions = Permission::whereIn('name', [
            'dashboard.view',
            'branches.view',
            'games.view',
            'staffing.view',
            'accounting.view', 'accounting.export',
            'expenses.view', 'expenses.export',
            'expense-classifications.view',
            'crm.view', 'crm.export',
            'crm.overview.view',
            'crm.inquiries.view',
            'crm.traffic.view',
            'crm.yearly.view',
            'crm.competitors.view',
            'users.view',
            'employees.view',
            'worker-types.view',
            'worker-time-types.view',
            'tabel.view',
            'structure.view',
            'hr-documents.view',
            'attendance.view', 'attendance.export',
            'attendance.settings.view',
            'schedule.view',
            'payroll.view', 'payroll.export',
            'audit.view',
        ])->get();
        $directorRole = Role::firstOrCreate(['name' => 'Director', 'guard_name' => 'web']);
        $directorRole->syncPermissions($directorPermissions);

        // 3. Director Manager (hələlik heç bir icazə verilmir)
        $directorManagerRole = Role::firstOrCreate(['name' => 'Director Manager', 'guard_name' => 'web']);
        $directorManagerRole->syncPermissions([]);

        // 4. MarketingSupport (köhnə CRM — yalnız Müraciət Statistikası və Trafik tam icazə)
        $marketingSupportPermissions = Permission::whereIn('name', [
            'crm.inquiries.view', 'crm.inquiries.edit', 'crm.inquiries.delete',
            'crm.traffic.view', 'crm.traffic.edit',
        ])->get();
        $marketingSupportRole = Role::firstOrCreate(['name' => 'MarketingSupport', 'guard_name' => 'web']);
        $marketingSupportRole->syncPermissions($marketingSupportPermissions);

        // Köhnə CRM rolundan istifadəçiləri MarketingSupport-a keçir və CRM rolunu sil
        $legacyCrm = Role::where('name', 'CRM')->where('guard_name', 'web')->first();
        if ($legacyCrm) {
            foreach (User::role('CRM')->get() as $u) {
                $u->syncRoles(['MarketingSupport']);
            }
            $legacyCrm->delete();
        }

        // 5. Marketing (hələlik heç bir icazə verilmir)
        $marketingRole = Role::firstOrCreate(['name' => 'Marketing', 'guard_name' => 'web']);
        $marketingRole->syncPermissions([]);

        // 6. HR: Filiallar (view), Ştat cədvəli (tam), Davamiyyət (baxış, tənzimləməsiz), HR/İşçilər (bütün alt bölmələr tam)
        $hrPermissions = Permission::whereIn('name', [
            'branches.view',
            'games.view',
            'staffing.view', 'staffing.manage',
            'attendance.view', 'attendance.export',
            'structure.view',
            'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
            'worker-types.view', 'worker-types.create', 'worker-types.edit', 'worker-types.delete',
            'worker-time-types.view', 'worker-time-types.create', 'worker-time-types.edit', 'worker-time-types.delete',
            'tabel.view', 'tabel.edit',
            'hr-documents.view', 'hr-documents.create', 'hr-documents.edit',
            'schedule.view', 'schedule.edit',
            'explanations.review',
            'vacations.request', 'vacations.decide',
            'offboarding.request', 'offboarding.decide',
        ])->get();
        $hrRole = Role::firstOrCreate(['name' => 'HR', 'guard_name' => 'web']);
        $hrRole->syncPermissions($hrPermissions);

        // 7. Accountant (Mühasib): Mühasibatlıq bölməsi tam icazə
        $accountantPermissions = Permission::where(function ($q) {
            $q->where('name', 'like', 'accounting.%')
              ->orWhere('name', 'like', 'expenses.%')
              ->orWhere('name', 'like', 'expense-classifications.%');
        })->get();
        $accountantRole = Role::firstOrCreate(['name' => 'Accountant', 'guard_name' => 'web']);
        $accountantRole->syncPermissions($accountantPermissions);

        // Digər daxili rollar (gələcək filial/işçi girişləri üçün qorunur)
        $curatorPermissions = Permission::whereIn('name', [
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

        $technicianPermissions = Permission::whereIn('name', [
            'branches.view',
            'games.view', 'games.maintenance',
            'qr.scan',
            'cabinet.view',
            'payroll.view_own',
        ])->get();
        $technicianRole = Role::firstOrCreate(['name' => 'Technician', 'guard_name' => 'web']);
        $technicianRole->syncPermissions($technicianPermissions);

        $staffPermissions = Permission::whereIn('name', [
            'qr.scan',
            'cabinet.view',
            'payroll.view_own',
            'vacations.request',
            'offboarding.request',
        ])->get();
        $staffRole = Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'web']);
        $staffRole->syncPermissions($staffPermissions);
    }
}
