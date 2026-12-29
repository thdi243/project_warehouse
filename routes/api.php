<?php

use App\Http\Controllers\Dashboard\BpsDashboardController;
use App\Http\Controllers\Dashboard\IkatTerpalDashboardController;
use App\Http\Controllers\Dashboard\P2hDashboardController;
use App\Http\Controllers\Dashboard\RakDashboardController;
use App\Http\Controllers\Dashboard\UserDashboardController;
use App\Http\Controllers\Dashboard\BongkarMuatDashboardController;
use App\Http\Controllers\Dashboard\WrmInventoryController;
use App\Http\Controllers\Dashboard\WspManRakController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Tkbm\ikat_terpal\IkatTerpalController;
use App\Http\Controllers\Wfg\BarangWfgController;
use App\Http\Controllers\Wfg\stock_opname\StockOnHandWfgController;
use App\Http\Controllers\Wfg\stock_opname\StockOpnameWfgController;
use App\Http\Controllers\Wrm\Inventory\MonitoringController;
use App\Http\Controllers\Wrm\P2HController;
use App\Http\Controllers\Wsp\purchase_requesition\WspPurchaseRequesitionController;
use App\Http\Controllers\Wsp\stock_move\WspIncomingController;
use App\Http\Controllers\Wsp\stock_move\WspOutgoingController;
use App\Http\Controllers\Wsp\stock\StockOnHandController;
use App\Http\Controllers\Wsp\TkbmController;
use App\Http\Controllers\Wsp\WspBarangController;
use App\Http\Controllers\Wsp\WspRakController;
use App\Http\Controllers\Api\ApiWpmContoller;
use App\Http\Controllers\Api\ApiWrmController;
use App\Http\Controllers\Api\ApiVehicleController;
use App\Http\Controllers\Api\ApiP2HController;
use App\Http\Controllers\Vehicle\VehicleTrackingController;
use App\Http\Controllers\Kempu\KempuQcController;
use App\Http\Controllers\Kempu\KempuProduksiController;
use App\Http\Controllers\Kempu\KempuEngController;
use App\Http\Controllers\Maintenance\MtcSipilController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;

Route::get('/mtc-sipil/approvers', [MtcSipilController::class, 'apiApprovers']);

