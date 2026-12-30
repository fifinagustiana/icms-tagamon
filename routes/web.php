<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Core\ApprovalController;
use App\Http\Controllers\Core\AuditLogController;
use App\Http\Controllers\Core\DocumentController;
use App\Http\Controllers\Core\RoleController;
use App\Http\Controllers\Core\UserAccessController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Engineering\EngineeringController;
use App\Http\Controllers\Engineering\RabController;
use App\Http\Controllers\Engineering\ScheduleController;
use App\Http\Controllers\Equipment\EquipmentController;
use App\Http\Controllers\Equipment\FleetOperationsController;
use App\Http\Controllers\Execution\ExecutionController;
use App\Http\Controllers\Execution\QualityHseController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\KategoriMaterialController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Logistics\InventoryLedgerController;
use App\Http\Controllers\Logistics\MaterialIssueController;
use App\Http\Controllers\Logistics\MaterialReturnController;
use App\Http\Controllers\Logistics\StockOpnameController;
use App\Http\Controllers\Logistics\StockReservationController;
use App\Http\Controllers\Logistics\WarehouseController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MaterialKeluarController;
use App\Http\Controllers\MaterialMasukController;
use App\Http\Controllers\Procurement\GoodsReceiptController;
use App\Http\Controllers\Procurement\MaterialRequestController;
use App\Http\Controllers\Procurement\PurchaseOrderController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\Project\ContractController;
use App\Http\Controllers\Project\MilestoneController;
use App\Http\Controllers\ProyekController;
use App\Http\Controllers\StokMaterialController;
use App\Http\Controllers\SupplierController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

