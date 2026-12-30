<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 0. Bütün icazələri və rolları sinxronlaşdır
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
        ]);
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $invalidateSessions = function (int $userId): void {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $userId)->delete();
            }
        };

        // 1. Owner (köhnə admin@portal.land varsa owner@portal.land olaraq yenilənir)
        $legacyAdmin = User::where('email', 'admin@portal.land')->first();
        $owner = User::where('email', 'owner@portal.land')->first();
        if ($legacyAdmin && !$owner) {
            $legacyAdmin->update([
                'name' => 'ERP Owner',
                'email' => 'owner@portal.land',
                'password' => Hash::make(env('ADMIN_SEED_PASSWORD', 'PortalOwner2026!')),
                'remember_token' => null,
            ]);
            $owner = $legacyAdmin;
        } else {
            if ($legacyAdmin && $owner && $legacyAdmin->id !== $owner->id) {
                $invalidateSessions($legacyAdmin->id);
                $legacyAdmin->delete();
            }
            $owner = User::updateOrCreate(
                ['email' => 'owner@portal.land'],
                [
                    'name' => 'ERP Owner',
                    'password' => Hash::make(env('ADMIN_SEED_PASSWORD', 'PortalOwner2026!')),
                    'remember_token' => null,
                ]
            );
        }
        $owner->syncRoles(['Owner']);
        $invalidateSessions($owner->id);

        // 2. Director (yalnız baxış / view-only)
        $director = User::updateOrCreate(
            ['email' => 'director@portal.land'],
            [
                'name' => 'ERP Direktor',
                'password' => Hash::make('Director12345!'),
                'remember_token' => null,
            ]
        );
        $director->syncRoles(['Director']);
        $invalidateSessions($director->id);

        // 3. Director Manager (hələlik icazəsiz hesab)
        $directorManager = User::updateOrCreate(
            ['email' => 'directormanager@portal.land'],
            [
                'name' => 'Director Manager',
                'password' => Hash::make('DirectorManager2026!'),
                'remember_token' => null,
            ]
        );
        $directorManager->syncRoles(['Director Manager']);
        $invalidateSessions($directorManager->id);

        // 4. Marketing Support (köhnə crm@portal.land varsa marketingsupport@portal.land olaraq yenilənir)
        $legacyCrm = User::where('email', 'crm@portal.land')->first();
        $marketingSupport = User::where('email', 'marketingsupport@portal.land')->first();
        if ($legacyCrm && !$marketingSupport) {
            $legacyCrm->update([
                'name' => 'Marketing Support',
                'email' => 'marketingsupport@portal.land',
                'password' => Hash::make('MarketingSupport2026!'),
                'remember_token' => null,
            ]);
            $marketingSupport = $legacyCrm;
        } else {
            if ($legacyCrm && $marketingSupport && $legacyCrm->id !== $marketingSupport->id) {
                $invalidateSessions($legacyCrm->id);
                $legacyCrm->delete();
            }
            $marketingSupport = User::updateOrCreate(
                ['email' => 'marketingsupport@portal.land'],
                [
                    'name' => 'Marketing Support',
                    'password' => Hash::make('MarketingSupport2026!'),
                    'remember_token' => null,
                ]
            );
        }
        $marketingSupport->syncRoles(['MarketingSupport']);
        $invalidateSessions($marketingSupport->id);

        // 5. Marketing (hələlik icazəsiz hesab)
        $marketing = User::updateOrCreate(
            ['email' => 'marketing@portal.land'],
            [
                'name' => 'Marketing',
                'password' => Hash::make('Marketing2026!'),
                'remember_token' => null,
            ]
        );
        $marketing->syncRoles(['Marketing']);
        $invalidateSessions($marketing->id);

        // 6. HR (Filiallar view, Ştat tam, Davamiyyət baxış, HR/İşçilər tam)
        $hr = User::updateOrCreate(
            ['email' => 'hr@portal.land'],
            [
                'name' => 'HR Menecer',
                'password' => Hash::make('Hr12345!'),
                'remember_token' => null,
            ]
        );
        $hr->syncRoles(['HR']);
        $invalidateSessions($hr->id);

        // 7. Mühasib (Mühasibatlıq tam icazə)
        $accountant = User::updateOrCreate(
            ['email' => 'accountant@portal.land'],
            [
                'name' => 'Baş Mühasib',
                'password' => Hash::make('Accountant12345!'),
                'remember_token' => null,
            ]
        );
        $accountant->syncRoles(['Accountant']);
        $invalidateSessions($accountant->id);
    }
}