Route::prefix('dashboard')->group(function () {
    Route::get('/user', [BpsDashboardController::class, 'userDashboard']);

    // TKBM
    Route::prefix('tkbm')->group(function () {

        Route::get('/bps/get-stats', [BpsDashboardController::class, 'getStats']);

        // ikat terpal
        Route::get('/ikat-terpal/get-stats', [IkatTerpalDashboardController::class, 'getStats']);
    });

    // p2h
    Route::prefix('p2h')->group(function () {
        Route::get('/summary', [P2hDashboardController::class, 'summary']);
        Route::get('/kelayakan', [P2hDashboardController::class, 'kelayakanSummary']);
        Route::get('/masalah-terbanyak', [P2hDashboardController::class, 'topMasalah']);
        Route::get('/operator', [P2hDashboardController::class, 'operatorStat']);
        Route::get('/shift', [P2hDashboardController::class, 'shiftDistribusi']);
        Route::get('/masalah/unit-forklift', [P2hDashboardController::class, 'unitForkliftMasalah']);
        Route::get('/pallet-mover/kelayakan', [P2hDashboardController::class, 'kelayakanSummaryPalletMover']);
        Route::get('/pallet-mover/part-masalah', [P2hDashboardController::class, 'topMasalahPalletMover']);
        Route::get('/pallet-mover/operator', [P2hDashboardController::class, 'operatorStatPalletMover']);
        Route::get('/masalah/unit-pallet-mover', [P2hDashboardController::class, 'unitPalletMoverMasalah']);
        Route::get('/daily-status', [P2hDashboardController::class, 'getDailyStatusTable']);
    });

    // WRM
    Route::prefix('wrm')->group(function () {
        Route::get('/inventory/kpi', [WrmInventoryController::class, 'getKpi']);
        Route::get('/inventory/chart-movement', [WrmInventoryController::class, 'getChartMovement']);
        Route::get('/inventory/chart-pie', [WrmInventoryController::class, 'getChartPie']);
        Route::get('/inventory/chart-bar', [WrmInventoryController::class, 'getChartBar']);
        Route::get('/inventory/chart-capacity', [WrmInventoryController::class, 'getChartCapacity']);
        Route::get('/inventory/aging-detail', [WrmInventoryController::class, 'getAgingDetail']);
        Route::get('/inventory/table-expiring', [WrmInventoryController::class, 'getTableExpiring']);
        Route::get('/inventory/table-recent', [WrmInventoryController::class, 'getTableRecent']);
        Route::get('/inventory/location-layout', [WrmInventoryController::class, 'getLocationLayout']);
    });

    // All-Section Bongkar Muat Dashboard (WFG, WRM, WPM)
    Route::prefix('bongkar-muat')->group(function () {
        Route::get('/kpi',               [BongkarMuatDashboardController::class, 'getKpi']);
        Route::get('/wavepick-status',   [BongkarMuatDashboardController::class, 'getWavepickByStatus']);
        Route::get('/chart-trend',       [BongkarMuatDashboardController::class, 'getChartTrend']);
        Route::get('/chart-status',      [BongkarMuatDashboardController::class, 'getChartStatus']);
        Route::get('/chart-destination', [BongkarMuatDashboardController::class, 'getChartDestination']);
        Route::get('/loading-visual',    [BongkarMuatDashboardController::class, 'getLoadingVisual']);
        Route::get('/live-monitor',      [BongkarMuatDashboardController::class, 'getLoadingVisual']);
    });

    // Backward-compatible WFG Bongkar Muat Dashboard routes
    Route::prefix('wfg')->group(function () {
        Route::get('/bongkar-muat/kpi',          [BongkarMuatDashboardController::class, 'getKpi']);
        Route::get('/bongkar-muat/wavepick-status', [BongkarMuatDashboardController::class, 'getWavepickByStatus']);
        Route::get('/bongkar-muat/chart-trend',  [BongkarMuatDashboardController::class, 'getChartTrend']);
        Route::get('/bongkar-muat/chart-status', [BongkarMuatDashboardController::class, 'getChartStatus']);
        Route::get('/bongkar-muat/chart-destination', [BongkarMuatDashboardController::class, 'getChartDestination']);
        Route::get('/bongkar-muat/loading-visual', [BongkarMuatDashboardController::class, 'getLoadingVisual']);
    });

    // WSP
    Route::get('/wsp/rak', [RakDashboardController::class, 'getDataRack']);

    // User
    Route::prefix('user')->group(function () {
        Route::get('/data', [UserDashboardController::class, 'create']);
        Route::get('/statistik', [UserDashboardController::class, 'statistik']);
    });
});

Route::prefix('tkbm')->group(function () {
    Route::get('/data/show', [TkbmController::class, 'show']);
    Route::get('/get-data/ikat-terpal', [IkatTerpalController::class, 'getDataReport']);
});