Route::middleware(['auth', 'active.user'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('material-masuk', MaterialMasukController::class);
    Route::post('/material-masuk/{material_masuk}/reverse', [MaterialMasukController::class, 'reverse'])->name('material-masuk.reverse');
    Route::resource('material-keluar', MaterialKeluarController::class);
    Route::post('/material-keluar/{material_keluar}/reverse', [MaterialKeluarController::class, 'reverse'])->name('material-keluar.reverse');
    Route::get('/stok-material', [StokMaterialController::class, 'index'])
        ->middleware('permission:logistics.stock.view')
        ->name('stok-material.index');

    // Domain 5: Multi-Warehouse Logistics & Inventory Ledger
    Route::prefix('logistics')->name('logistics.')->group(function () {
        Route::middleware('permission:logistics.warehouse.manage')->group(function () {
            Route::get('/warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
            Route::post('/warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
            Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show'])->name('warehouses.show');
        });

        Route::get('/ledger', [InventoryLedgerController::class, 'index'])
            ->middleware('permission:logistics.stock.view')
            ->name('ledger.index');

        Route::middleware('permission:logistics.reserve.manage')->group(function () {
            Route::get('/reservations', [StockReservationController::class, 'index'])->name('reservations.index');
            Route::post('/reservations', [StockReservationController::class, 'store'])->name('reservations.store');
            Route::post('/reservations/{reservation}/release', [StockReservationController::class, 'release'])->name('reservations.release');
        });

        Route::middleware('permission:logistics.issue.manage')->group(function () {
            Route::get('/issues', [MaterialIssueController::class, 'index'])->name('issues.index');
            Route::post('/issues', [MaterialIssueController::class, 'store'])->name('issues.store');
        });

        Route::middleware('permission:logistics.return.manage')->group(function () {
            Route::get('/returns', [MaterialReturnController::class, 'index'])->name('returns.index');
            Route::post('/returns', [MaterialReturnController::class, 'store'])->name('returns.store');
        });

        Route::middleware('permission:logistics.opname.manage')->group(function () {
            Route::get('/opnames', [StockOpnameController::class, 'index'])->name('opnames.index');
            Route::post('/opnames', [StockOpnameController::class, 'store'])->name('opnames.store');
            Route::get('/opnames/{opname}', [StockOpnameController::class, 'show'])->name('opnames.show');
            Route::post('/opnames/{opname}/post', [StockOpnameController::class, 'post'])->name('opnames.post');
        });
    });

    Route::resource('data-material', MaterialController::class)
        ->middleware('permission:master.material.view,master.material.manage');
    Route::resource('kategori-material', KategoriMaterialController::class)
        ->middleware('permission:master.category.view,master.category.manage');
    Route::resource('data-supplier', SupplierController::class)
        ->middleware('permission:master.supplier.view,master.supplier.manage');
    Route::resource('data-proyek', ProyekController::class);

    // Domain 2: Project Contracts, Addendums & Milestones
    Route::post('/data-proyek/{proyek}/contracts', [ContractController::class, 'store'])->name('projects.contracts.store');
    Route::put('/contracts/{contract}', [ContractController::class, 'update'])->name('projects.contracts.update');
    Route::post('/contracts/{contract}/activate', [ContractController::class, 'activate'])->name('projects.contracts.activate');
    Route::post('/contracts/{contract}/addendums', [ContractController::class, 'storeAddendum'])->name('projects.addendums.store');
    Route::post('/addendums/{addendum}/submit', [ContractController::class, 'submitAddendum'])->name('projects.addendums.submit');

    Route::post('/data-proyek/{proyek}/milestones', [MilestoneController::class, 'store'])->name('projects.milestones.store');
    Route::patch('/milestones/{milestone}/status', [MilestoneController::class, 'updateStatus'])->name('projects.milestones.status');
    Route::delete('/milestones/{milestone}', [MilestoneController::class, 'destroy'])->name('projects.milestones.destroy');

    // Domain 3: Engineering, WBS, BOQ, RAB & Scheduling (Gantt)
    Route::prefix('engineering')->name('engineering.')->middleware('permission:engineering.manage')->group(function () {
        Route::get('/', [EngineeringController::class, 'index'])->name('index');
        Route::get('/proyek/{proyek}/wbs-boq', [EngineeringController::class, 'wbsBoq'])->name('wbs-boq');
        Route::post('/proyek/{proyek}/wbs', [EngineeringController::class, 'storeWbs'])->name('wbs.store');
        Route::delete('/wbs/{wbs}', [EngineeringController::class, 'destroyWbs'])->name('wbs.destroy');
        Route::post('/proyek/{proyek}/boq', [EngineeringController::class, 'storeBoq'])->name('boq.store');
        Route::delete('/boq/{boq}', [EngineeringController::class, 'destroyBoq'])->name('boq.destroy');

        Route::get('/proyek/{proyek}/rab', [RabController::class, 'index'])->name('rab');
        Route::post('/proyek/{proyek}/rab/versions', [RabController::class, 'createVersion'])->name('rab.versions.store');
        Route::post('/rab/versions/{version}/revise', [RabController::class, 'revise'])->name('rab.versions.revise');
        Route::post('/rab/versions/{version}/items', [RabController::class, 'storeItem'])->name('rab.items.store');
        Route::delete('/rab/items/{item}', [RabController::class, 'destroyItem'])->name('rab.items.destroy');
        Route::post('/rab/versions/{version}/submit', [RabController::class, 'submit'])->name('rab.versions.submit');

        Route::get('/proyek/{proyek}/schedule', [ScheduleController::class, 'index'])->name('schedule');
        Route::post('/proyek/{proyek}/tasks', [ScheduleController::class, 'storeTask'])->name('tasks.store');
        Route::patch('/tasks/{task}', [ScheduleController::class, 'updateTask'])->name('tasks.update');
        Route::post('/tasks/{task}/dependencies', [ScheduleController::class, 'addDependency'])->name('tasks.dependencies.store');
    });

    // Domain 4: Procurement Management (MR -> PR -> Quotation -> PO -> GRN -> QC)
    Route::prefix('procurement')->name('procurement.')->group(function () {
        Route::middleware('permission:procurement.mr.manage,procurement.manage')->group(function () {
            Route::get('/material-requests', [MaterialRequestController::class, 'index'])->name('mr.index');
            Route::post('/material-requests', [MaterialRequestController::class, 'storeMr'])->name('mr.store');
            Route::post('/material-requests/{mr}/submit', [MaterialRequestController::class, 'submitMr'])->name('mr.submit');
        });

        Route::middleware('permission:procurement.manage')->group(function () {
            Route::post('/material-requests/{mr}/convert-pr', [MaterialRequestController::class, 'convertMrToPr'])->name('mr.convert-pr');
            Route::post('/material-requests/{mr}/create-po', [MaterialRequestController::class, 'convertMrToPo'])->name('mr.create-po');
            Route::post('/purchase-requisitions/{pr}/quotations', [MaterialRequestController::class, 'storeQuotation'])->name('quotations.store');
            Route::post('/quotations/{quotation}/select', [MaterialRequestController::class, 'selectQuotation'])->name('quotations.select');

            Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('po.index');
            Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('po.store');
            Route::post('/quotations/{quotation}/create-po', [PurchaseOrderController::class, 'createFromQuotation'])->name('po.from-quotation');
            Route::get('/purchase-orders/{po}', [PurchaseOrderController::class, 'show'])->name('po.show');
            Route::post('/purchase-orders/{po}/submit', [PurchaseOrderController::class, 'submit'])->name('po.submit');
            Route::post('/purchase-orders/{po}/goods-receipts', [GoodsReceiptController::class, 'store'])->name('grn.store');
        });

        Route::middleware('permission:procurement.manage,procurement.qc.inspect')->group(function () {
            Route::get('/goods-receipts', [GoodsReceiptController::class, 'index'])->name('grn.index');
            Route::get('/goods-receipts/{grn}', [GoodsReceiptController::class, 'show'])->name('grn.show');
            Route::post('/goods-receipts/{grn}/qc', [GoodsReceiptController::class, 'postQc'])
                ->middleware('permission:procurement.qc.inspect')
                ->name('grn.qc');
        });
    });

    // Domain 6: Heavy Equipment & Fleet Rental
    Route::prefix('equipment')->name('equipment.')->middleware('permission:equipment.manage')->group(function () {
        Route::get('/', [EquipmentController::class, 'index'])->name('index');
        Route::post('/', [EquipmentController::class, 'store'])->name('store');
        Route::post('/categories', [EquipmentController::class, 'storeCategory'])->name('categories.store');

        Route::get('/operations', [FleetOperationsController::class, 'index'])->name('operations.index');
        Route::post('/assignments', [FleetOperationsController::class, 'storeAssignment'])->name('assignments.store');
        Route::post('/assignments/{assignment}/complete', [FleetOperationsController::class, 'completeAssignment'])->name('assignments.complete');
        Route::post('/rentals', [FleetOperationsController::class, 'storeRental'])->name('rentals.store');
        Route::post('/logs', [FleetOperationsController::class, 'storeLog'])->name('logs.store');
        Route::post('/maintenances', [FleetOperationsController::class, 'storeMaintenance'])->name('maintenances.store');
        Route::post('/maintenances/{maintenance}/complete', [FleetOperationsController::class, 'completeMaintenance'])->name('maintenances.complete');
    });

    // Domain 7: Project Execution, Progress Verification, Quality & HSE
    Route::prefix('execution')->name('execution.')->group(function () {
        Route::middleware('permission:execution.manage,execution.verify')->group(function () {
            Route::get('/daily-reports', [ExecutionController::class, 'dailyReports'])->name('daily-reports.index');
            Route::get('/progress', [ExecutionController::class, 'progressIndex'])->name('progress.index');
            Route::get('/hse-ncr', [QualityHseController::class, 'index'])->name('hse-ncr.index');
        });

        Route::middleware('permission:execution.manage')->group(function () {
            Route::post('/daily-reports', [ExecutionController::class, 'storeDailyReport'])->name('daily-reports.store');
            Route::post('/daily-reports/{report}/submit', [ExecutionController::class, 'submitDailyReport'])->name('daily-reports.submit');
            Route::post('/progress', [ExecutionController::class, 'storeProgress'])->name('progress.store');
            Route::post('/hse', [QualityHseController::class, 'storeHse'])->name('hse.store');
            Route::post('/hse/findings/{finding}/resolve', [QualityHseController::class, 'resolveFinding'])->name('hse.findings.resolve');
            Route::post('/ncr', [QualityHseController::class, 'storeNcr'])->name('ncr.store');
            Route::patch('/ncr/{ncr}/status', [QualityHseController::class, 'updateNcrStatus'])->name('ncr.status');
        });

        Route::middleware('permission:execution.verify')->group(function () {
            Route::post('/daily-reports/{report}/verify', [ExecutionController::class, 'verifyDailyReport'])->name('daily-reports.verify');
            Route::post('/progress/{progress}/approve', [ExecutionController::class, 'approveProgress'])->name('progress.approve');
        });
    });

    // Domain 8: Finance, Cost Control, AP/AR & Integrated Reporting
    Route::prefix('finance')->name('finance.')->middleware('permission:finance.manage')->group(function () {
        Route::get('/cost-control', [FinanceController::class, 'costControl'])->name('cost-control.index');
        Route::get('/cost-control/{proyek}/export', [FinanceController::class, 'exportCostControl'])->name('cost-control.export');
        Route::post('/cost-codes', [FinanceController::class, 'storeCostCode'])->name('cost-codes.store');

        Route::get('/ap', [FinanceController::class, 'apIndex'])->name('ap.index');
        Route::post('/ap', [FinanceController::class, 'storeApInvoice'])->name('ap.store');
        Route::post('/ap/{invoice}/payments', [FinanceController::class, 'storeApPayment'])->name('ap.payments.store');

        Route::get('/ar', [FinanceController::class, 'arIndex'])->name('ar.index');
        Route::post('/ar', [FinanceController::class, 'storeArBilling'])->name('ar.store');
        Route::post('/ar/{billing}/receipts', [FinanceController::class, 'storeArReceipt'])->name('ar.receipts.store');
    });

    Route::get('/laporan', [LaporanController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('laporan.index');
    Route::get('/laporan/export', [LaporanController::class, 'export'])
        ->middleware('permission:reports.export')
        ->name('laporan.export');

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    // Domain 1: Core & Enterprise Access
    Route::prefix('core')->name('core.')->group(function () {
        Route::middleware('permission:core.users.manage')->group(function () {
            Route::get('/users', [UserAccessController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserAccessController::class, 'create'])->name('users.create');
            Route::post('/users', [UserAccessController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [UserAccessController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserAccessController::class, 'update'])->name('users.update');
            Route::post('/users/{user}/projects', [UserAccessController::class, 'assignProject'])->name('users.assign-project');
            Route::delete('/users/{user}/projects/{proyek}', [UserAccessController::class, 'removeProject'])->name('users.remove-project');
        });

        Route::middleware('permission:core.roles.manage')->group(function () {
            Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
            Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
            Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
            Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
            Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        });

        Route::middleware('permission:core.approvals.view')->group(function () {
            Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
            Route::get('/approvals/{approval}', [ApprovalController::class, 'show'])->name('approvals.show');
            Route::post('/approvals/{approval}/act', [ApprovalController::class, 'act'])
                ->middleware('permission:core.approvals.act')
                ->name('approvals.act');
        });

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:core.audit.view')
            ->name('audit-logs.index');

        Route::middleware('permission:core.documents.view')->group(function () {
            Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
            Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
            Route::post('/documents', [DocumentController::class, 'store'])
                ->middleware('permission:core.documents.manage')
                ->name('documents.store');
            Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])
                ->middleware('permission:core.documents.manage')
                ->name('documents.destroy');
        });
    });
});
