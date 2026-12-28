<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            'dashboard.view',

            // Mühasibatlıq: Elektron Qaimələr
            'accounting.view',
            'accounting.edit',
            'accounting.export',

            // Mühasibatlıq: Xərclər Cədvəli
            'expenses.view',
            'expenses.create',
            'expenses.edit',
            'expenses.delete',
            'expenses.export',

            // Mühasibatlıq: Xərc Təsnifatları
            'expense-classifications.view',
            'expense-classifications.create',
            'expense-classifications.edit',
            'expense-classifications.delete',

            // CRM
            'crm.view',
            'crm.create',
            'crm.edit',
            'crm.delete',
            'crm.export',

            // İstifadəçilər və İşçilər
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            'employees.view',
            'employees.create',
            'employees.edit',
            'employees.delete',

            // Dinamik İşçi Tipləri & Bonus Qaydaları
            'worker-types.view',
            'worker-types.create',
            'worker-types.edit',
            'worker-types.delete',

            // İş Vaxtı və Smen Tipləri
            'worker-time-types.view',
            'worker-time-types.create',
            'worker-time-types.edit',
            'worker-time-types.delete',

            // Aylıq və Gündəlik Tabel
            'tabel.view',
            'tabel.edit',

            // Şirkət Strukturu (Org Chart & Canlı Növbə Strukturu)
            'structure.view',

            // HR Sənədlər (İzahatlar, Ərizələr, İcazələr, Məzuniyyətlər)
            'hr-documents.view',
            'hr-documents.create',
            'hr-documents.edit',

            // Davamiyyət (QR)
            'attendance.view',
            'attendance.export',
            'attendance.sync',
            'attendance.manage-branches',
            'attendance.manage-workers',
            'attendance.manual-entry',

            // --- TT §1–§6 ERP Modulu İcazələri ---
            // Filiallar
            'branches.view',
            'branches.manage',

            // Oyunlar və Texniki Hissə
            'games.view',
            'games.manage',
            'games.maintenance',

            // Ştat Cədvəli (yalnız Sahibkar və Direktor)
            'staffing.manage',

            // Qrafik
            'schedule.view',
            'schedule.edit',

            // İzahatların yoxlanması
            'explanations.review',

            // Məzuniyyət və İşdən Çıxma qərarları
            'vacations.request',
            'vacations.decide',
            'offboarding.request',
            'offboarding.decide',

            // Əməkhaqqı, Tariflər, Bonuslar, Avanslar
            'tariffs.manage',
            'payroll.view',
            'payroll.view_own',
            'payroll.approve',
            'payroll.pay',
            'payroll.export',
            'bonuses.propose',
            'bonuses.approve',
            'advances.manage',

            // Şəxsi kabinet və QR skan
            'qr.scan',
            'cabinet.view',

            // Audit Jurnalı & Tənzimləmələr
            'audit.view',
            'settings.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}