Route::prefix('p2h')->group(function () {
    // API Get P2H Data (Forklift & Pallet Mover)
    Route::get('/all-data', [ApiP2HController::class, 'index']);
    Route::get('/summary-stats', [ApiP2HController::class, 'summary']);
    Route::get('/record/{type}/{id}', [ApiP2HController::class, 'show']);

    // Forklift
    Route::post('/store/forklift', [P2HController::class, 'store']);
    Route::get('/data/forklift-data', [P2HController::class, 'showForklift']);
    Route::get('/data/registration/forklift', [P2HController::class, 'showRegForklift']);
    Route::post('/store/forklift/registration', [P2HController::class, 'storeForkliftRegistration']);
    Route::get('/backups/forklift/{id}', [P2HController::class, 'getBackupForklift']);
    Route::get('/show/forklift/{id}', [P2HController::class, 'showForkliftDetail']);
    Route::put('/update/forklift/{id}', [P2HController::class, 'updateForklift']);

    Route::delete('/delete/forklift/{id}', [P2HController::class, 'destroyForklift']);
    Route::get('/show/forklift/assignment/{id}', [P2HController::class, 'showForkliftAssignment']);

    // Pallet Mover
    Route::post('/store/pallet-mover', [P2HController::class, 'storePalletMover']);
    Route::get('/data/pallet-mover', [P2HController::class, 'showPalletMover']);
    Route::get('/data/registration/pallet-mover', [P2HController::class, 'getPalletData']);
    Route::post('/store/registration/pallet-mover', [P2HController::class, 'storePallMovReg']);
    Route::get('/detail/pallet-mover/{id}', [P2HController::class, 'showPallMovDetail']);
    Route::put('/update/pallet-mover/{id}', [P2HController::class, 'updatePallMov']);
    Route::delete('/delete/pallet-mover/{id}', [P2HController::class, 'destroyPallMov']);
    Route::get('/backups/pallet-mover/{id}', [P2HController::class, 'getBackupPallMov']);
    Route::get('/detail/pallet-mover/assignment/{id}', [P2HController::class, 'editPallMovAssignment']);
});

Route::prefix('wsp')->group(function () {
    Route::get('/data/barang', [WspBarangController::class, 'getDataBarang']);
    Route::get('/barang', [WspBarangController::class, 'getDataBarangWsp']);
    Route::get('/data/rak', [WspBarangController::class, 'getDataRak']);
    Route::get('/rak/filters', [WspRakController::class, 'getFilters']);
    Route::delete('/delete/barang/{id}', [WspBarangController::class, 'destroy']);
    Route::post('/restore/barang/{id}', [WspBarangController::class, 'restore']);
    Route::delete('/force-delete/barang/{id}', [WspBarangController::class, 'forceDelete']);
    Route::get('/items/search', [WspBarangController::class, 'searchItems']);
    Route::get('/show/barang/{id}', [WspBarangController::class, 'show']);
    Route::post('/store/rak', [WspRakController::class, 'storeRak']);
    Route::get('/data/all/rak', [WspRakController::class, 'getDataRak']);
    Route::get('/show/rak/{id}', [WspRakController::class, 'show']);
    Route::post('/store/rak', [WspRakController::class, 'storeRak']);
    Route::get('/data/stock/barang', [WspManRakController::class, 'getDataBarang']);
    Route::get('/show/stock/barang/{id}', [WspManRakController::class, 'show']);

    Route::get('incoming/getData', [WspIncomingController::class, 'getDataIncoming']);
    Route::get('outgoing/getData', [WspOutgoingController::class, 'getDataOutgoing']);
    Route::get('stock-on-hand/getData', [StockOnHandController::class, 'getDataSOH']);
    Route::get('purchase_requisition/getData', [WspPurchaseRequesitionController::class, 'getDataPR']);
});

Route::prefix('wfg')->group(function () {
    Route::post('/store/barang', [BarangWfgController::class, 'store']);
    Route::get('/show/barang/{id}', [BarangWfgController::class, 'show'])->name('wfg.master.barang.show');
    Route::post('/store/soh', [StockOnHandWfgController::class, 'store']);
    Route::get('/soh/listData', [StockOnHandWfgController::class, 'getList']);
    Route::get('/soh/show/{id}', [StockOnHandWfgController::class, 'show']);
    Route::get('/soh/getBarang', [StockOnHandWfgController::class, 'getBarang']);
    Route::post('/sop/store', [StockOpnameWfgController::class, 'store']);
    Route::get('/sop/getData', [StockOpnameWfgController::class, 'getData']);
    Route::get('/sop/getDataTempBatch', [StockOpnameWfgController::class, 'getDataTempBatch']);
    Route::get('/sop/getDataTempEdit/{id}', [StockOpnameWfgController::class, 'getDataTempEdit']);
    Route::get('/sop/getDataNewTempEdit/{id}', [StockOpnameWfgController::class, 'getDataNewTempEdit']);
    Route::get('/sop/report/getData', [StockOpnameWfgController::class, 'getDataReport']);
    Route::get('/sop/report/export', [StockOpnameWfgController::class, 'getDataReport']);
    Route::get('/sop/users/approval', [StockOpnameWfgController::class, 'getDataApproval']);
    Route::get('/sop/detail/edit/{id}', [StockOpnameWfgController::class, 'getDataDetailEdit']);
});

