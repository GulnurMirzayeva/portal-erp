<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', function (string $locale) {
    if (!in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED_LOCALES, true)) {
        $locale = 'az';
    }

    session(['locale' => $locale]);

    if (auth()->check()) {
        auth()->user()->forceFill(['preferred_locale' => $locale])->save();
    }

    return back()->withCookie(cookie('erp_locale', $locale, 60 * 24 * 365));
})->where('locale', 'az|ru')->name('locale.switch');

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    if (!auth()->user()->can('dashboard.view') && auth()->user()->can('attendance.view')) {
        return redirect()->route('attendance.index');
    }

    return redirect()->route('dashboard');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [LoginController::class, 'login']);

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceScanController;
use App\Http\Controllers\BranchGameController;
use App\Http\Controllers\BranchPortalController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\CrmInquiryController;
use App\Http\Controllers\CrmTrafficController;
use App\Http\Controllers\CompetitorAnalysisController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseClassificationController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HrDocumentController;
use App\Http\Controllers\HrStaffingReportController;
use App\Http\Controllers\OrgStructureController;
use App\Http\Controllers\StaffingRuleController;
use App\Http\Controllers\TabelController;
use App\Http\Controllers\WorkerTimeTypeController;
use App\Http\Controllers\WorkerTypeController;
use App\Services\PortalWebsiteService;

// QR Davamiyyət: Mobil Skan və Çap (Açıq Marşrutlar)
Route::prefix('attendance')->name('attendance.')->group(function () {
    Route::get('/scan/{token}', [AttendanceScanController::class, 'showScanPage'])->name('scan');
    Route::get('/scan/{token}/lookup-device', [AttendanceScanController::class, 'lookupDevice'])->name('scan.lookup-device');
    Route::post('/scan/{token}/submit', [AttendanceScanController::class, 'submitAttendance'])->name('scan.submit');
    Route::get('/branch/{token}/qr-image', [AttendanceScanController::class, 'qrImage'])->name('qr.image');
    Route::get('/branch/{token}/qr-download', [AttendanceScanController::class, 'qrDownload'])->name('qr.download');
    Route::get('/branch/{token}/qr-print', [AttendanceScanController::class, 'qrPrint'])->name('qr.print');
});

