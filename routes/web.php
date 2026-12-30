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

    return redirect()->to(auth()->user()->homeRoute());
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
use App\Http\Controllers\BranchScheduleController;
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
    Route::view('/no-access', 'errors.no-access')->name('no-access');

    // TT §2.1–2.2 — Filiallar (Əsas Ekran Kartları və 6 Tablı Filial Səhifəsi)
    Route::prefix('branches')->name('branches.')->middleware('permission:branches.view')->group(function () {
        Route::get('/', [BranchPortalController::class, 'index'])->name('index');
        Route::post('/sync', [BranchPortalController::class, 'syncFromPortal'])
            ->middleware('permission:branches.manage')
            ->name('sync');
        Route::get('/{branch}', [BranchPortalController::class, 'show'])
            ->middleware('branch.access:branch')
            ->name('show');
        Route::put('/{branch}/passport', [BranchPortalController::class, 'updatePassport'])
            ->middleware(['branch.access:branch', 'permission:branches.manage'])
            ->name('passport.update');

        // TT §2.3 — Oyunlar ERP Profili və Nasazlıq/Təmir Jurnalı
        Route::put('/{branch}/games/{portalGameId}/profile', [BranchGameController::class, 'upsertProfile'])
            ->middleware(['branch.access:branch', 'permission:games.manage'])
            ->name('games.profile.upsert');
        Route::post('/{branch}/games/{portalGameId}/maintenance', [BranchGameController::class, 'storeMaintenanceLog'])
            ->middleware(['branch.access:branch', 'permission:games.maintenance'])
            ->name('games.maintenance.store');
        Route::patch('/{branch}/maintenance/{log}/resolve', [BranchGameController::class, 'resolveMaintenanceLog'])
            ->middleware(['branch.access:branch', 'permission:games.maintenance'])
            ->name('games.maintenance.resolve');

        // TT §3.3 — Həftəlik / Aylıq Qrafik və Əvəzetmə
        Route::post('/{branch}/schedule/cell', [BranchScheduleController::class, 'saveCell'])
            ->middleware(['branch.access:branch', 'permission:schedule.edit'])
            ->name('schedule.save-cell');
        Route::post('/{branch}/schedule/substitute', [BranchScheduleController::class, 'addSubstitute'])
            ->middleware(['branch.access:branch', 'permission:schedule.edit'])
            ->name('schedule.substitute');
        Route::patch('/{branch}/schedule/{schedule}/approval', [BranchScheduleController::class, 'updateApproval'])
            ->middleware(['branch.access:branch', 'permission:schedule.edit'])
            ->name('schedule.approval');
    });

    // TT §3.1 — Versiyalı Ştat Cədvəli (Owner & HR tam, Director yalnız baxış)
    Route::prefix('settings/staffing')->name('staffing.')->group(function () {
        Route::get('/', [StaffingRuleController::class, 'index'])
            ->middleware('permission:staffing.view')
            ->name('index');
        Route::post('/', [StaffingRuleController::class, 'store'])
            ->middleware('permission:staffing.manage')
            ->name('store');
        Route::delete('/{staffingRule}', [StaffingRuleController::class, 'destroy'])
            ->middleware('permission:staffing.manage')
            ->name('destroy');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // CRM & Marketing Support Modulu
    Route::get('/crm', [CrmController::class, 'index'])
        ->middleware('permission:crm.overview.view')
        ->name('crm.index');

    // Müraciət statistikası (Owner & MarketingSupport tam, Director yalnız baxış)
    Route::get('/crm/inquiries', [CrmInquiryController::class, 'index'])
        ->middleware('permission:crm.inquiries.view')
        ->name('crm.inquiries.index');
    Route::post('/crm/inquiries/save', [CrmInquiryController::class, 'save'])
        ->middleware('permission:crm.inquiries.edit')
        ->name('crm.inquiries.save');
    Route::post('/crm/inquiries/row', [CrmInquiryController::class, 'saveRow'])
        ->middleware('permission:crm.inquiries.edit')
        ->name('crm.inquiries.saveRow');
    Route::post('/crm/inquiries/add-month', [CrmInquiryController::class, 'addMonth'])
        ->middleware('permission:crm.inquiries.edit')
        ->name('crm.inquiries.addMonth');
    Route::delete('/crm/inquiries/{id}', [CrmInquiryController::class, 'destroy'])
        ->middleware('permission:crm.inquiries.delete')
        ->name('crm.inquiries.destroy');

    // Trafik və Sosial Media (Owner & MarketingSupport tam, Director yalnız baxış)
    Route::get('/crm/traffic', [CrmTrafficController::class, 'index'])
        ->middleware('permission:crm.traffic.view')
        ->name('crm.traffic.index');
    Route::post('/crm/traffic/save', [CrmTrafficController::class, 'save'])
        ->middleware('permission:crm.traffic.edit')
        ->name('crm.traffic.save');
    Route::post('/crm/traffic/save-row', [CrmTrafficController::class, 'saveRow'])
        ->middleware('permission:crm.traffic.edit')
        ->name('crm.traffic.saveRow');

    // Yalnız Owner və Director üçün: İllik Trafik Müqayisəsi və Rəqib Analizi
    Route::get('/crm/traffic/yearly', [CrmTrafficController::class, 'yearly'])
        ->middleware('permission:crm.yearly.view')
        ->name('crm.traffic.yearly');

    Route::get('/crm/competitors', [CompetitorAnalysisController::class, 'index'])
        ->middleware('permission:crm.competitors.view')
        ->name('crm.competitors.index');
    Route::post('/crm/competitors/price-cell', [CompetitorAnalysisController::class, 'savePriceCell'])
        ->middleware('permission:crm.competitors.edit')
        ->name('crm.competitors.savePriceCell');
    Route::post('/crm/competitors/social-cell', [CompetitorAnalysisController::class, 'saveSocialCell'])
        ->middleware('permission:crm.competitors.edit')
        ->name('crm.competitors.saveSocialCell');
    Route::post('/crm/competitors/price-item', [CompetitorAnalysisController::class, 'storePriceItem'])
        ->middleware('permission:crm.competitors.edit')
        ->name('crm.competitors.storePriceItem');
    Route::delete('/crm/competitors/price-item/{id}', [CompetitorAnalysisController::class, 'destroyPriceItem'])
        ->middleware('permission:crm.competitors.edit')
        ->name('crm.competitors.destroyPriceItem');
    Route::post('/crm/competitors/social-company', [CompetitorAnalysisController::class, 'storeSocialCompany'])
        ->middleware('permission:crm.competitors.edit')
        ->name('crm.competitors.storeSocialCompany');
    Route::delete('/crm/competitors/social-account/{id}', [CompetitorAnalysisController::class, 'destroySocialAccount'])
        ->middleware('permission:crm.competitors.edit')
        ->name('crm.competitors.destroySocialAccount');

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
        Route::get('/expense-classifications', [ExpenseClassificationController::class, 'index'])
            ->middleware('permission:expense-classifications.view')
            ->name('expense-classifications.index');
        Route::get('/expense-classifications/create', [ExpenseClassificationController::class, 'create'])
            ->middleware('permission:expense-classifications.create')
            ->name('expense-classifications.create');
        Route::post('/expense-classifications', [ExpenseClassificationController::class, 'store'])
            ->middleware('permission:expense-classifications.create')
            ->name('expense-classifications.store');
        Route::get('/expense-classifications/{expense_classification}/edit', [ExpenseClassificationController::class, 'edit'])
            ->middleware('permission:expense-classifications.edit')
            ->name('expense-classifications.edit');
        Route::put('/expense-classifications/{expense_classification}', [ExpenseClassificationController::class, 'update'])
            ->middleware('permission:expense-classifications.edit')
            ->name('expense-classifications.update');
        Route::delete('/expense-classifications/{expense_classification}', [ExpenseClassificationController::class, 'destroy'])
            ->middleware('permission:expense-classifications.delete')
            ->name('expense-classifications.destroy');
        Route::patch('/expense-classifications/{id}/toggle', [ExpenseClassificationController::class, 'toggleStatus'])
            ->middleware('permission:expense-classifications.edit')
            ->name('expense-classifications.toggle');
    });

    // Davamiyyət İdarəetməsi
    Route::middleware('permission:attendance.view')->prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::get('/violations', [AttendanceController::class, 'violations'])->name('violations');
        Route::get('/branches', [AttendanceController::class, 'branches'])->name('branches');
        Route::get('/workers', [AttendanceController::class, 'workers'])->name('workers');
        Route::get('/export', [AttendanceController::class, 'exportExcel'])
            ->middleware('permission:attendance.export')
            ->name('export');

        // Sinxronizasiya (yalnız icazəsi olan — Owner)
        Route::post('/workers/sync', [AttendanceController::class, 'syncFromPortal'])
            ->middleware('permission:attendance.sync')
            ->name('workers.sync');

        // Tənzimləmələr (Owner tam, Director yalnız baxış, HR gizli)
        Route::get('/settings', [AttendanceController::class, 'settings'])
            ->middleware('permission:attendance.settings.view')
            ->name('settings');
        Route::post('/settings', [AttendanceController::class, 'updateSettings'])
            ->middleware('permission:attendance.settings.edit')
            ->name('settings.update');

        // Filial İdarəetməsi
        Route::middleware('permission:attendance.manage-branches')->group(function () {
            Route::post('/branches', [AttendanceController::class, 'storeBranch'])->name('branches.store');
            Route::post('/branches/{id}', [AttendanceController::class, 'updateBranch'])->name('branches.update');
            Route::delete('/branches/{id}', [AttendanceController::class, 'destroyBranch'])->name('branches.destroy');
        });

        // İşçi PIN və Cihaz İdarəetməsi
        Route::middleware('permission:attendance.manage-workers')->group(function () {
            Route::post('/workers/{id}/pin', [AttendanceController::class, 'updateWorkerPin'])->name('workers.pin');
            Route::post('/workers/{id}/reset-device', [AttendanceController::class, 'resetWorkerDevice'])->name('workers.resetDevice');
        });
    });

    // HR & İşçilər: Dinamik İşçi Tipləri və Vizual Bonus Qaydaları
    Route::prefix('hr/worker-types')->name('worker-types.')->group(function () {
        Route::get('/', [WorkerTypeController::class, 'index'])
            ->middleware('permission:worker-types.view')
            ->name('index');
        Route::get('/create', [WorkerTypeController::class, 'create'])
            ->middleware('permission:worker-types.create')
            ->name('create');
        Route::post('/', [WorkerTypeController::class, 'store'])
            ->middleware('permission:worker-types.create')
            ->name('store');
        Route::post('/seed-defaults', [WorkerTypeController::class, 'seedDefaults'])
            ->middleware('permission:worker-types.create')
            ->name('seed-defaults');
        Route::get('/{workerType}/edit', [WorkerTypeController::class, 'edit'])
            ->middleware('permission:worker-types.edit')
            ->name('edit');
        Route::put('/{workerType}', [WorkerTypeController::class, 'update'])
            ->middleware('permission:worker-types.edit')
            ->name('update');
        Route::patch('/{workerType}/toggle', [WorkerTypeController::class, 'toggleStatus'])
            ->middleware('permission:worker-types.edit')
            ->name('toggle');
        Route::patch('/{workerType}/policy', [WorkerTypeController::class, 'togglePolicy'])
            ->middleware('permission:worker-types.edit')
            ->name('toggle-policy');
        Route::delete('/{workerType}', [WorkerTypeController::class, 'destroy'])
            ->middleware('permission:worker-types.delete')
            ->name('destroy');
    });

    // HR & İşçilər: İş Vaxtı və Smen Tipləri (Work Time Types)
    Route::prefix('hr/worker-time-types')->name('worker-time-types.')->group(function () {
        Route::get('/', [WorkerTimeTypeController::class, 'index'])
            ->middleware('permission:worker-time-types.view')
            ->name('index');
        Route::get('/create', [WorkerTimeTypeController::class, 'create'])
            ->middleware('permission:worker-time-types.create')
            ->name('create');
        Route::post('/', [WorkerTimeTypeController::class, 'store'])
            ->middleware('permission:worker-time-types.create')
            ->name('store');
        Route::get('/{workerTimeType}/edit', [WorkerTimeTypeController::class, 'edit'])
            ->middleware('permission:worker-time-types.edit')
            ->name('edit');
        Route::put('/{workerTimeType}', [WorkerTimeTypeController::class, 'update'])
            ->middleware('permission:worker-time-types.edit')
            ->name('update');
        Route::patch('/{workerTimeType}/toggle', [WorkerTimeTypeController::class, 'toggleStatus'])
            ->middleware('permission:worker-time-types.edit')
            ->name('toggle');
        Route::delete('/{workerTimeType}', [WorkerTimeTypeController::class, 'destroy'])
            ->middleware('permission:worker-time-types.delete')
            ->name('destroy');
    });

    // HR & İşçilər: Aylıq Ştat və Vakansiya Cədvəli (Filiallar × Aylar)
    Route::prefix('hr/staffing-report')->name('hr-staffing.')->group(function () {
        Route::get('/', [HrStaffingReportController::class, 'index'])
            ->middleware('permission:employees.view')
            ->name('index');
        Route::post('/plan', [HrStaffingReportController::class, 'savePlan'])
            ->middleware('permission:employees.edit|staffing.manage')
            ->name('save-plan');
        Route::get('/export', [HrStaffingReportController::class, 'export'])
            ->middleware('permission:employees.view')
            ->name('export');
    });

    // HR & İşçilər: Aylıq və Gündəlik Tabel
    Route::prefix('hr/tabel')->name('tabel.')->group(function () {
        Route::get('/', [TabelController::class, 'index'])
            ->middleware('permission:tabel.view')
            ->name('index');
        Route::post('/cell', [TabelController::class, 'saveCell'])
            ->middleware('permission:tabel.edit')
            ->name('save-cell');
        Route::patch('/logs/{log}/review', [TabelController::class, 'reviewLog'])
            ->middleware('permission:tabel.edit')
            ->name('review-log');
    });

    // HR & İşçilər: Dinamik Şirkət Strukturu (Filiallar, Vəzifələr və Aktiv İşçilər üzərindən canlı)
    Route::get('/hr/structure', [OrgStructureController::class, 'index'])
        ->middleware('permission:structure.view')
        ->name('structure.index');

    // HR & İşçilər: Sənədlər (İzahatlar, Ərizələr, İcazələr, Məzuniyyətlər)
    Route::prefix('hr/documents')->name('hr-documents.')->group(function () {
        Route::get('/', [HrDocumentController::class, 'index'])
            ->middleware('permission:hr-documents.view')
            ->name('index');
        Route::post('/', [HrDocumentController::class, 'store'])
            ->middleware('permission:hr-documents.create')
            ->name('store');
        Route::patch('/{hrDocument}/review', [HrDocumentController::class, 'review'])
            ->middleware('permission:hr-documents.edit')
            ->name('review');
        Route::get('/{hrDocument}/file', [HrDocumentController::class, 'downloadFile'])
            ->middleware('permission:hr-documents.view')
            ->name('file');
    });

    // HR & İşçilər: Vahid İşçi Kartotekası
    Route::prefix('hr/employees')->name('employees.')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])
            ->middleware('permission:employees.view')
            ->name('index');
        Route::get('/create', [EmployeeController::class, 'create'])
            ->middleware('permission:employees.create')
            ->name('create');
        Route::post('/', [EmployeeController::class, 'store'])
            ->middleware('permission:employees.create')
            ->name('store');
        Route::post('/import', [EmployeeController::class, 'import'])
            ->middleware('permission:employees.create')
            ->name('import');
        Route::get('/{employee}', [EmployeeController::class, 'show'])
            ->middleware('permission:employees.view')
            ->name('show');
        Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])
            ->middleware('permission:employees.edit')
            ->name('edit');
        Route::put('/{employee}', [EmployeeController::class, 'update'])
            ->middleware('permission:employees.edit')
            ->name('update');
        Route::patch('/{employee}/toggle', [EmployeeController::class, 'toggleStatus'])
            ->middleware('permission:employees.edit')
            ->name('toggle');
        Route::patch('/{employee}/toggle-intern', [EmployeeController::class, 'toggleIntern'])
            ->middleware('permission:employees.edit')
            ->name('toggle-intern');
        Route::delete('/{employee}', [EmployeeController::class, 'destroy'])
            ->middleware('permission:employees.delete')
            ->name('destroy');
    });
});


Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
    ->middleware('guest')
    ->name('password.request');

Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->middleware('guest')
    ->name('password.email');