Route::prefix('notifications')->group(function () {
    Route::get('/index', [NotificationController::class, 'index']);
    Route::post('/read/{id}', [NotificationController::class, 'markAsRead']);
    Route::post('/show/kalibrasi', [NotificationController::class, 'showNotification'])->name('notifications.kalibrasi');
    Route::get('/external/get-data', [NotificationController::class, 'getNotificationsByExternalUser']);
});

Route::prefix('purchase-requesition')->middleware('web')->group(function () {
    Route::get('/getData', [WspPurchaseRequesitionController::class, 'getDataPR']);
    Route::get('/getRiwayat', [WspPurchaseRequesitionController::class, 'getRiwayatPR']);
    // Route::post('/store', [WspPurchaseRequesitionController::class, 'store']);
    Route::get('/print-riwayat/{id}', [WspPurchaseRequesitionController::class, 'printRiwayat']);
    Route::get('/getBarang/search', [WspPurchaseRequesitionController::class, 'searchSOH']);
    Route::post('/upload-excel', [WspPurchaseRequesitionController::class, 'uploadExcel']);
    // Route::post('/reserved', [WspPurchaseRequesitionController::class, 'reserved']);
    Route::post('/release-item', [WspPurchaseRequesitionController::class, 'releaseItem']);
    Route::get('/pr-data/approval/{id}', [WspPurchaseRequesitionController::class, 'getDataApproval']);
    Route::get('/pending-approvals', [WspPurchaseRequesitionController::class, 'getPendingApprovals']);
    Route::post('/bulk-action', [WspPurchaseRequesitionController::class, 'bulkAction']);
    Route::post('/approval-pr/action/{id}', [WspPurchaseRequesitionController::class, 'action']);
    Route::put('/update-item/{id}', [WspPurchaseRequesitionController::class, 'updateItem']);
    Route::post('/follow-up-wa', [WspPurchaseRequesitionController::class, 'followUpWhatsApp']);
});

Route::get('/data/summary-stock/item', [MonitoringController::class, 'getSummaryStockItemData'])->name('wrm.inventory.monitoring.summary-stock.item-data');

Route::prefix('wrm')->group(function () {
    Route::get('/stock-on-hand', [ApiWrmController::class, 'getStockOnHand'])->name('api.wrm.stock_on_hand');
});
Route::get('/data/summary-stock/spb', [MonitoringController::class, 'getSummaryStockSpbData'])->name('wrm.inventory.monitoring.summary-stock.spb-data');
Route::get('/data/summary-stock/group', [MonitoringController::class, 'getSummaryStockGroupData'])->name('wrm.inventory.monitoring.summary-stock.group-data');
Route::get('/data/summary-stock/group-meta', [MonitoringController::class, 'getSummaryStockGroupMeta'])->name('wrm.inventory.monitoring.summary-stock.group-meta');
Route::get('/data/summary-stock/supplier', [MonitoringController::class, 'getSummaryStockSupplierData'])->name('wrm.inventory.monitoring.summary-stock.supplier-data');
Route::get('/data/summary-stock/by-date', [MonitoringController::class, 'getSummaryStockByDateData'])->name('wrm.inventory.monitoring.summary-stock.by-date-data');
Route::get('/data/summary-stock/by-date-meta', [MonitoringController::class, 'getSummaryStockByDateMeta'])->name('wrm.inventory.monitoring.summary-stock.by-date-meta');
// SSO callback is now in web.php as a GET request
// Route::post('/auth/validate-token', [TokenAuthController::class, 'receiveToken']);