Route::middleware('auth')->group(function () {
    // TT §2.1–2.2 — Filiallar (Əsas Ekran Kartları və 6 Tablı Filial Səhifəsi)
    Route::prefix('branches')->name('branches.')->middleware('permission:branches.view')->group(function () {
        Route::get('/', [BranchPortalController::class, 'index'])->name('index');
        Route::post('/sync', [BranchPortalController::class, 'syncFromPortal'])
            ->middleware('role_or_permission:Admin|Owner|branches.manage')
            ->name('sync');
        Route::get('/{branch}', [BranchPortalController::class, 'show'])
            ->middleware('branch.access:branch')
            ->name('show');
        Route::put('/{branch}/passport', [BranchPortalController::class, 'updatePassport'])
            ->middleware(['branch.access:branch', 'role_or_permission:Admin|Owner|Director|branches.manage'])
            ->name('passport.update');

        // TT §2.3 — Oyunlar ERP Profili və Nasazlıq/Təmir Jurnalı
        Route::put('/{branch}/games/{portalGameId}/profile', [BranchGameController::class, 'upsertProfile'])
            ->middleware(['branch.access:branch', 'role_or_permission:Admin|Owner|Director|BranchAdmin|games.manage'])
            ->name('games.profile.upsert');
        Route::post('/{branch}/games/{portalGameId}/maintenance', [BranchGameController::class, 'storeMaintenanceLog'])
            ->middleware(['branch.access:branch', 'role_or_permission:Admin|Owner|BranchAdmin|Technician|games.maintenance'])
            ->name('games.maintenance.store');
        Route::patch('/{branch}/maintenance/{log}/resolve', [BranchGameController::class, 'resolveMaintenanceLog'])
            ->middleware(['branch.access:branch', 'role_or_permission:Admin|Owner|BranchAdmin|Technician|games.maintenance'])
            ->name('games.maintenance.resolve');
    });

    // TT §3.1 — Versiyalı Ştat Cədvəli (yalnız Sahibkar, Direktor və Admin)
    Route::prefix('settings/staffing')->name('staffing.')->middleware('role_or_permission:Admin|Owner|Director|staffing.manage')->group(function () {
        Route::get('/', [StaffingRuleController::class, 'index'])->name('index');
        Route::post('/', [StaffingRuleController::class, 'store'])->name('store');
        Route::delete('/{staffingRule}', [StaffingRuleController::class, 'destroy'])->name('destroy');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // CRM Modulu
    Route::middleware('permission:crm.view')->group(function () {
        Route::get('/crm', [CrmController::class, 'index'])->name('crm.index');

        // Müraciət statistikası (1-ci Cədvəl)
        Route::get('/crm/inquiries', [CrmInquiryController::class, 'index'])->name('crm.inquiries.index');
        Route::post('/crm/inquiries/save', [CrmInquiryController::class, 'save'])
            ->middleware('permission:crm.edit')
            ->name('crm.inquiries.save');
        Route::post('/crm/inquiries/row', [CrmInquiryController::class, 'saveRow'])
            ->middleware('permission:crm.edit')
            ->name('crm.inquiries.saveRow');
        Route::post('/crm/inquiries/add-month', [CrmInquiryController::class, 'addMonth'])
            ->middleware('permission:crm.edit')
            ->name('crm.inquiries.addMonth');
        Route::delete('/crm/inquiries/{id}', [CrmInquiryController::class, 'destroy'])
            ->middleware('permission:crm.delete')
            ->name('crm.inquiries.destroy');

        // Trafik və Sosial Media (6 Qrafik və Gündəlik Qeydiyyat)
        Route::get('/crm/traffic', [CrmTrafficController::class, 'index'])->name('crm.traffic.index');
        Route::post('/crm/traffic/save', [CrmTrafficController::class, 'save'])
            ->middleware('permission:crm.edit')
            ->name('crm.traffic.save');
        Route::post('/crm/traffic/save-row', [CrmTrafficController::class, 'saveRow'])
            ->middleware('permission:crm.edit')
            ->name('crm.traffic.saveRow');

        // Yalnız Admin, Owner və Director üçün: İllik Trafik Müqayisəsi və Rəqib Analizi
        Route::middleware('role:Admin|Owner|Director')->group(function () {
            Route::get('/crm/traffic/yearly', [CrmTrafficController::class, 'yearly'])->name('crm.traffic.yearly');

            Route::get('/crm/competitors', [CompetitorAnalysisController::class, 'index'])->name('crm.competitors.index');
            Route::post('/crm/competitors/price-cell', [CompetitorAnalysisController::class, 'savePriceCell'])
                ->middleware('permission:crm.edit')
                ->name('crm.competitors.savePriceCell');
            Route::post('/crm/competitors/social-cell', [CompetitorAnalysisController::class, 'saveSocialCell'])
                ->middleware('permission:crm.edit')
                ->name('crm.competitors.saveSocialCell');
            Route::post('/crm/competitors/price-item', [CompetitorAnalysisController::class, 'storePriceItem'])
                ->middleware('permission:crm.edit')
                ->name('crm.competitors.storePriceItem');
            Route::delete('/crm/competitors/price-item/{id}', [CompetitorAnalysisController::class, 'destroyPriceItem'])
                ->middleware('permission:crm.edit')
                ->name('crm.competitors.destroyPriceItem');
            Route::post('/crm/competitors/social-company', [CompetitorAnalysisController::class, 'storeSocialCompany'])
                ->middleware('permission:crm.edit')
                ->name('crm.competitors.storeSocialCompany');
            Route::delete('/crm/competitors/social-account/{id}', [CompetitorAnalysisController::class, 'destroySocialAccount'])
                ->middleware('permission:crm.edit')
                ->name('crm.competitors.destroySocialAccount');
        });
    });

    // Mühasibatlıq: Elektron Qaimələr
    Route::middleware('permission:accounting.view')->group(function () {
        Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::post('/accounting/save', [AccountingController::class, 'save'])
            ->middleware('permission:accounting.edit')
            ->name('accounting.save');
        Route::get('/accounting/export', [AccountingController::class, 'export'])->name('accounting.export');
    });

    // Portal Şəkillərini göstərmək üçün proxy/stream marşrutu
    Route::get('/portal-storage/{path}', [AccountingController::class, 'portalStorage'])
        ->where('path', '.*')
        ->name('portal.storage');

    // Mühasibatlıq: Xərclər Cədvəli
    Route::middleware('permission:expenses.view')->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses/save', [ExpenseController::class, 'save'])
            ->middleware('permission:expenses.edit')
            ->name('expenses.save');
        Route::post('/expenses/delete', [ExpenseController::class, 'deleteSingle'])
            ->middleware('permission:expenses.delete')
            ->name('expenses.delete');
        Route::post('/expenses/upload-images', [ExpenseController::class, 'uploadImages'])
            ->middleware('permission:expenses.edit')
            ->name('expenses.uploadImages');
        Route::get('/expenses/export', [ExpenseController::class, 'export'])->name('expenses.export');

        // Mühasibatlıq: Xərc Təsnifatları (CRUD)
        Route::resource('expense-classifications', ExpenseClassificationController::class)->except(['show']);
        Route::patch('/expense-classifications/{id}/toggle', [ExpenseClassificationController::class, 'toggleStatus'])
            ->middleware('permission:expense-classifications.edit')
            ->name('expense-classifications.toggle');
    });

    // Davamiyyət İdarəetməsi (Admin, Direktor və HR üçün)
    Route::middleware('role_or_permission:Admin|Director|HR|attendance.view')->prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::get('/violations', [AttendanceController::class, 'violations'])->name('violations');
        Route::get('/branches', [AttendanceController::class, 'branches'])->name('branches');
        Route::get('/workers', [AttendanceController::class, 'workers'])->name('workers');
        Route::get('/export', [AttendanceController::class, 'exportExcel'])
            ->middleware('role_or_permission:Admin|Director|HR|attendance.export')
            ->name('export');

        // Yalnız Admin: Sinxronizasiya
        Route::post('/workers/sync', [AttendanceController::class, 'syncFromPortal'])
            ->middleware('role_or_permission:Admin|attendance.sync')
            ->name('workers.sync');

        // Tənzimləmələr (Admin və Direktor üçün limitsiz)
        Route::get('/settings', [AttendanceController::class, 'settings'])->name('settings');
        Route::post('/settings', [AttendanceController::class, 'updateSettings'])->name('settings.update');

        // Yalnız Admin: Filial İdarəetməsi
        Route::middleware('role_or_permission:Admin|attendance.manage-branches')->group(function () {
            Route::post('/branches', [AttendanceController::class, 'storeBranch'])->name('branches.store');
            Route::post('/branches/{id}', [AttendanceController::class, 'updateBranch'])->name('branches.update');
            Route::delete('/branches/{id}', [AttendanceController::class, 'destroyBranch'])->name('branches.destroy');
        });

        // Yalnız Admin: İşçi PIN və Cihaz İdarəetməsi
        Route::middleware('role_or_permission:Admin|attendance.manage-workers')->group(function () {
            Route::post('/workers/{id}/pin', [AttendanceController::class, 'updateWorkerPin'])->name('workers.pin');
            Route::post('/workers/{id}/reset-device', [AttendanceController::class, 'resetWorkerDevice'])->name('workers.resetDevice');
        });
    });

    // HR & İşçilər: Dinamik İşçi Tipləri və Vizual Bonus Qaydaları
    Route::prefix('hr/worker-types')->name('worker-types.')->group(function () {
        Route::get('/', [WorkerTypeController::class, 'index'])
            ->middleware('role_or_permission:Admin|Director|HR|worker-types.view')
            ->name('index');
        Route::get('/create', [WorkerTypeController::class, 'create'])
            ->middleware('role_or_permission:Admin|worker-types.create')
            ->name('create');
        Route::post('/', [WorkerTypeController::class, 'store'])
            ->middleware('role_or_permission:Admin|worker-types.create')
            ->name('store');
        Route::post('/seed-defaults', [WorkerTypeController::class, 'seedDefaults'])
            ->middleware('role_or_permission:Admin|worker-types.create')
            ->name('seed-defaults');
        Route::get('/{workerType}/edit', [WorkerTypeController::class, 'edit'])
            ->middleware('role_or_permission:Admin|worker-types.edit')
            ->name('edit');
        Route::put('/{workerType}', [WorkerTypeController::class, 'update'])
            ->middleware('role_or_permission:Admin|worker-types.edit')
            ->name('update');
        Route::patch('/{workerType}/toggle', [WorkerTypeController::class, 'toggleStatus'])
            ->middleware('role_or_permission:Admin|worker-types.edit')
            ->name('toggle');
        Route::patch('/{workerType}/policy', [WorkerTypeController::class, 'togglePolicy'])
            ->middleware('role_or_permission:Admin|HR|worker-types.edit')
            ->name('toggle-policy');
        Route::delete('/{workerType}', [WorkerTypeController::class, 'destroy'])
            ->middleware('role_or_permission:Admin|worker-types.delete')
            ->name('destroy');
    });

    // HR & İşçilər: İş Vaxtı və Smen Tipləri (Work Time Types)
    Route::prefix('hr/worker-time-types')->name('worker-time-types.')->group(function () {
        Route::get('/', [WorkerTimeTypeController::class, 'index'])
            ->middleware('role_or_permission:Admin|Director|HR|worker-time-types.view')
            ->name('index');
        Route::get('/create', [WorkerTimeTypeController::class, 'create'])
            ->middleware('role_or_permission:Admin|HR|worker-time-types.create')
            ->name('create');
        Route::post('/', [WorkerTimeTypeController::class, 'store'])
            ->middleware('role_or_permission:Admin|HR|worker-time-types.create')
            ->name('store');
        Route::get('/{workerTimeType}/edit', [WorkerTimeTypeController::class, 'edit'])
            ->middleware('role_or_permission:Admin|HR|worker-time-types.edit')
            ->name('edit');
        Route::put('/{workerTimeType}', [WorkerTimeTypeController::class, 'update'])
            ->middleware('role_or_permission:Admin|HR|worker-time-types.edit')
            ->name('update');
        Route::patch('/{workerTimeType}/toggle', [WorkerTimeTypeController::class, 'toggleStatus'])
            ->middleware('role_or_permission:Admin|HR|worker-time-types.edit')
            ->name('toggle');
        Route::delete('/{workerTimeType}', [WorkerTimeTypeController::class, 'destroy'])
            ->middleware('role_or_permission:Admin|HR|worker-time-types.delete')
            ->name('destroy');
    });

    // HR & İşçilər: Aylıq Ştat və Vakansiya Cədvəli (Filiallar × Aylar)
    Route::prefix('hr/staffing-report')->name('hr-staffing.')->group(function () {
        Route::get('/', [HrStaffingReportController::class, 'index'])
            ->middleware('role_or_permission:Admin|Owner|Director|HR|employees.view')
            ->name('index');
        Route::post('/plan', [HrStaffingReportController::class, 'savePlan'])
            ->middleware('role_or_permission:Admin|Owner|Director|HR|employees.edit|staffing.manage')
            ->name('save-plan');
        Route::get('/export', [HrStaffingReportController::class, 'export'])
            ->middleware('role_or_permission:Admin|Owner|Director|HR|employees.view')
            ->name('export');
    });

    // HR & İşçilər: Aylıq və Gündəlik Tabel
    Route::prefix('hr/tabel')->name('tabel.')->group(function () {
        Route::get('/', [TabelController::class, 'index'])
            ->middleware('role_or_permission:Admin|Director|HR|tabel.view')
            ->name('index');
        Route::post('/cell', [TabelController::class, 'saveCell'])
            ->middleware('role_or_permission:Admin|HR|tabel.edit')
            ->name('save-cell');
        Route::patch('/logs/{log}/review', [TabelController::class, 'reviewLog'])
            ->middleware('role_or_permission:Admin|HR|tabel.edit')
            ->name('review-log');
    });

    // HR & İşçilər: Dinamik Şirkət Strukturu (Filiallar, Vəzifələr və Aktiv İşçilər üzərindən canlı)
    Route::get('/hr/structure', [OrgStructureController::class, 'index'])
        ->middleware('role_or_permission:Admin|Director|HR|structure.view')
        ->name('structure.index');

    // HR & İşçilər: Sənədlər (İzahatlar, Ərizələr, İcazələr, Məzuniyyətlər)
    Route::prefix('hr/documents')->name('hr-documents.')->group(function () {
        Route::get('/', [HrDocumentController::class, 'index'])
            ->middleware('role_or_permission:Admin|Director|HR|hr-documents.view')
            ->name('index');
        Route::post('/', [HrDocumentController::class, 'store'])
            ->middleware('role_or_permission:Admin|HR|hr-documents.create')
            ->name('store');
        Route::patch('/{hrDocument}/review', [HrDocumentController::class, 'review'])
            ->middleware('role_or_permission:Admin|HR|hr-documents.edit')
            ->name('review');
        Route::get('/{hrDocument}/file', [HrDocumentController::class, 'downloadFile'])
            ->middleware('role_or_permission:Admin|Director|HR|hr-documents.view')
            ->name('file');
    });

    // HR & İşçilər: Vahid İşçi Kartotekası
    Route::prefix('hr/employees')->name('employees.')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])
            ->middleware('role_or_permission:Admin|Director|HR|employees.view')
            ->name('index');
        Route::get('/create', [EmployeeController::class, 'create'])
            ->middleware('role_or_permission:Admin|HR|employees.create')
            ->name('create');
        Route::post('/', [EmployeeController::class, 'store'])
            ->middleware('role_or_permission:Admin|HR|employees.create')
            ->name('store');
        Route::post('/import', [EmployeeController::class, 'import'])
            ->middleware('role_or_permission:Admin|HR|employees.create')
            ->name('import');
        Route::get('/{employee}', [EmployeeController::class, 'show'])
            ->middleware('role_or_permission:Admin|Director|HR|employees.view')
            ->name('show');
        Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])
            ->middleware('role_or_permission:Admin|HR|employees.edit')
            ->name('edit');
        Route::put('/{employee}', [EmployeeController::class, 'update'])
            ->middleware('role_or_permission:Admin|HR|employees.edit')
            ->name('update');
        Route::patch('/{employee}/toggle', [EmployeeController::class, 'toggleStatus'])
            ->middleware('role_or_permission:Admin|HR|employees.edit')
            ->name('toggle');
        Route::patch('/{employee}/toggle-intern', [EmployeeController::class, 'toggleIntern'])
            ->middleware('role_or_permission:Admin|HR|employees.edit')
            ->name('toggle-intern');
        Route::delete('/{employee}', [EmployeeController::class, 'destroy'])
            ->middleware('role_or_permission:Admin|HR|employees.delete')
            ->name('destroy');
    });
});


Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
    ->middleware('guest')
    ->name('password.request');

Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->middleware('guest')
    ->name('password.email');