Route::prefix('wpm')->group(function () {
    Route::get('/master-barang', [ApiWpmContoller::class, 'getMasterBarang']);
});
Route::prefix('vehicle')->group(function () {
    Route::get('/transactions', [ApiVehicleController::class, 'index']);
    Route::post('/transactions/batch', [ApiVehicleController::class, 'batch']);
    Route::get('/transaction/{nopol}', [ApiVehicleController::class, 'showByNopol']);
    Route::post('/checkout-pos1', [ApiVehicleController::class, 'updateCheckoutPos1'])->name('api.vehicle.checkout_pos1');
    Route::get('/by-spb', [ApiVehicleController::class, 'getBySpb'])->name('api.vehicle.by_spb');
    Route::get('/spb/{spb?}', [ApiVehicleController::class, 'getBySpb'])->name('api.vehicle.spb');
    Route::post('/qc/start-sampling', [ApiVehicleController::class, 'syncQcStartSampling'])->name('api.vehicle.qc.start_sampling');
    Route::post('/qc/disposition', [ApiVehicleController::class, 'syncQcDisposition'])->name('api.vehicle.qc.disposition');

    // Display Antrian Layar TV & Supir (Stateless API, tanpa session / login)
    Route::get('/dashboard-antrian', [VehicleTrackingController::class, 'queueDisplayIndex'])->name('api.vehicle.dashboard_antrian');
    Route::get('/dashboard-antrian/data', [VehicleTrackingController::class, 'queueDisplayData'])->name('api.vehicle.dashboard_antrian.data');
});

/*
|--------------------------------------------------------------------------
| API Kempu: QC, Produksi, dan Engineering
| Digunakan untuk integrasi portal masing-masing divisi
|--------------------------------------------------------------------------
*/
Route::prefix('kempu')->name('api.kempu.')->group(function () {

    // 1. API QC Kempu (QC PM & QC Proses)
    Route::prefix('qc')->name('qc.')->group(function () {
        Route::get('/configs', [KempuQcController::class, 'getConfigsApi'])->name('configs');

        // Sub-fitur QC PM
        Route::prefix('pm')->name('pm.')->group(function () {
            Route::get('/cards', [KempuQcController::class, 'pmCardsApi'])->name('cards');
            Route::post('/bulk-lookup', [KempuQcController::class, 'bulkLookup'])->name('bulk.lookup');
            Route::post('/bulk-decision', [KempuQcController::class, 'bulkDecision'])->name('bulk.decision');
        });

        // Sub-fitur QC Proses
        Route::prefix('proses')->name('proses.')->group(function () {
            Route::get('/cards', [KempuQcController::class, 'prosesCardsApi'])->name('cards');
        });

        // Pengecekan Biasa / Individual (QC PM, QC Pre Cuci, QC After Filling)
        Route::get('/pending/{type}', [KempuQcController::class, 'pendingApi'])->name('pending');
        Route::post('/lookup', [KempuQcController::class, 'lookup'])->name('lookup');
        Route::post('/decision', [KempuQcController::class, 'decision'])->name('decision');

        // Report API QC Kempu
        Route::prefix('report')->name('report.')->group(function () {
            Route::get('/stats', [KempuQcController::class, 'reportStatsApi'])->name('stats');
            Route::get('/data', [KempuQcController::class, 'reportDataApi'])->name('data');
            Route::get('/export', [KempuQcController::class, 'exportReportApi'])->name('export');
        });
    });

    // 2. API Produksi Kempu
    Route::prefix('produksi')->name('produksi.')->group(function () {
        Route::get('/cards', [KempuProduksiController::class, 'cardsApi'])->name('cards');
        Route::get('/pending/{cardKey}', [KempuProduksiController::class, 'pendingApi'])->name('pending');
        Route::post('/lookup', [KempuProduksiController::class, 'lookup'])->name('lookup');
        Route::post('/confirm', [KempuProduksiController::class, 'confirm'])->name('confirm');

        // Report API Produksi Kempu
        Route::prefix('report')->name('report.')->group(function () {
            Route::get('/stats', [KempuProduksiController::class, 'reportStatsApi'])->name('stats');
            Route::get('/data', [KempuProduksiController::class, 'reportDataApi'])->name('data');
            Route::get('/export', [KempuProduksiController::class, 'exportReportApi'])->name('export');
        });
    });

    // 3. API Engineering Kempu (Repair)
    Route::prefix('eng')->name('eng.')->group(function () {
        Route::get('/summary', [KempuEngController::class, 'summaryApi'])->name('summary');
        Route::post('/lookup', [KempuEngController::class, 'lookup'])->name('lookup');
        Route::post('/decision', [KempuEngController::class, 'decision'])->name('decision');
    });

    // 4. API Traceability & Dashboard Kempu
    Route::prefix('traceability')->name('traceability.')->group(function () {
        Route::get('/stats', [\App\Http\Controllers\Kempu\KempuTraceabilityController::class, 'getDashboardStats'])->name('stats');
        Route::get('/data', [\App\Http\Controllers\Kempu\KempuTraceabilityController::class, 'getData'])->name('data');
        Route::get('/history/{id}', [\App\Http\Controllers\Kempu\KempuTraceabilityController::class, 'history'])->name('history');
    });

    // 5. Dashboard Monitoring & Traceability Kempu (Stateless Full-API, Tanpa Login / Session)
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'index'])->name('index');
        Route::get('/kpi', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getKpi'])->name('kpi');
        Route::get('/charts', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getCharts'])->name('charts');
        Route::get('/data', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getData'])->name('data');
        Route::get('/recent-scans', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getRecentScans'])->name('recent_scans');
        Route::get('/scan-history', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getScanHistory'])->name('scan_history');
        Route::get('/scan-history/export', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'exportScanHistory'])->name('scan_history_export');
        Route::get('/stock-by-date', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getStockByDate'])->name('stock_by_date');
        Route::post('/stock-by-date/sync', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'syncStockByDateNow'])->name('stock_by_date_sync');
        Route::get('/stock-by-date/export', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'exportStockByDate'])->name('stock_by_date_export');
        Route::get('/photo-feed', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getPhotoFeed'])->name('photo_feed');
        Route::get('/history/{id}', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'getHistory'])->name('history');
        Route::get('/export', [\App\Http\Controllers\Dashboard\KempuDashboardController::class, 'exportData'])->name('export');
    });

    // 6. API Edit Data Kempu (Dipanggil oleh Proxy Production / Digimon yang sudah terotorisasi)
    Route::prefix('edit-data')->name('edit_data.')->group(function () {
        Route::get('/{id}', [\App\Http\Controllers\Kempu\KempuEditDataController::class, 'show'])->name('show');
        Route::post('/{id}', [\App\Http\Controllers\Kempu\KempuEditDataController::class, 'update'])->name('update');
    });
    Route::prefix('edit-scan')->name('edit_scan.')->group(function () {
        Route::get('/{historyId}', [\App\Http\Controllers\Kempu\KempuEditDataController::class, 'showScan'])->name('show');
        Route::post('/{historyId}', [\App\Http\Controllers\Kempu\KempuEditDataController::class, 'updateScan'])->name('update');
    });
});

/*
|--------------------------------------------------------------------------
| Webhook Fonnte (Auto-Reply saat supir / user membalas WA)
|--------------------------------------------------------------------------
*/
Route::match(['get', 'post'], '/fonnte/webhook', [\App\Http\Controllers\Api\FonnteWebhookController::class, 'handleWebhook'])->name('api.fonnte.webhook');
