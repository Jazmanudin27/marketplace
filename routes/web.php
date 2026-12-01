<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterProductController;
use App\Http\Controllers\MarketplaceProductController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ReturnOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\FulfillmentController;
use App\Http\Controllers\ProfitController;
use App\Http\Controllers\OfflineSaleController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\FundTransferController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderPrintController;
use App\Http\Controllers\ShopeeController;
use App\Http\Controllers\TiktokController;
use App\Http\Controllers\LazadaController;
use App\Http\Controllers\Hrd\PayrollController;
use App\Http\Controllers\MarketplaceWalletController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Employee\EmployeeAuthController;
use App\Http\Controllers\Employee\EmployeeAttendanceController;
// Master
use App\Http\Controllers\Master\BrandController;
use App\Http\Controllers\Master\CategoryController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\DepartmentController;
use App\Http\Controllers\Master\InventoryItemController;
use App\Http\Controllers\Master\LaborServiceController;
// HRD
use App\Http\Controllers\Hrd\EmployeeController;
use App\Http\Controllers\Hrd\AttendanceController;
use App\Http\Controllers\Hrd\HolidayController;
use App\Http\Controllers\Hrd\OvertimeController;
use App\Http\Controllers\Hrd\CashAdvanceController;
use App\Http\Controllers\Hrd\AllowanceTypeController;
use App\Http\Controllers\Hrd\LatePenaltyRuleController;
use App\Http\Controllers\Hrd\LeaveRequestController;
// Inventory
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Inventory\StockOpnameController;
use App\Http\Controllers\Inventory\PurchaseOrderController;
use App\Http\Controllers\Inventory\StockSyncController;
use App\Http\Controllers\Inventory\ReceivePurchaseOrderController;
use App\Http\Controllers\Inventory\PurchaseReturnController;
use App\Http\Controllers\Inventory\GoodsReceiptController;
use App\Http\Controllers\Inventory\WarehouseMutationController;
use App\Http\Controllers\Inventory\SupplierPayableController;
use App\Http\Controllers\Inventory\SupplierConsignmentController;
// Marketplace
use App\Http\Controllers\Marketplace\StoreController;
// Settings
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Marketing\AdsController;
use App\Http\Controllers\Marketing\FlashSaleController;


// =========================================================================
// Employee Self-Service (Presensi Mandiri Karyawan)
// =========================================================================

// Guest: belum login sebagai karyawan
Route::prefix('employee')->name('employee.')->group(function () {
    Route::middleware('guest:employee')->group(function () {
        Route::get('/login', [EmployeeAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [EmployeeAuthController::class, 'login'])->name('login.post');
    });

    // Protected: sudah login sebagai karyawan
    Route::middleware('employee.auth')->group(function () {
        Route::post('/logout', [EmployeeAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [EmployeeAttendanceController::class, 'dashboard'])->name('dashboard');
        Route::post('/clock-in', [EmployeeAttendanceController::class, 'clockIn'])->name('clock-in');
        Route::post('/clock-out', [EmployeeAttendanceController::class, 'clockOut'])->name('clock-out');
        Route::post('/leaves', [EmployeeAttendanceController::class, 'storeLeave'])->name('leaves.store');
    });
});

// =========================================================================
// Domain Utama (Direct ke Halaman V2)
// =========================================================================
Route::get('/', function () {
    if (\Illuminate\Support\Facades\Auth::guard('employee')->check()) {
        return redirect()->route('employee.dashboard');
    }
    return redirect()->route('v2.dashboard');
})->name('home');

// =========================================================================
// Auth Routes (hanya untuk guest)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');

    // Dedicated Mobile Login Routes
    Route::get('/mobile/login', [LoginController::class, 'showMobileLogin'])->name('mobile.login');
    Route::post('/mobile/login', [LoginController::class, 'mobileLogin'])->name('mobile.login.post');
});

// =========================================================================
// Webhooks (Tanpa CSRF, harus dikecualikan di VerifyCsrfToken middleware)
// =========================================================================
Route::post('/api/webhooks/shopee', [WebhookController::class, 'shopee'])->name('webhooks.shopee');
Route::post('/api/webhooks/tiktok', [WebhookController::class, 'tiktok'])->name('webhooks.tiktok');
Route::post('/api/webhooks/tiktok-leads', [WebhookController::class, 'tiktokLeads'])->name('webhooks.tiktok_leads');
Route::get('/marketing/ads/catalog-feed/{tenant_id}', [\App\Http\Controllers\Marketing\AdsController::class, 'catalogFeed'])->name('marketing.ads.catalog_feed');






// =========================================================================
// Shopee OAuth Callback
// Shopee OAuth Callback — TIDAK memerlukan auth karena Shopee redirect langsung
// (user sudah login sebelum di-redirect, session masih aktif)
Route::get('/shopee/callback', [ShopeeController::class, 'callback'])->name('shopee.callback');

// =========================================================================
// TikTok OAuth Callback
// =========================================================================
Route::get('/tiktok/auth', [TiktokController::class, 'authorizeTiktok'])->name('tiktok.auth')->middleware('auth');
Route::get('/tiktok/callback', [TiktokController::class, 'callback'])->name('tiktok.callback');
Route::get('/callback/tiktok', [TiktokController::class, 'callback']);

// =========================================================================
// Lazada OAuth Callback
// =========================================================================
Route::get('/lazada/callback', [LazadaController::class, 'callback'])->name('lazada.callback');



// Kebijakan Privasi (Tanpa Login)
Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

// Ketentuan Layanan (Tanpa Login)
Route::get('/terms-of-service', function () {
    return view('terms-of-service');
})->name('terms-of-service');

// Public Mobile HP SPK Scan & PIN-protected Production Tracking (Tanpa Login Username/Password)
Route::get('/spk-scan/{spk}', [\App\Http\Controllers\Inventory\SpkController::class, 'mobileScan'])->name('spks.mobile_scan');
Route::post('/spk-scan/{spk}/verify-pin', [\App\Http\Controllers\Inventory\SpkController::class, 'verifyMobilePin'])->name('spks.mobile_verify_pin');
Route::post('/spk-scan/{spk}/update-tracking', [\App\Http\Controllers\Inventory\SpkController::class, 'updateMobileTracking'])->name('spks.mobile_update_tracking');

// Public Customer Production Tracking (Tanpa Login Username/Password)
Route::get('/track-spk/{spk}', [\App\Http\Controllers\Inventory\SpkController::class, 'customerTrack'])->name('spks.customer_track');

// Petunjuk Penghapusan Data (Tanpa Login)
Route::get('/data-deletion', function () {
    return view('data-deletion');
})->name('data-deletion');

// DEBUG — Verifikasi sign (hapus sebelum production!)
Route::get('/shopee/debug-sign', function () {
    $shopee = app(\App\Services\ShopeeService::class);
    return response()->json([
        'auth_partner' => $shopee->debugSign('/api/v2/shop/auth_partner'),
        'token_get' => $shopee->debugSign('/api/v2/auth/token/get'),
        'auth_url' => $shopee->getAuthorizationUrl(),
    ]);
})->middleware('auth');

// =========================================================================
// Routes yang memerlukan login
// =========================================================================
Route::middleware('auth')->group(function () {

 

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::post('/mobile/logout', [LoginController::class, 'mobileLogout'])->name('mobile.logout');

    // =========================================================================
    // V2 ADMIN TEMPLATE & DASHBOARD (Bootstrap 5 + jQuery + Blade)
    // =========================================================================
    Route::prefix('v2')->name('v2.')->group(function () {
        Route::get('/', [\App\Http\Controllers\V2\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [\App\Http\Controllers\V2\DashboardController::class, 'index']);
        Route::get('/produk', [\App\Http\Controllers\V2\ProdukController::class, 'index'])->name('produk.index');
        Route::get('/produk/create', [\App\Http\Controllers\V2\ProdukController::class, 'create'])->name('produk.create');
        Route::post('/produk', [\App\Http\Controllers\V2\ProdukController::class, 'store'])->name('produk.store');
        Route::post('/produk/auto-bundle', [\App\Http\Controllers\V2\ProdukController::class, 'storeAutoBundle'])->name('produk.auto_bundle');
        Route::post('/produk/bulk-delete', [\App\Http\Controllers\V2\ProdukController::class, 'bulkDelete'])->name('produk.bulk_delete');
        Route::post('/produk/bulk-set-po', [\App\Http\Controllers\V2\ProdukController::class, 'bulkSetPo'])->name('produk.bulk_set_po');
        Route::get('/produk/import-template', [\App\Http\Controllers\V2\ProdukController::class, 'downloadImportTemplate'])->name('produk.import_template');
        Route::post('/produk/import', [\App\Http\Controllers\V2\ProdukController::class, 'importProduct'])->name('produk.import');
        Route::get('/produk/print', [\App\Http\Controllers\V2\ProdukController::class, 'print'])->name('produk.print');
        Route::get('/produk/{id}', [\App\Http\Controllers\V2\ProdukController::class, 'show'])->name('produk.show');
        Route::get('/produk/{id}/edit', [\App\Http\Controllers\V2\ProdukController::class, 'edit'])->name('produk.edit');
        Route::put('/produk/{id}', [\App\Http\Controllers\V2\ProdukController::class, 'update'])->name('produk.update');
        Route::delete('/produk/{id}', [\App\Http\Controllers\V2\ProdukController::class, 'destroy'])->name('produk.destroy');

        // Kategori & Brand V2
        Route::get('/kategori-brand', [\App\Http\Controllers\V2\KategoriBrandController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [\App\Http\Controllers\V2\KategoriBrandController::class, 'storeCategory'])->name('kategori.store');
        Route::put('/kategori/{id}', [\App\Http\Controllers\V2\KategoriBrandController::class, 'updateCategory'])->name('kategori.update');
        Route::delete('/kategori/{id}', [\App\Http\Controllers\V2\KategoriBrandController::class, 'destroyCategory'])->name('kategori.destroy');

        Route::post('/brand', [\App\Http\Controllers\V2\KategoriBrandController::class, 'storeBrand'])->name('brand.store');
        Route::put('/brand/{id}', [\App\Http\Controllers\V2\KategoriBrandController::class, 'updateBrand'])->name('brand.update');
        Route::delete('/brand/{id}', [\App\Http\Controllers\V2\KategoriBrandController::class, 'destroyBrand'])->name('brand.destroy');

        // Data Barang V2
        Route::get('/barang', [\App\Http\Controllers\V2\BarangController::class, 'index'])->name('barang.index');
        Route::post('/barang', [\App\Http\Controllers\V2\BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/opname-template', [\App\Http\Controllers\V2\BarangController::class, 'downloadOpnameTemplate'])->name('barang.opname_template');
        Route::post('/barang/import-opname', [\App\Http\Controllers\V2\BarangController::class, 'importOpname'])->name('barang.import_opname');
        Route::get('/barang/{id}', [\App\Http\Controllers\V2\BarangController::class, 'show'])->name('barang.show');
        Route::put('/barang/{id}', [\App\Http\Controllers\V2\BarangController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{id}', [\App\Http\Controllers\V2\BarangController::class, 'destroy'])->name('barang.destroy');
        Route::post('/barang/{id}/adjust', [\App\Http\Controllers\V2\BarangController::class, 'adjust'])->name('barang.adjust');

        // Toko Terhubung & Tambah Toko V2
        Route::get('/toko', [\App\Http\Controllers\V2\TokoController::class, 'index'])->name('toko.index');
        Route::get('/toko/create', [\App\Http\Controllers\V2\TokoController::class, 'create'])->name('toko.create');
        Route::post('/toko', [\App\Http\Controllers\V2\TokoController::class, 'store'])->name('toko.store');
        Route::get('/toko/{id}/edit', [\App\Http\Controllers\V2\TokoController::class, 'edit'])->name('toko.edit');
        Route::put('/toko/{id}', [\App\Http\Controllers\V2\TokoController::class, 'update'])->name('toko.update');
        Route::delete('/toko/{id}', [\App\Http\Controllers\V2\TokoController::class, 'destroy'])->name('toko.destroy');

        // Produk Marketplace V2
        Route::get('/marketplace-produk', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'index'])->name('marketplace_produk.index');
        Route::get('/produk-marketplace', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'index']);
        Route::get('/marketplace-produk/print-report', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'printReport'])->name('marketplace_produk.print_report');
        Route::post('/marketplace-produk/{product}/promote', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'promote'])->name('marketplace_produk.promote');
        Route::post('/marketplace-produk/{product}/link', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'link'])->name('marketplace_produk.link');
        Route::post('/marketplace-produk/{product}/unlink', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'unlink'])->name('marketplace_produk.unlink');
        Route::put('/marketplace-produk/{product}/update-settings', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'updateSettings'])->name('marketplace_produk.update_settings');
        Route::post('/marketplace-produk/auto-link', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'autoLink'])->name('marketplace_produk.auto_link');
        Route::post('/marketplace-produk/bulk-promote', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'bulkPromote'])->name('marketplace_produk.bulk_promote');
        Route::delete('/marketplace-produk/{product}', [\App\Http\Controllers\V2\MarketplaceProdukController::class, 'destroy'])->name('marketplace_produk.destroy');

        // Pesanan Masuk V2
        Route::get('/pesanan', [\App\Http\Controllers\V2\PesananController::class, 'index'])->name('pesanan.index');

        // Penjualan Offline (POS Store) V2
        Route::get('/penjualan-offline/search-products', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'searchProducts'])->name('penjualan_offline.search_products');
        Route::get('/penjualan-offline', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'index'])->name('penjualan_offline.index');
        Route::get('/penjualan-offline/create', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'create'])->name('penjualan_offline.create');
        Route::post('/penjualan-offline', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'store'])->name('penjualan_offline.store');
        Route::get('/penjualan-offline/{id}', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'show'])->name('penjualan_offline.show');
        Route::get('/penjualan-offline/{id}/edit', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'edit'])->name('penjualan_offline.edit');
        Route::put('/penjualan-offline/{id}', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'update'])->name('penjualan_offline.update');
        Route::post('/penjualan-offline/{id}/cancel', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'cancel'])->name('penjualan_offline.cancel');
        Route::post('/penjualan-offline/{id}/scan-kemas', [\App\Http\Controllers\V2\PenjualanOfflineController::class, 'updateScanKemas'])->name('penjualan_offline.scan_kemas');

        // Pesanan Dropship / Lazada (Menu Marketing V2)
        Route::prefix('dropship')->name('dropship.')->group(function () {
            Route::get('/', [\App\Http\Controllers\V2\DropshipOrderController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\V2\DropshipOrderController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\V2\DropshipOrderController::class, 'store'])->name('store');
            Route::get('/search-products', [\App\Http\Controllers\V2\DropshipOrderController::class, 'searchProducts'])->name('search_products');
            Route::get('/{id}', [\App\Http\Controllers\V2\DropshipOrderController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [\App\Http\Controllers\V2\DropshipOrderController::class, 'edit'])->name('edit');
            Route::put('/{id}', [\App\Http\Controllers\V2\DropshipOrderController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\V2\DropshipOrderController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/payment', [\App\Http\Controllers\V2\DropshipOrderController::class, 'storePayment'])->name('payment.store');
            Route::delete('/{id}/payment/{paymentId}', [\App\Http\Controllers\V2\DropshipOrderController::class, 'destroyPayment'])->name('payment.destroy');
        });

        // Pesanan Retur V2
        Route::get('/retur/scan', [\App\Http\Controllers\V2\ReturController::class, 'scanIndex'])->name('retur.scan');
        Route::get('/retur/scan/lookup', [\App\Http\Controllers\V2\ReturController::class, 'scanLookup'])->name('retur.scan_lookup');
        Route::post('/retur/scan/process', [\App\Http\Controllers\V2\ReturController::class, 'scanProcess'])->name('retur.scan_process');
        Route::post('/retur/scan/create-manual', [\App\Http\Controllers\V2\ReturController::class, 'scanCreateManual'])->name('retur.scan_create_manual');
        Route::get('/retur', [\App\Http\Controllers\V2\ReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/export', [\App\Http\Controllers\V2\ReturController::class, 'export'])->name('retur.export');
        Route::post('/retur/sync', [\App\Http\Controllers\V2\ReturController::class, 'sync'])->name('retur.sync');
        Route::post('/retur/{returnOrder}/restock', [\App\Http\Controllers\V2\ReturController::class, 'restock'])->name('retur.restock');
        Route::post('/retur/{returnOrder}/replacement', [\App\Http\Controllers\V2\ReturController::class, 'createReplacementOrder'])->name('retur.replacement');

        // Mutasi Keuangan V2
        Route::get('/mutasi-keuangan', [\App\Http\Controllers\V2\MutasiKeuanganController::class, 'index'])->name('mutasi_keuangan.index');
        Route::get('/mutasi-keuangan/export', [\App\Http\Controllers\V2\MutasiKeuanganController::class, 'export'])->name('mutasi_keuangan.export');
        Route::get('/mutasi-keuangan/print', [\App\Http\Controllers\V2\MutasiKeuanganController::class, 'print'])->name('mutasi_keuangan.print');

        // Saldo Marketplace V2
        Route::get('/saldo-marketplace', [\App\Http\Controllers\V2\SaldoMarketplaceController::class, 'index'])->name('saldo_marketplace.index');
        Route::get('/saldo-marketplace/{store}/mutasi', [\App\Http\Controllers\V2\SaldoMarketplaceController::class, 'mutasi'])->name('saldo_marketplace.mutasi');
        Route::get('/saldo-marketplace/{store}/pending', [\App\Http\Controllers\V2\SaldoMarketplaceController::class, 'pending'])->name('saldo_marketplace.pending');
        Route::get('/saldo-marketplace/{store}/sync', [\App\Http\Controllers\V2\SaldoMarketplaceController::class, 'sync'])->name('saldo_marketplace.sync');

        // Laba Rugi V2
        Route::get('/laba-rugi', [\App\Http\Controllers\V2\LabaRugiController::class, 'index'])->name('laba_rugi.index');

        // Barang Masuk (Penerimaan Barang) V2
        Route::get('/barang-masuk', [\App\Http\Controllers\V2\BarangMasukController::class, 'index'])->name('barang_masuk.index');
        Route::get('/barang-masuk/create', [\App\Http\Controllers\V2\BarangMasukController::class, 'create'])->name('barang_masuk.create');
        Route::post('/barang-masuk', [\App\Http\Controllers\V2\BarangMasukController::class, 'store'])->name('barang_masuk.store');
        Route::get('/barang-masuk/{goodsReceipt}', [\App\Http\Controllers\V2\BarangMasukController::class, 'show'])->name('barang_masuk.show');
        Route::post('/barang-masuk/{goodsReceipt}/approve', [\App\Http\Controllers\V2\BarangMasukController::class, 'approve'])->name('barang_masuk.approve');
        Route::delete('/barang-masuk/{goodsReceipt}', [\App\Http\Controllers\V2\BarangMasukController::class, 'destroy'])->name('barang_masuk.destroy');

        // Barang Keluar (Pengeluaran Barang) V2
        Route::get('/barang-keluar', [\App\Http\Controllers\V2\BarangKeluarController::class, 'index'])->name('barang_keluar.index');
        Route::get('/barang-keluar/create', [\App\Http\Controllers\V2\BarangKeluarController::class, 'create'])->name('barang_keluar.create');
        Route::post('/barang-keluar', [\App\Http\Controllers\V2\BarangKeluarController::class, 'store'])->name('barang_keluar.store');
        Route::get('/barang-keluar/{warehouseMutation}', [\App\Http\Controllers\V2\BarangKeluarController::class, 'show'])->name('barang_keluar.show');
        Route::delete('/barang-keluar/{warehouseMutation}', [\App\Http\Controllers\V2\BarangKeluarController::class, 'destroy'])->name('barang_keluar.destroy');

        // Stock Opname V2
        Route::get('/stock-opname', [\App\Http\Controllers\V2\StockOpnameController::class, 'index'])->name('stock_opname.index');
        Route::get('/stock-opname/create', [\App\Http\Controllers\V2\StockOpnameController::class, 'create'])->name('stock_opname.create');
        Route::post('/stock-opname', [\App\Http\Controllers\V2\StockOpnameController::class, 'store'])->name('stock_opname.store');
        Route::get('/stock-opname/import-template', [\App\Http\Controllers\V2\StockOpnameController::class, 'downloadImportTemplate'])->name('stock_opname.import_template');
        Route::post('/stock-opname/import', [\App\Http\Controllers\V2\StockOpnameController::class, 'importOpname'])->name('stock_opname.import');

        // Gudang Jadi (Mutasi Stok Produk Jadi) V2
        Route::get('/gudang-jadi', [\App\Http\Controllers\V2\GudangJadiController::class, 'index'])->name('gudang_jadi.index');
        Route::get('/gudang-jadi/masuk', [\App\Http\Controllers\V2\GudangJadiController::class, 'masuk'])->name('gudang_jadi.masuk');
        Route::get('/gudang-jadi/keluar', [\App\Http\Controllers\V2\GudangJadiController::class, 'keluar'])->name('gudang_jadi.keluar');
        Route::get('/gudang-jadi/create', [\App\Http\Controllers\V2\GudangJadiController::class, 'create'])->name('gudang_jadi.create');
        Route::post('/gudang-jadi', [\App\Http\Controllers\V2\GudangJadiController::class, 'store'])->name('gudang_jadi.store');
        Route::get('/gudang-jadi/search-products', [\App\Http\Controllers\V2\GudangJadiController::class, 'searchProducts'])->name('gudang_jadi.search_products');

        // Scanner Gudang V2 (Pick & Pack Barcode Scanner)
        Route::get('/scanner-gudang', [\App\Http\Controllers\V2\ScannerGudangController::class, 'index'])->name('scanner_gudang.index');
        Route::get('/scanner-gudang/order/{identifier}', [\App\Http\Controllers\V2\ScannerGudangController::class, 'getOrderDetails'])->name('scanner_gudang.order_details')->where('identifier', '.*');
        Route::post('/scanner-gudang/order/{order}/complete', [\App\Http\Controllers\V2\ScannerGudangController::class, 'completePack'])->name('scanner_gudang.complete_pack');
        Route::get('/scanner-gudang/products/search', [\App\Http\Controllers\V2\ScannerGudangController::class, 'searchProducts'])->name('scanner_gudang.products_search');
        Route::get('/scanner-gudang/resolve-barcode', [\App\Http\Controllers\V2\ScannerGudangController::class, 'resolveBarcode'])->name('scanner_gudang.resolve_barcode');
        Route::post('/scanner-gudang/order-item/{itemId}/substitute', [\App\Http\Controllers\V2\ScannerGudangController::class, 'substituteItem'])->name('scanner_gudang.item_substitute');

        // SPK Produksi V2
        Route::get('/spk', [\App\Http\Controllers\V2\SpkController::class, 'index'])->name('spk.index');
        Route::get('/spk/create', [\App\Http\Controllers\V2\SpkController::class, 'create'])->name('spk.create');
        Route::post('/spk', [\App\Http\Controllers\V2\SpkController::class, 'store'])->name('spk.store');
        Route::get('/spk/scan-karung', [\App\Http\Controllers\V2\SpkController::class, 'scanKarungPage'])->name('spk.scan_karung');
        Route::post('/spk/scan-karung', [\App\Http\Controllers\V2\SpkController::class, 'processScanKarung'])->name('spk.process_scan_karung');
        Route::get('/spk/payments', [\App\Http\Controllers\V2\SpkController::class, 'paymentsIndex'])->name('spk.payments');
        Route::get('/spk/{spk}', [\App\Http\Controllers\V2\SpkController::class, 'show'])->name('spk.show');
        Route::put('/spk/{spk}', [\App\Http\Controllers\V2\SpkController::class, 'update'])->name('spk.update');
        Route::post('/spk/{spk}/batal', [\App\Http\Controllers\V2\SpkController::class, 'batal'])->name('spk.batal');
        Route::delete('/spk/{spk}', [\App\Http\Controllers\V2\SpkController::class, 'destroy'])->name('spk.destroy');
        Route::get('/spk/{spk}/scan-pickup', [\App\Http\Controllers\V2\SpkController::class, 'scanPickupPage'])->name('spk.scan_pickup');
        Route::post('/spk/{spk}/scan-pickup', [\App\Http\Controllers\V2\SpkController::class, 'processScanPickup'])->name('spk.process_scan_pickup');
        Route::get('/spk/{spk}/print-labels', [\App\Http\Controllers\V2\SpkController::class, 'printItemLabels'])->name('spk.print_labels');

        // Laporan Penjualan V2
        Route::get('/laporan', [\App\Http\Controllers\V2\LaporanPenjualanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan-penjualan', [\App\Http\Controllers\V2\LaporanPenjualanController::class, 'index']);
        Route::get('/laporan/released-sales/print', [\App\Http\Controllers\V2\LaporanPenjualanController::class, 'printReleasedSalesReport'])->name('laporan.released_sales.print');
        Route::get('/laporan/released-sales/export', [\App\Http\Controllers\V2\LaporanPenjualanController::class, 'exportReleasedSalesReport'])->name('laporan.released_sales.export');
        Route::get('/laporan/sales/print', [\App\Http\Controllers\V2\LaporanPenjualanController::class, 'printSalesReport'])->name('laporan.sales.print');
        Route::get('/laporan/sales/export', [\App\Http\Controllers\V2\LaporanPenjualanController::class, 'exportSalesReport'])->name('laporan.sales.export');

        // Laporan Gudang Jadi V2
        Route::get('/gudang-jadi/laporan', [\App\Http\Controllers\V2\LaporanGudangController::class, 'index'])->name('laporan_gudang.index');
        Route::get('/gudang-jadi/laporan/search-products', [\App\Http\Controllers\V2\LaporanGudangController::class, 'searchProducts'])->name('laporan_gudang.search_products');
        Route::get('/laporan-gudang', [\App\Http\Controllers\V2\LaporanGudangController::class, 'index']);

        // Laporan Stok Barang (Gudang & Marketplace) V2
        Route::get('/reports/stock', [\App\Http\Controllers\V2\LaporanStokController::class, 'index'])->name('reports.stock');
        Route::get('/reports/stock/print', [\App\Http\Controllers\V2\LaporanStokController::class, 'print'])->name('reports.stock.print');
        Route::get('/reports/stock/export', [\App\Http\Controllers\V2\LaporanStokController::class, 'export'])->name('reports.stock.export');
        Route::post('/reports/stock/{product}/sync', [\App\Http\Controllers\V2\LaporanStokController::class, 'syncStock'])->name('reports.stock.sync');
        Route::post('/reports/stock/sync-batch', [\App\Http\Controllers\V2\LaporanStokController::class, 'syncBatch'])->name('reports.stock.sync_batch');

        Route::get('/laporan-stok', [\App\Http\Controllers\V2\LaporanStokController::class, 'index'])->name('laporan_stok.index');
        Route::get('/laporan-stok/print', [\App\Http\Controllers\V2\LaporanStokController::class, 'print'])->name('laporan_stok.print');
        Route::get('/laporan-stok/export', [\App\Http\Controllers\V2\LaporanStokController::class, 'export'])->name('laporan_stok.export');
        Route::post('/laporan-stok/{product}/sync', [\App\Http\Controllers\V2\LaporanStokController::class, 'syncStock'])->name('laporan_stok.sync');
        Route::post('/laporan-stok/sync-batch', [\App\Http\Controllers\V2\LaporanStokController::class, 'syncBatch'])->name('laporan_stok.sync_batch');

        // Titipan Barang (Supplier Consignment) V2
        Route::prefix('titipan-barang')->name('titipan_barang.')->group(function () {
            Route::get('/', [\App\Http\Controllers\V2\TitipanBarangController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\V2\TitipanBarangController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\V2\TitipanBarangController::class, 'store'])->name('store');
            Route::get('/search-products', [\App\Http\Controllers\V2\TitipanBarangController::class, 'searchProducts'])->name('search_products');
            Route::get('/stock-card', [\App\Http\Controllers\V2\TitipanBarangController::class, 'stockCard'])->name('stock_card');
            Route::get('/stock-card/print', [\App\Http\Controllers\V2\TitipanBarangController::class, 'printStockCard'])->name('stock_card.print');

            // Settlement / Setoran Supplier
            Route::get('/settlement', [\App\Http\Controllers\V2\TitipanBarangController::class, 'indexSettlement'])->name('settlement.index');
            Route::get('/settlement/create', [\App\Http\Controllers\V2\TitipanBarangController::class, 'createSettlement'])->name('settlement.create');
            Route::post('/settlement', [\App\Http\Controllers\V2\TitipanBarangController::class, 'storeSettlement'])->name('settlement.store');
            Route::get('/settlement/{settlement}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'showSettlement'])->name('settlement.show');
            Route::get('/settlement/{settlement}/edit', [\App\Http\Controllers\V2\TitipanBarangController::class, 'editSettlement'])->name('settlement.edit');
            Route::put('/settlement/{settlement}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'updateSettlement'])->name('settlement.update');
            Route::delete('/settlement/{settlement}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'destroySettlement'])->name('settlement.destroy');

            // Stok Opname Titipan Barang (Consignment Opname / Stock Adjustment) CRUD
            Route::prefix('opname')->name('opname.')->group(function () {
                Route::get('/', [\App\Http\Controllers\V2\TitipanBarangController::class, 'indexDeductions'])->name('index');
                Route::get('/create', [\App\Http\Controllers\V2\TitipanBarangController::class, 'createDeduction'])->name('create');
                Route::post('/', [\App\Http\Controllers\V2\TitipanBarangController::class, 'storeDeduction'])->name('store');
                Route::get('/search-orders', [\App\Http\Controllers\V2\TitipanBarangController::class, 'searchOrders'])->name('search_orders');
                Route::get('/consignment-items', [\App\Http\Controllers\V2\TitipanBarangController::class, 'getConsignmentItems'])->name('consignment_items');
                Route::get('/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'showDeduction'])->name('show');
                Route::get('/{deduction}/edit', [\App\Http\Controllers\V2\TitipanBarangController::class, 'editDeduction'])->name('edit');
                Route::put('/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'updateDeduction'])->name('update');
                Route::delete('/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'destroyDeduction'])->name('destroy');
            });

            // Pengeluaran Stok Titipan (Consignment Deduction) CRUD - Backward Compatibility
            Route::prefix('pengeluaran')->name('deductions.')->group(function () {
                Route::get('/', [\App\Http\Controllers\V2\TitipanBarangController::class, 'indexDeductions'])->name('index');
                Route::get('/create', [\App\Http\Controllers\V2\TitipanBarangController::class, 'createDeduction'])->name('create');
                Route::post('/', [\App\Http\Controllers\V2\TitipanBarangController::class, 'storeDeduction'])->name('store');
                Route::get('/search-orders', [\App\Http\Controllers\V2\TitipanBarangController::class, 'searchOrders'])->name('search_orders');
                Route::get('/consignment-items', [\App\Http\Controllers\V2\TitipanBarangController::class, 'getConsignmentItems'])->name('consignment_items');
                Route::get('/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'showDeduction'])->name('show');
                Route::get('/{deduction}/edit', [\App\Http\Controllers\V2\TitipanBarangController::class, 'editDeduction'])->name('edit');
                Route::put('/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'updateDeduction'])->name('update');
                Route::delete('/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'destroyDeduction'])->name('destroy');
            });

            // Consignment Header CRUD & Label Printing
            Route::get('/{consignment}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'show'])->name('show');
            Route::get('/{consignment}/edit', [\App\Http\Controllers\V2\TitipanBarangController::class, 'edit'])->name('edit');
            Route::put('/{consignment}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'update'])->name('update');
            Route::delete('/{consignment}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'destroy'])->name('destroy');
            Route::get('/{consignment}/print-labels', [\App\Http\Controllers\V2\TitipanBarangController::class, 'printItemLabels'])->name('print_labels');
            Route::post('/{consignment}/approve', [\App\Http\Controllers\V2\TitipanBarangController::class, 'approve'])->name('approve');
        });

        // Data Master Supplier V2
        Route::get('/supplier', [\App\Http\Controllers\V2\SupplierController::class, 'index'])->name('supplier.index');
        Route::post('/supplier', [\App\Http\Controllers\V2\SupplierController::class, 'store'])->name('supplier.store');
        Route::put('/supplier/{id}', [\App\Http\Controllers\V2\SupplierController::class, 'update'])->name('supplier.update');
        Route::delete('/supplier/{id}', [\App\Http\Controllers\V2\SupplierController::class, 'destroy'])->name('supplier.destroy');

        // Pengguna Sistem (User Management) V2
        Route::get('/users/{user}/permissions', [\App\Http\Controllers\V2\UserController::class, 'editPermissions'])->name('users.permissions.edit');
        Route::put('/users/{user}/permissions', [\App\Http\Controllers\V2\UserController::class, 'updatePermissions'])->name('users.permissions.update');
        Route::post('/users/{user}/impersonate', [\App\Http\Controllers\V2\UserController::class, 'impersonate'])->name('users.impersonate');
        Route::resource('/users', \App\Http\Controllers\V2\UserController::class)->except(['create', 'show', 'edit']);
        Route::get('/pengguna', [\App\Http\Controllers\V2\UserController::class, 'index'])->name('pengguna.index');

        // Target & Komisi Penjualan V2
        Route::prefix('target-komisi')->name('target_komisi.')->group(function () {
            Route::get('/', [\App\Http\Controllers\V2\TargetKomisiController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\V2\TargetKomisiController::class, 'store'])->name('store');
            Route::post('/exclude-products', [\App\Http\Controllers\V2\TargetKomisiController::class, 'updateExcludedProducts'])->name('exclude_products');
            Route::put('/{marketingTeam}', [\App\Http\Controllers\V2\TargetKomisiController::class, 'update'])->name('update');
            Route::delete('/{marketingTeam}', [\App\Http\Controllers\V2\TargetKomisiController::class, 'destroy'])->name('destroy');
            Route::post('/{marketingTeam}/toggle-status', [\App\Http\Controllers\V2\TargetKomisiController::class, 'toggleStatus'])->name('toggle_status');
            Route::get('/{marketingTeam}/transactions', [\App\Http\Controllers\V2\TargetKomisiController::class, 'transactions'])->name('transactions');
        });
    });

    // =========================================================================
    // Master Data & Pengaturan Hak Akses
    // =========================================================================

    // Departments
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

    // Inventory Items (Master Barang)
    Route::resource('inventory-items', InventoryItemController::class)->names([
        'index' => 'inventory_items.index',
        'create' => 'inventory_items.create',
        'store' => 'inventory_items.store',
        'show' => 'inventory_items.show',
        'edit' => 'inventory_items.edit',
        'update' => 'inventory_items.update',
        'destroy' => 'inventory_items.destroy',
    ]);
    Route::post('inventory-items/{inventory_item}/adjust', [InventoryItemController::class, 'adjust'])->name('inventory_items.adjust');

    // Categories
    Route::middleware('permission:manage-categories')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    // Brands
    Route::middleware('permission:manage-brands')->group(function () {
        Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
        Route::get('/brands/create', [BrandController::class, 'create'])->name('brands.create');
        Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
        Route::get('/brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
        Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
    });

    // Suppliers
    Route::middleware('permission:manage-suppliers')->group(function () {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
    });

    // Customers
    Route::middleware('permission:manage-customers')->group(function () {
        Route::resource('customers', CustomerController::class);
        Route::post('customers/{customer}/topup', [CustomerController::class, 'topup'])->name('customers.topup');
        Route::post('customers/{customer}/pay-receivable', [CustomerController::class, 'payReceivable'])->name('customers.pay_receivable');
    });

    // Master Bank Accounts & Kas
    Route::resource('bank-accounts', \App\Http\Controllers\Master\BankAccountController::class)->except(['create', 'show', 'edit']);
    Route::post('bank-accounts/{bankAccount}/toggle', [\App\Http\Controllers\Master\BankAccountController::class, 'toggleStatus'])->name('bank-accounts.toggle');

    // Master Kategori Keuangan (Pengeluaran & Pemasukan)
    Route::resource('finance-categories', \App\Http\Controllers\Master\FinanceCategoryController::class)->except(['create', 'show', 'edit']);
    Route::post('finance-categories/{financeCategory}/toggle', [\App\Http\Controllers\Master\FinanceCategoryController::class, 'toggleStatus'])->name('finance-categories.toggle');

    // Employees & Production Masters
    Route::middleware('permission:manage-employees')->group(function () {
        Route::resource('tailors', \App\Http\Controllers\Inventory\TailorController::class);
        Route::resource('production-statuses', \App\Http\Controllers\Master\ProductionStatusController::class);
        Route::resource('production-stages', \App\Http\Controllers\Master\MasterProductionStageController::class);
        Route::resource('employees', EmployeeController::class)->except(['show']);
        Route::resource('labor_services', LaborServiceController::class);
        Route::put('employees/{employee}/salary', [EmployeeController::class, 'updateSalary'])->name('employees.salary.update');
        Route::put('employees/{employee}/credentials', [EmployeeController::class, 'updateCredentials'])->name('employees.credentials.update');

        // Kepegawaian & HRD
        Route::prefix('hr')->name('hr.')->group(function () {
            // Attendance
            Route::middleware('permission:view-attendance')->group(function () {
                Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
                Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
            });

            Route::post('attendance/corrections', [AttendanceController::class, 'storeCorrection'])
                ->name('attendance.corrections.store')
                ->middleware('permission:propose-attendance-correction');

            Route::post('attendance/corrections/{correction}/approve', [AttendanceController::class, 'approveCorrection'])
                ->name('attendance.corrections.approve')
                ->middleware('permission:approve-attendance-correction');

            Route::post('attendance/corrections/{correction}/reject', [AttendanceController::class, 'rejectCorrection'])
                ->name('attendance.corrections.reject')
                ->middleware('permission:approve-attendance-correction');

            Route::middleware('permission:propose-attendance-correction')->group(function () {
                Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
                Route::put('attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
                Route::delete('attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');
            });

            // Holidays
            Route::resource('holidays', HolidayController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('holidays/{holiday}/employees', [HolidayController::class, 'updateEmployees'])->name('holidays.employees.update');

            // Overtime
            Route::resource('overtime', OvertimeController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('overtime/{overtime}/approve', [OvertimeController::class, 'approve'])->name('overtime.approve');
            Route::post('overtime/{overtime}/reject', [OvertimeController::class, 'reject'])->name('overtime.reject');

            // Cash Advance (Kasbon)
            Route::resource('cash-advances', CashAdvanceController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('cash-advances/{cashAdvance}/approve', [CashAdvanceController::class, 'approve'])->name('cash-advances.approve');
            Route::post('cash-advances/{cashAdvance}/reject', [CashAdvanceController::class, 'reject'])->name('cash-advances.reject');

            // Allowance Types (Master Tunjangan)
            Route::resource('allowance-types', AllowanceTypeController::class)->except(['create', 'show', 'edit']);

            // Late Penalties (Denda Keterlambatan)
            Route::resource('late-penalties', LatePenaltyRuleController::class)->except(['create', 'show', 'edit']);

            // Leave Requests (Pengajuan Izin, Cuti, Sakit)
            Route::resource('leaves', LeaveRequestController::class)->except(['create', 'show', 'edit']);
            Route::post('leaves/{leave}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
            Route::post('leaves/{leave}/reject', [LeaveRequestController::class, 'reject'])->name('leaves.reject');

            // Payroll
            Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
            Route::post('payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
            Route::get('payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
            Route::put('payroll/{payroll}', [PayrollController::class, 'update'])->name('payroll.update');
            Route::post('payroll/{payroll}/pay', [PayrollController::class, 'pay'])->name('payroll.pay');
            Route::delete('payroll/{payroll}', [PayrollController::class, 'destroy'])->name('payroll.destroy');
        });
    });

    // Users & Roles (Hak Akses) & Simulasi User
        Route::get('users', fn() => redirect()->route('v2.users.index'))->name('users.index');
        Route::get('users/{user}/permissions', fn($user) => redirect()->route('v2.users.permissions.edit', $user))->name('users.permissions.edit');
        Route::put('users/{user}/permissions', [\App\Http\Controllers\V2\UserController::class, 'updatePermissions'])->name('users.permissions.update');
        Route::post('users/{user}/impersonate', [\App\Http\Controllers\V2\UserController::class, 'impersonate'])->name('impersonate');
        Route::resource('users', \App\Http\Controllers\V2\UserController::class)->except(['create', 'show', 'edit', 'index']);
        Route::resource('roles', RoleController::class)->except(['create', 'show', 'edit']);

    Route::post('impersonate-leave', [UserController::class, 'leaveImpersonate'])->name('impersonate.leave');
    Route::get('impersonate-leave', [UserController::class, 'leaveImpersonate'])->name('impersonate.leave.get');

    // Pengaturan Perusahaan (Tenant Settings)
    Route::middleware('permission:settings.tenant.edit')->group(function () {
        Route::get('/settings/tenant', [\App\Http\Controllers\Settings\TenantSettingsController::class, 'edit'])->name('settings.tenant.edit');
        Route::put('/settings/tenant', [\App\Http\Controllers\Settings\TenantSettingsController::class, 'update'])->name('settings.tenant.update');
    });

    // Vouchers (Voucher POS)
    Route::middleware('permission:vouchers.index')->group(function () {
        Route::get('/vouchers', [\App\Http\Controllers\VoucherController::class, 'index'])->name('vouchers.index');
    });
    Route::middleware('permission:vouchers.create')->group(function () {
        Route::get('/vouchers/create', [\App\Http\Controllers\VoucherController::class, 'create'])->name('vouchers.create');
        Route::post('/vouchers', [\App\Http\Controllers\VoucherController::class, 'store'])->name('vouchers.store');
    });
    Route::middleware('permission:vouchers.edit')->group(function () {
        Route::get('/vouchers/{voucher}/edit', [\App\Http\Controllers\VoucherController::class, 'edit'])->name('vouchers.edit');
        Route::put('/vouchers/{voucher}', [\App\Http\Controllers\VoucherController::class, 'update'])->name('vouchers.update');
        Route::post('/vouchers/{voucher}/sync-shopee', [\App\Http\Controllers\VoucherController::class, 'syncToShopee'])->name('vouchers.sync_shopee');
        Route::post('/vouchers/{voucher}/end-shopee', [\App\Http\Controllers\VoucherController::class, 'endOnShopee'])->name('vouchers.end_shopee');
    });
    Route::middleware('permission:vouchers.destroy')->group(function () {
        Route::delete('/vouchers/{voucher}', [\App\Http\Controllers\VoucherController::class, 'destroy'])->name('vouchers.destroy');
    });



    // Stores (Toko)
    Route::middleware('permission:manage-stores')->group(function () {
        Route::get('/stores/create', [StoreController::class, 'create'])->name('stores.create');
        Route::post('/stores', [StoreController::class, 'store'])->name('stores.store');
        Route::get('/stores/{store}/edit', [StoreController::class, 'edit'])->name('stores.edit');
        Route::put('/stores/{store}', [StoreController::class, 'update'])->name('stores.update');
        Route::delete('/stores/{store}', [StoreController::class, 'destroy'])->name('stores.destroy');
        Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
        Route::get('/shopee/auth', [ShopeeController::class, 'authorize'])->name('shopee.authorize');
        Route::post('/shopee/{store}/sync-products', [ShopeeController::class, 'syncProducts'])->name('shopee.sync_products');
        Route::post('/shopee/{store}/sync-orders', [ShopeeController::class, 'syncOrders'])->name('shopee.sync_orders');

        // TikTok Shop sync routes (via controller)
        Route::post('/tiktok/{store}/sync-orders', [TiktokController::class, 'syncOrders'])->name('tiktok.sync_orders');
        Route::post('/tiktok/{store}/sync-products', [TiktokController::class, 'syncProducts'])->name('tiktok.sync_products');

        // Tokopedia → Menggunakan TikTok Shop OAuth (platform sudah merger)
        // 'tokopedia.connect' di-redirect ke TikTok Auth dengan channel=tokopedia
        Route::get('/tokopedia/connect', fn() => redirect()->route('tiktok.auth', ['channel' => 'tokopedia']))
            ->name('tokopedia.connect');
        Route::post('/tokopedia/{store}/sync-products', [TiktokController::class, 'syncProducts'])->name('tokopedia.sync_products');
        Route::post('/tokopedia/{store}/sync-orders', [TiktokController::class, 'syncOrders'])->name('tokopedia.sync_orders');

        // Lazada
        Route::get('/lazada/auth', [LazadaController::class, 'authorizeLazada'])->name('lazada.authorize');
        Route::post('/lazada/{store}/sync-products', [LazadaController::class, 'syncProducts'])->name('lazada.sync_products');
        Route::post('/lazada/{store}/sync-orders', [LazadaController::class, 'syncOrders'])->name('lazada.sync_orders');
    });



    // =========================================================================
    // Produk & Inventory (Warehouse & Admin)
    // =========================================================================

    // Master Produk & Mapping Marketplace
    Route::middleware('permission:manage-products')->group(function () {
        Route::get('/products', [MasterProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [MasterProductController::class, 'create'])->name('products.create');
        Route::post('/products', [MasterProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [MasterProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [MasterProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [MasterProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/products/{product}/publish', [MasterProductController::class, 'publish'])->name('products.publish');
        Route::post('/products/{product}/publish', [MasterProductController::class, 'storePublish'])->name('products.publish.store');
        Route::get('/products/bulk-publish', [MasterProductController::class, 'bulkPublish'])->name('products.bulk_publish');
        Route::post('/products/bulk-publish', [MasterProductController::class, 'storeBulkPublish'])->name('products.bulk_publish.store');
        Route::post('/products/bulk-delete', [MasterProductController::class, 'bulkDelete'])->name('products.bulk_delete');

        Route::get('/products/download-price-template', [MasterProductController::class, 'downloadPriceTemplate'])->name('products.download_price_template');
        Route::post('/products/import-prices', [MasterProductController::class, 'importPrices'])->name('products.import_prices');
        Route::post('/products/auto-bundle', [MasterProductController::class, 'autoBundle'])->name('products.auto_bundle');
        Route::post('/products/{product}/recipe', [MasterProductController::class, 'saveRecipe'])->name('products.save_recipe');
        Route::post('/products/{product}/quick-po', [MasterProductController::class, 'quickUpdatePo'])->name('products.quick_po');
        Route::get('/product_recipes/bulk', [\App\Http\Controllers\Production\ProductRecipeController::class, 'bulkEdit'])
            ->name('product_recipes.bulk');
        Route::post('/api/product-recipes/bulk-save', [\App\Http\Controllers\Production\ProductRecipeController::class, 'bulkSaveAjax'])
            ->name('product_recipes.bulk_save');
        Route::post('/product_recipes/bulk-copy', [\App\Http\Controllers\Production\ProductRecipeController::class, 'bulkCopy'])
            ->name('product_recipes.bulk_copy');
        Route::post('/product_recipes/sync-hpp-bulk', [\App\Http\Controllers\Production\ProductRecipeController::class, 'syncHppBulk'])
            ->name('product_recipes.sync_hpp_bulk');
        Route::resource('product_recipes', \App\Http\Controllers\Production\ProductRecipeController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::get('/product_recipes/print-report', [\App\Http\Controllers\Production\ProductRecipeController::class, 'printReport'])
            ->name('product_recipes.print_report');
        Route::get('/product_recipes/{id}/print', [\App\Http\Controllers\Production\ProductRecipeController::class, 'print'])
            ->name('product_recipes.print');
        Route::get('/product_recipes/export', [\App\Http\Controllers\Production\ProductRecipeController::class, 'export'])
            ->name('product_recipes.export');
        Route::get('/api/product-recipes/{productId}/json', [\App\Http\Controllers\Production\ProductRecipeController::class, 'getRecipeJson'])
            ->name('product_recipes.json');
        Route::get('/api/shopee/categories', [MasterProductController::class, 'shopeeCategories'])->name('shopee.categories');
        Route::get('/api/shopee/size-charts', [MasterProductController::class, 'shopeeSizeCharts'])->name('shopee.size_charts');
        Route::get('/api/tiktok/categories', [MasterProductController::class, 'tiktokCategories'])->name('tiktok.categories');
        Route::post('/products/publish/retry/{log}', [MasterProductController::class, 'retryPublish'])->name('products.publish.retry');
        Route::post('/products/mappings/brand', [MasterProductController::class, 'storeBrandMapping'])->name('products.mappings.brand.store');
        Route::delete('/products/mappings/category/{mapping}', [MasterProductController::class, 'destroyCategoryMapping'])->name('products.mappings.category.destroy');
        Route::delete('/products/mappings/brand/{mapping}', [MasterProductController::class, 'destroyBrandMapping'])->name('products.mappings.brand.destroy');

        Route::get('/marketplace-products/print-report', [MarketplaceProductController::class, 'printReport'])->name('marketplace_products.print_report');
        Route::get('/marketplace-products', [MarketplaceProductController::class, 'index'])->name('marketplace_products.index');
        Route::post('/marketplace-products/{product}/promote', [MarketplaceProductController::class, 'promote'])->name('marketplace_products.promote');
        Route::post('/marketplace-products/{product}/link', [MarketplaceProductController::class, 'link'])->name('marketplace_products.link');
        Route::post('/marketplace-products/{product}/unlink', [MarketplaceProductController::class, 'unlink'])->name('marketplace_products.unlink');
        Route::put('/marketplace-products/{product}/update-settings', [MarketplaceProductController::class, 'updateSettings'])->name('marketplace_products.update_settings');
        Route::post('/marketplace-products/{product}/clone-and-publish', [MarketplaceProductController::class, 'cloneAndPublish'])->name('marketplace_products.clone_and_publish');
        Route::post('/marketplace-products/auto-link', [MarketplaceProductController::class, 'autoLink'])->name('marketplace_products.auto_link');
        Route::post('/marketplace-products/bulk-promote', [MarketplaceProductController::class, 'bulkPromote'])->name('marketplace_products.bulk_promote');
        Route::delete('/marketplace-products/{product}', [MarketplaceProductController::class, 'destroy'])->name('marketplace_products.destroy');
    });

    // Orders (Pesanan Masuk)
    Route::middleware('permission:manage-orders')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/export', [OrderController::class, 'export'])->name('orders.export')->middleware('permission:orders.export');
        Route::post('/orders/sync', [OrderController::class, 'sync'])->name('orders.sync');
        Route::match(['get', 'post'], '/orders/mass-print', [OrderPrintController::class, 'massPrint'])->name('orders.mass_print');
        Route::get('/orders/{order}/official-label-pdf', [OrderPrintController::class, 'streamOfficialPdf'])->name('orders.stream_official_pdf');
        Route::post('/orders/mass-ship', [OrderController::class, 'massShip'])->name('orders.mass_ship');
        Route::post('/orders/mass-tracking', [OrderController::class, 'massTracking'])->name('orders.mass_tracking');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/process', [OrderController::class, 'process'])->name('orders.process');
        Route::post('/orders/{order}/ship', [OrderController::class, 'ship'])->name('orders.ship');
        Route::post('/orders/{order}/tracking', [OrderController::class, 'fetchTracking'])->name('orders.tracking');
        Route::get('/orders/{order}/tracking-detail', [OrderController::class, 'trackingDetail'])->name('orders.tracking.detail');
        Route::get('/orders/{order}/print', [OrderController::class, 'print'])->name('orders.print');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/approve-warehouse', [OrderController::class, 'approveWarehouse'])->name('orders.approve_warehouse');
        Route::post('/orders/{order}/approve-production', [OrderController::class, 'approveProduction'])->name('orders.approve_production');
    });

    // Fulfillment (Kemas Pesanan)
    Route::middleware('permission:manage-fulfillment')->group(function () {
        Route::get('/fulfillment', function () {
            return redirect()->route('orders.index');
        })->name('fulfillment.index');
        Route::get('/fulfillment/scan', [FulfillmentController::class, 'scanPage'])->name('fulfillment.scan_page');
        Route::get('/fulfillment/order/{identifier}', [FulfillmentController::class, 'getOrderDetails'])
            ->name('fulfillment.order_details')
            ->where('identifier', '.*');
        Route::post('/fulfillment/order/{order}/complete', [FulfillmentController::class, 'completePack'])->name('fulfillment.complete_pack');
        Route::get('/fulfillment/products/search', [FulfillmentController::class, 'searchProducts'])->name('fulfillment.products.search');
        Route::post('/fulfillment/order-item/{orderItem}/substitute', [FulfillmentController::class, 'substituteItem'])->name('fulfillment.item.substitute');
        Route::post('/fulfillment/batch-verify', [FulfillmentController::class, 'batchVerify'])->name('fulfillment.batch_verify');
        Route::post('/fulfillment/batch-ship', [FulfillmentController::class, 'batchShip'])->name('fulfillment.batch_ship');
    });

    // Inbox Chat
    Route::middleware('permission:manage-chats')->group(function () {
        Route::get('/chats', [ChatController::class, 'index'])->name('chats.index');
        Route::get('/chats/{chatConversation}', [ChatController::class, 'show'])->name('chats.show');
        Route::post('/chats/{chatConversation}/reply', [ChatController::class, 'reply'])->name('chats.reply');
        Route::post('/chats/sync', [ChatController::class, 'sync'])->name('chats.sync');
    });

    // Inventory & Stock
    Route::middleware('permission:manage-inventory')->group(function () {
        Route::get('/inventory', function () {
            return redirect()->route('inventory.mutations.index');
        })->name('inventory.index');
        Route::get('/stock-opnames', [StockOpnameController::class, 'index'])->name('stock_opnames.index');
        Route::get('/stock-opnames/create', [StockOpnameController::class, 'create'])->name('stock_opnames.create');
        Route::post('/stock-opnames', [StockOpnameController::class, 'store'])->name('stock_opnames.store');
        Route::get('/stock-opnames/import', [StockOpnameController::class, 'importForm'])->name('stock_opnames.import');
        Route::post('/stock-opnames/import', [StockOpnameController::class, 'importStore'])->name('stock_opnames.import.store');
        Route::get('/stock-opnames/import-template', [StockOpnameController::class, 'downloadTemplate'])->name('stock_opnames.import.template');
        Route::get('/inventory/{product}/ledger', function () {
            return redirect()->route('inventory.mutations.index');
        })->name('inventory.ledger');
        Route::post('/inventory/{product}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');

        // Purchase Orders
        Route::get('/purchase-orders/report', [PurchaseOrderController::class, 'purchaseReport'])->name('purchase_orders.report');
        Route::get('/purchase-orders/report/print', [PurchaseOrderController::class, 'printPurchaseReport'])->name('purchase_orders.print_report');
        Route::resource('purchase-orders', PurchaseOrderController::class)->names([
            'index' => 'purchase_orders.index',
            'create' => 'purchase_orders.create',
            'store' => 'purchase_orders.store',
            'show' => 'purchase_orders.show',
            'edit' => 'purchase_orders.edit',
            'update' => 'purchase_orders.update',
            'destroy' => 'purchase_orders.destroy',
        ]);
        Route::get('/purchase-orders/{purchase_order}/print', [PurchaseOrderController::class, 'print'])->name('purchase_orders.print');
        Route::post('/purchase-orders/{purchase_order}/update-status', [PurchaseOrderController::class, 'updateStatus'])->name('purchase_orders.update_status');
        Route::get('/purchase-orders/{purchase_order}/items', [PurchaseOrderController::class, 'getItems'])->name('purchase_orders.items');

        // Receive Purchase Order (Penerimaan Barang)
        Route::get('/purchase-orders/{purchase_order}/receive', [ReceivePurchaseOrderController::class, 'show'])->name('purchase_orders.receive');
        Route::post('/purchase-orders/{purchase_order}/receive', [ReceivePurchaseOrderController::class, 'store'])->name('purchase_orders.receive.store');

        // Purchase Returns (Retur Pembelian)
        Route::get('/purchase-returns', [PurchaseReturnController::class, 'index'])->name('purchase_returns.index');
        Route::get('/purchase-returns/create', [PurchaseReturnController::class, 'create'])->name('purchase_returns.create');
        Route::post('/purchase-returns', [PurchaseReturnController::class, 'store'])->name('purchase_returns.store');
        Route::get('/purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'show'])->name('purchase_returns.show');
        Route::delete('/purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'destroy'])->name('purchase_returns.destroy');
        Route::post('/purchase-returns/{purchaseReturn}/update-status', [PurchaseReturnController::class, 'updateStatus'])->name('purchase_returns.update_status');

        // Penerimaan Barang (PO & Non-PO)
        Route::get('/goods-receipts', [GoodsReceiptController::class, 'index'])->name('goods_receipts.index');
        Route::get('/goods-receipts/create', [GoodsReceiptController::class, 'create'])->name('goods_receipts.create');
        Route::post('/goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods_receipts.store');
        Route::get('/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'show'])->name('goods_receipts.show');
        Route::get('/goods-receipts/{goodsReceipt}/edit', [GoodsReceiptController::class, 'edit'])->name('goods_receipts.edit');
        Route::put('/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'update'])->name('goods_receipts.update');
        Route::post('/goods-receipts/{goodsReceipt}/approve', [GoodsReceiptController::class, 'approve'])->name('goods_receipts.approve');
        Route::delete('/goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'destroy'])->name('goods_receipts.destroy');

        // ── HUTANG SUPPLIER (Payables) ──────────────────────────────────────────
        Route::get('/supplier-payables', [SupplierPayableController::class, 'index'])->name('supplier_payables.index');
        Route::get('/supplier-payables/{supplierPayable}', [SupplierPayableController::class, 'show'])->name('supplier_payables.show');
        Route::post('/supplier-payables/{supplierPayable}/pay', [SupplierPayableController::class, 'storePayment'])->name('supplier_payables.pay');
        Route::post('/supplier-payables/{supplierPayable}/payments/{payment}/approve', [SupplierPayableController::class, 'approvePayment'])->name('supplier_payables.approve');
        Route::post('/supplier-payables/{supplierPayable}/payments/{payment}/reject', [SupplierPayableController::class, 'rejectPayment'])->name('supplier_payables.reject');
        Route::delete('/supplier-payables/{supplierPayable}', [SupplierPayableController::class, 'destroy'])->name('supplier_payables.destroy');

        // ── BARANG JADI KONSINYASI SUPPLIER ───────────────────────────────────
        Route::get('/supplier-consignments', function () {
            return redirect()->route('v2.titipan_barang.index');
        })->name('supplier_consignments.index');
        Route::get('/supplier-consignments/create', function () {
            return redirect()->route('v2.titipan_barang.create');
        })->name('supplier_consignments.create');
        Route::post('/supplier-consignments', [SupplierConsignmentController::class, 'store'])->name('supplier_consignments.store');
        Route::get('/supplier-consignments/search-products', [SupplierConsignmentController::class, 'searchProducts'])->name('supplier_consignments.search_products');
        Route::get('/supplier-consignments/stock-card', [SupplierConsignmentController::class, 'stockCard'])->name('supplier_consignments.stock_card');
        Route::get('/supplier-consignments/settlement', [\App\Http\Controllers\V2\TitipanBarangController::class, 'indexSettlement'])->name('supplier_consignments.settlement.index');
        Route::get('/supplier-consignments/settlement/create', [\App\Http\Controllers\V2\TitipanBarangController::class, 'createSettlement'])->name('supplier_consignments.settlement.create');
        Route::post('/supplier-consignments/settlement', [\App\Http\Controllers\V2\TitipanBarangController::class, 'storeSettlement'])->name('supplier_consignments.settlement.store');
        Route::get('/supplier-consignments/settlement/{settlement}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'showSettlement'])->name('supplier_consignments.settlement.show');
        Route::get('/supplier-consignments/settlement/{settlement}/edit', [\App\Http\Controllers\V2\TitipanBarangController::class, 'editSettlement'])->name('supplier_consignments.settlement.edit');
        Route::put('/supplier-consignments/settlement/{settlement}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'updateSettlement'])->name('supplier_consignments.settlement.update');
        Route::delete('/supplier-consignments/settlement/{settlement}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'destroySettlement'])->name('supplier_consignments.settlement.destroy');
        Route::get('/supplier-consignments/{consignment}', [SupplierConsignmentController::class, 'show'])->name('supplier_consignments.show');
        Route::get('/supplier-consignments/{consignment}/print-labels', [SupplierConsignmentController::class, 'printItemLabels'])->name('supplier_consignments.print_labels');
        Route::get('/supplier-consignments/{consignment}/edit', [SupplierConsignmentController::class, 'edit'])->name('supplier_consignments.edit');
        Route::put('/supplier-consignments/{consignment}', [SupplierConsignmentController::class, 'update'])->name('supplier_consignments.update');
        Route::post('/supplier-consignments/{consignment}/approve', [SupplierConsignmentController::class, 'approve'])->name('supplier_consignments.approve');
        Route::delete('/supplier-consignments/{consignment}', [SupplierConsignmentController::class, 'destroy'])->name('supplier_consignments.destroy');

        // Pengeluaran Barang Titipan Aliases
        Route::get('/supplier-consignments-pengeluaran', [\App\Http\Controllers\V2\TitipanBarangController::class, 'indexDeductions'])->name('supplier_consignments.deductions.index');
        Route::get('/supplier-consignments-pengeluaran/create', [\App\Http\Controllers\V2\TitipanBarangController::class, 'createDeduction'])->name('supplier_consignments.deductions.create');
        Route::post('/supplier-consignments-pengeluaran', [\App\Http\Controllers\V2\TitipanBarangController::class, 'storeDeduction'])->name('supplier_consignments.deductions.store');
        Route::get('/supplier-consignments-pengeluaran/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'showDeduction'])->name('supplier_consignments.deductions.show');
        Route::get('/supplier-consignments-pengeluaran/{deduction}/edit', [\App\Http\Controllers\V2\TitipanBarangController::class, 'editDeduction'])->name('supplier_consignments.deductions.edit');
        Route::put('/supplier-consignments-pengeluaran/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'updateDeduction'])->name('supplier_consignments.deductions.update');
        Route::delete('/supplier-consignments-pengeluaran/{deduction}', [\App\Http\Controllers\V2\TitipanBarangController::class, 'destroyDeduction'])->name('supplier_consignments.deductions.destroy');

        // ── LAPORAN PEMBELIAN (Stok & Mutasi) ──────────────────────────────────
        Route::get('/pembelian/stok-barang', [WarehouseMutationController::class, 'stockReportPembelian'])->name('pembelian.stock_report');
        Route::get('/pembelian/stok-barang/print', [WarehouseMutationController::class, 'printStockReportPembelian'])->name('pembelian.print_stock_report');
        Route::get('/pembelian/mutasi', [WarehouseMutationController::class, 'reportMutationPembelian'])->name('pembelian.report_mutation');
        Route::get('/pembelian/mutasi/print', [WarehouseMutationController::class, 'printReportMutationPembelian'])->name('pembelian.print_report_mutation');
        Route::get('/pembelian/rekap-persediaan', [WarehouseMutationController::class, 'reportSummaryPembelian'])->name('pembelian.report_summary');
        Route::get('/pembelian/rekap-persediaan/print', [WarehouseMutationController::class, 'printReportSummaryPembelian'])->name('pembelian.print_report_summary');
        Route::get('/pembelian/kartu-stok', [WarehouseMutationController::class, 'stockCardPembelian'])->name('pembelian.stock_card');
        Route::get('/pembelian/kartu-stok/print', [WarehouseMutationController::class, 'printStockCardPembelian'])->name('pembelian.print_stock_card');

        // ── PENGELUARAN BARANG PEMBELIAN (Goods Issue) ────────────────────────
        Route::get('/pembelian/pengeluaran', [WarehouseMutationController::class, 'goodsIssueIndex'])->name('pembelian.goods_issue.index');
        Route::get('/pembelian/pengeluaran/create', [WarehouseMutationController::class, 'goodsIssueCreate'])->name('pembelian.goods_issue.create');
        Route::post('/pembelian/pengeluaran', [WarehouseMutationController::class, 'goodsIssueStore'])->name('pembelian.goods_issue.store');
        Route::get('/pembelian/pengeluaran/{warehouseMutation}', [WarehouseMutationController::class, 'goodsIssueShow'])->name('pembelian.goods_issue.show');
        Route::put('/pembelian/pengeluaran/{warehouseMutation}', [WarehouseMutationController::class, 'goodsIssueUpdate'])->name('pembelian.goods_issue.update');
        Route::delete('/pembelian/pengeluaran/{warehouseMutation}', [WarehouseMutationController::class, 'goodsIssueDestroy'])->name('pembelian.goods_issue.destroy');

        // ── SURAT PERINTAH KERJA (SPK) ────────────────────────────────────────
        Route::get('/spks', [\App\Http\Controllers\Inventory\SpkController::class, 'index'])->name('spks.index');
        Route::get('/spks/create', [\App\Http\Controllers\Inventory\SpkController::class, 'create'])->name('spks.create');
        Route::get('/spks/scan-karung', [\App\Http\Controllers\Inventory\SpkController::class, 'scanKarungPage'])->name('spks.scan_karung');
        Route::post('/spks/scan-karung', [\App\Http\Controllers\Inventory\SpkController::class, 'processScanKarung'])->name('spks.process_scan_karung');
        Route::post('/spks', [\App\Http\Controllers\Inventory\SpkController::class, 'store'])->name('spks.store');
        Route::post('/spks/items/{item}/status', [\App\Http\Controllers\Inventory\SpkController::class, 'updateItemStatus'])->name('spks.items.update_status');
        Route::post('/spks/items/{item}/update-details', [\App\Http\Controllers\Inventory\SpkController::class, 'updateItemDetails'])->name('spks.items.update_details');
        Route::post('/spks/progres/{progres}/update', [\App\Http\Controllers\Inventory\SpkController::class, 'updateItemProgres'])->name('spks.progres.update');
        Route::post('/spks/items/{item}/pickup', [\App\Http\Controllers\Inventory\SpkController::class, 'storePickup'])->name('spks.items.store_pickup');
        Route::delete('/spks/items/{item}', [\App\Http\Controllers\Inventory\SpkController::class, 'destroyItem'])->name('spks.items.destroy');
        Route::delete('/spks/pickups/{pickup}', [\App\Http\Controllers\Inventory\SpkController::class, 'destroyPickup'])->name('spks.pickups.destroy');
        Route::get('/spks/{spk}', [\App\Http\Controllers\Inventory\SpkController::class, 'show'])->name('spks.show');
        Route::put('/spks/{spk}', [\App\Http\Controllers\Inventory\SpkController::class, 'update'])->name('spks.update');
        Route::get('/spks/{spk}/print', [\App\Http\Controllers\Inventory\SpkController::class, 'print'])->name('spks.print');
        Route::post('/spks/{spk}/batal', [\App\Http\Controllers\Inventory\SpkController::class, 'batal'])->name('spks.batal');
        Route::delete('/spks/{spk}', [\App\Http\Controllers\Inventory\SpkController::class, 'destroy'])->name('spks.destroy');
        Route::post('/spks/{spk}/update-tambahan', [\App\Http\Controllers\Inventory\SpkController::class, 'updateTambahan'])->name('spks.update_tambahan');
        Route::post('/spks/{spk}/update-global-costs', [\App\Http\Controllers\Inventory\SpkController::class, 'updateGlobalCosts'])->name('spks.update_global_costs');
        Route::post('/spks/{spk}/proses', [\App\Http\Controllers\Inventory\SpkController::class, 'storeProsesSteps'])->name('spks.proses.store');
        Route::post('/spks/{spk}/load-master-proses', [\App\Http\Controllers\Inventory\SpkController::class, 'loadMasterProses'])->name('spks.proses.load_master');
        Route::get('/spks/{spk}/scan-pickup', [\App\Http\Controllers\Inventory\SpkController::class, 'scanPickupPage'])->name('spks.scan_pickup');
        Route::post('/spks/{spk}/scan-pickup', [\App\Http\Controllers\Inventory\SpkController::class, 'processScanPickup'])->name('spks.process_scan_pickup');
        Route::get('/spks/{spk}/print-labels', [\App\Http\Controllers\Inventory\SpkController::class, 'printItemLabels'])->name('spks.print_labels');
        Route::post('/spks/{spk}/toggle-urgent', [\App\Http\Controllers\Inventory\SpkController::class, 'toggleUrgent'])->name('spks.toggle_urgent');
        Route::post('/spks/{spk}/pay-labor', [\App\Http\Controllers\Inventory\SpkController::class, 'payLabor'])->name('spks.pay_labor');
        Route::get('/spks-payments', [\App\Http\Controllers\Inventory\SpkController::class, 'paymentsIndex'])->name('spks.payments.index');
        Route::post('/spks/{spk}/payments', [\App\Http\Controllers\Inventory\SpkController::class, 'storePayment'])->name('spks.payments.store');
        Route::delete('/spks/{spk}/payments/{payment}', [\App\Http\Controllers\Inventory\SpkController::class, 'destroyPayment'])->name('spks.payments.destroy');
        Route::post('/spks/{spk}/update-biaya-produksi', [\App\Http\Controllers\Inventory\SpkController::class, 'updateBiayaProduksiDirect'])->name('spks.update_biaya_produksi_direct');

        // Stock Sync Redirect to Laporan Stok
        Route::get('/stock-sync', fn() => redirect()->route('reports.stock'))->name('inventory.stock_sync');
        Route::post('/stock-sync/all', [StockSyncController::class, 'forceSyncAll'])->name('inventory.stock_sync.all');
        Route::post('/stock-sync/{product}', [StockSyncController::class, 'forceSyncProduct'])->name('inventory.stock_sync.product');

        // Mutasi Gudang Jadi (Barang Masuk & Keluar)
        Route::get('/inventory/mutations', [\App\Http\Controllers\Inventory\ProductMutationController::class, 'index'])->name('inventory.mutations.index');
        Route::get('/inventory/mutations/create', [\App\Http\Controllers\Inventory\ProductMutationController::class, 'create'])->name('inventory.mutations.create');
        Route::post('/inventory/mutations', [\App\Http\Controllers\Inventory\ProductMutationController::class, 'store'])->name('inventory.mutations.store');
        Route::get('/inventory/mutations/search-products', [\App\Http\Controllers\Inventory\ProductMutationController::class, 'searchProducts'])->name('inventory.mutations.search-products');
    });

    // Pesanan Retur
    Route::middleware('permission:manage-returns')->group(function () {
        Route::get('/returns/export', [ReturnOrderController::class, 'export'])->name('returns.export');
        Route::get('/returns', [ReturnOrderController::class, 'index'])->name('returns.index');
        Route::post('/returns/sync', [ReturnOrderController::class, 'sync'])->name('returns.sync');
        Route::post('/returns/{returnOrder}/restock', [ReturnOrderController::class, 'restock'])->name('returns.restock');
        Route::post('/returns/{returnOrder}/replacement', [ReturnOrderController::class, 'createReplacementOrder'])->name('returns.replacement');
    });


    // Penjualan Offline (Manual Order)
    Route::middleware('permission:manage-offline-sales')->group(function () {
        Route::get('/offline-sales/search-products', [OfflineSaleController::class, 'searchProducts'])->name('offline_sales.search_products');
        Route::get('/offline-sales', [OfflineSaleController::class, 'index'])->name('offline_sales.index');
        Route::get('/offline-sales/create', [OfflineSaleController::class, 'create'])->name('offline_sales.create');
        Route::post('/offline-sales', [OfflineSaleController::class, 'store'])->name('offline_sales.store');
        Route::get('/offline-sales/{offlineSale}', [OfflineSaleController::class, 'show'])->name('offline_sales.show');
        Route::get('/offline-sales/{offlineSale}/edit', [OfflineSaleController::class, 'edit'])->name('offline_sales.edit');
        Route::put('/offline-sales/{offlineSale}', [OfflineSaleController::class, 'update'])->name('offline_sales.update');
        Route::post('/offline-sales/{offlineSale}/approve', [OfflineSaleController::class, 'approve'])->name('offline_sales.approve');
        Route::post('/offline-sales/{offlineSale}/payments', [OfflineSaleController::class, 'recordPayment'])->name('offline_sales.payments.store');
        Route::delete('/offline-sales/{offlineSale}/payments/{payment}', [OfflineSaleController::class, 'destroyPayment'])->name('offline_sales.payments.destroy');
        Route::post('/offline-sales/{offlineSale}/mark-paid', [OfflineSaleController::class, 'markPaid'])->name('offline_sales.mark_paid');
        Route::post('/offline-sales/{offlineSale}/complete', [OfflineSaleController::class, 'complete'])->name('offline_sales.complete');
        Route::post('/offline-sales/{offlineSale}/cancel', [OfflineSaleController::class, 'cancel'])->name('offline_sales.cancel');
        Route::post('/offline-sales/{offlineSale}/return', [OfflineSaleController::class, 'processReturn'])->name('offline_sales.return');
        Route::post('/offline-sales/{offlineSale}/create-spk', [OfflineSaleController::class, 'createSpk'])->name('offline_sales.create_spk');
        Route::post('/offline-sales/{offlineSale}/scan-kemas', [OfflineSaleController::class, 'updateScanKemas'])->name('offline_sales.scan_kemas');
        Route::get('/offline-sales/{offlineSale}/print', [OfflineSaleController::class, 'printReceipt'])->name('offline_sales.print');
    });

    // =========================================================================
    // Laporan Gudang (Admin & Finance / Warehouse)
    // =========================================================================
    Route::middleware('permission:view-warehouse-reports')->group(function () {
        Route::get('/reports/summary', [ReportController::class, 'summaryReport'])->name('reports.summary');
        Route::get('/reports/summary/print', [ReportController::class, 'printSummaryReport'])->name('reports.summary.print');
        Route::get('/reports/stock', [ReportController::class, 'stockReport'])->name('reports.stock');
        Route::post('/reports/stock/{product}/sync', [ReportController::class, 'syncStock'])->name('reports.stock.sync');
        Route::get('/reports/stock/print', [ReportController::class, 'printStockReport'])->name('reports.stock.print');
        Route::get('/reports/ledger', [ReportController::class, 'ledgerReport'])->name('reports.ledger');
        Route::get('/reports/ledger/print', [ReportController::class, 'printLedgerReport'])->name('reports.ledger.print');
        Route::get('/reports/opname', fn() => redirect()->route('stock_opnames.index'))->name('reports.opname');
        Route::get('/reports/opname/print', [ReportController::class, 'printOpnameReport'])->name('reports.opname.print');
        Route::get('/reports/analytics', fn() => redirect()->route('reports.stock'))->name('reports.analytics');
        Route::get('/reports/production-hpp', [ReportController::class, 'productionHppReport'])->name('reports.production_hpp');
        Route::get('/reports/production-hpp/print', [ReportController::class, 'printProductionHppReport'])->name('reports.production_hpp.print');
        Route::get('/reports/master-product', [ReportController::class, 'masterProductReport'])->name('reports.master_product');
        Route::get('/reports/master-product/print', [ReportController::class, 'printMasterProductReport'])->name('reports.master_product.print');
        Route::get('/reports/master-product/export', [ReportController::class, 'exportMasterProductReport'])->name('reports.master_product.export');
        
        // Laporan Rekap Penjualan Produk
        Route::get('/reports/sales', [ReportController::class, 'salesReport'])->name('reports.sales');
        Route::get('/reports/sales/print', [ReportController::class, 'printSalesReport'])->name('reports.sales.print');
        Route::get('/reports/sales/export', [ReportController::class, 'exportSalesReport'])->name('reports.sales.export');

        // Laporan Penjualan Dilepas (Dana Cair / Escrow Released)
        Route::get('/reports/released-sales', [ReportController::class, 'releasedSalesReport'])->name('reports.released_sales');
        Route::get('/reports/released-sales/print', [ReportController::class, 'printReleasedSalesReport'])->name('reports.released_sales.print');
        Route::get('/reports/released-sales/export', [ReportController::class, 'exportReleasedSalesReport'])->name('reports.released_sales.export');
        Route::post('/reports/released-sales/sync-fees', [ReportController::class, 'syncFees'])->name('reports.released_sales.sync_fees');
        Route::post('/orders/{id}/sync-single-fee', [ReportController::class, 'syncSingleOrderFee'])->name('orders.sync_single_fee');
    });

    // =========================================================================
    // Keuangan (Finance & Admin)
    // =========================================================================

    // Laporan Profit & Laba Rugi
    Route::middleware('permission:view-financial-reports|manage-finance')->group(function () {
        Route::get('/profit', [ProfitController::class, 'index'])->name('profit.index');
        Route::get('/profit/margin', [ProfitController::class, 'marginReport'])->name('profit.margin');
        Route::get('/finance/profit-loss', [FinancialReportController::class, 'profitLoss'])->name('finance.profit_loss');

        // New Reports (Phase 6b)
        Route::get('/reports/store-sales', [ReportController::class, 'storeSalesReport'])->name('reports.store_sales');
        Route::get('/reports/reseller-receivables', [ReportController::class, 'resellerReceivablesReport'])->name('reports.reseller_receivables');
        Route::get('/reports/inventory-turnover', [ReportController::class, 'inventoryTurnoverReport'])->name('reports.inventory_turnover');
        Route::get('/reports/product-margins', [ReportController::class, 'productMarginsReport'])->name('reports.product_margins');
    });

    // Laporan Mutasi Kas & Keuangan (Masuk & Keluar)
    Route::middleware('permission:view-financial-reports|manage-finance|finance.mutations.index')->group(function () {
        Route::get('/finance/mutations', [FinancialReportController::class, 'mutationsReport'])->name('finance.mutations.index');
        Route::get('/finance/mutations/print', [FinancialReportController::class, 'printMutationsReport'])->name('finance.mutations.print');
        Route::get('/finance/mutations/export', [FinancialReportController::class, 'exportMutationsReport'])->name('finance.mutations.export');
    });

    // Dashboard Saldo & Mutasi Marketplace
    Route::middleware('permission:view-financial-reports|manage-finance|finance.marketplace_wallets.index')->group(function () {
        Route::get('/finance/marketplace-wallets', [MarketplaceWalletController::class, 'index'])->name('finance.marketplace_wallets.index');
        Route::get('/finance/marketplace-wallets/{store}/mutasi', [MarketplaceWalletController::class, 'mutasi'])->name('finance.marketplace_wallets.mutasi');
        Route::get('/finance/marketplace-wallets/{store}/pending', [MarketplaceWalletController::class, 'pending'])->name('finance.marketplace_wallets.pending');
        Route::get('/finance/marketplace-wallets/{store}/sync', [MarketplaceWalletController::class, 'sync'])->name('finance.marketplace_wallets.sync');
        Route::get('/finance/debug-tiktok-payments', function() {
            $store = \App\Models\Store::whereHas('channel', function ($q) {
                $q->where('code', 'tiktok');
            })->where(function($q) {
                $q->whereNotNull('refresh_token')->orWhereNotNull('access_token');
            })->first();

            if (!$store) return "No connected TikTok store found in production database.";

            try {
                $accessToken = $store->getValidAccessToken();
                $shopCipher = $store->shop_cipher;
                
                $path = '/finance/202309/withdrawals';
                
                // Let's filter withdrawals in the last 7 days
                $startTime = now()->subDays(7)->timestamp;
                $endTime = now()->timestamp;
                
                $queryParams = [
                    'app_key'        => config('services.tiktok.app_key'),
                    'timestamp'      => time(),
                    'shop_cipher'    => $shopCipher,
                    'sort_field'     => 'create_time',
                    'sort_order'     => 'DESC',
                    'page_size'      => 50,
                    'types'          => 'WITHDRAW,SETTLE,TRANSFER,REVERSE',
                    'create_time_ge' => $startTime,
                    'create_time_lt' => $endTime,
                ];
                
                // generate signature
                $params = $queryParams;
                unset($params['sign'], $params['access_token']);
                ksort($params);
                $str = '';
                foreach ($params as $k => $v) {
                    $str .= $k . $v;
                }
                $appSecret = config('services.tiktok.app_secret');
                $baseString = $appSecret . $path . $str . $appSecret;
                $sign = hash_hmac('sha256', $baseString, $appSecret);
                
                $queryParams['sign'] = $sign;
                $queryParams['access_token'] = $accessToken;
                
                $response = \Illuminate\Support\Facades\Http::timeout(20)->withHeaders([
                    'x-tts-access-token' => $accessToken,
                ])->get('https://open-api.tiktokglobalshop.com' . $path . '?' . http_build_query($queryParams));
                
                return response()->json([
                    'status' => $response->status(),
                    'body' => $response->json(),
                    'params_tested' => [
                        'ge' => $startTime,
                        'lt' => $endTime,
                        'ge_formatted' => date('Y-m-d H:i:s', $startTime),
                        'lt_formatted' => date('Y-m-d H:i:s', $endTime),
                    ]
                ]);
            } catch (\Throwable $e) {
                return "Error: " . $e->getMessage();
            }
        });
    });

    // Manajemen Transaksi Keuangan
    Route::middleware('permission:manage-finance')->group(function () {
        Route::get('/reconciliation', [ReconciliationController::class, 'index'])->name('finance.reconciliation');
        Route::post('/reconciliation/{order}/update', [ReconciliationController::class, 'update'])->name('orders.reconcile.update');

        // CRUD Incomes (Pemasukan Lain-lain)
        Route::resource('finance/incomes', IncomeController::class)->except(['create', 'show', 'edit'])->names([
            'index' => 'finance.incomes.index',
            'store' => 'finance.incomes.store',
            'update' => 'finance.incomes.update',
            'destroy' => 'finance.incomes.destroy',
        ]);

        // CRUD Expenses (Pengeluaran)
        Route::resource('finance/expenses', ExpenseController::class)->except(['create', 'show', 'edit'])->names([
            'index' => 'finance.expenses.index',
            'store' => 'finance.expenses.store',
            'update' => 'finance.expenses.update',
            'destroy' => 'finance.expenses.destroy',
        ]);

        // CRUD Fund Transfers (Transfer Dana)
        Route::resource('finance/transfers', FundTransferController::class)->except(['create', 'show', 'edit'])->names([
            'index' => 'finance.transfers.index',
            'store' => 'finance.transfers.store',
            'update' => 'finance.transfers.update',
            'destroy' => 'finance.transfers.destroy',
        ]);
    });

    // Route untuk menjalankan migrasi via browser (Bypass permission check, diproteksi role === admin/owner kustom)
    Route::get('/finance/run-migrations', function () {
        if (!in_array(auth()->user()->role, ['admin', 'owner']) && !auth()->user()->hasAnyRole(['admin', 'owner'])) {
            abort(403, 'Hanya Administrator atau Owner yang dapat menjalankan migrasi database.');
        }
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre><br><a href="' . route('dashboard') . '">Kembali ke Dashboard</a>';
    })->name('finance.run_migrations');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartData'])->name('dashboard.chart-data');

    // Marketing & Ads Tracking
    Route::middleware('permission:view-warehouse-reports|manage-finance')->group(function () {
        Route::get('/marketing/ads', [AdsController::class, 'index'])->name('marketing.ads.index');
        Route::get('/marketing/ads/campaigns', [AdsController::class, 'campaigns'])->name('marketing.ads.campaigns');
        Route::post('/marketing/ads/campaigns', [AdsController::class, 'storeCampaign'])->name('marketing.ads.campaigns.store');
        Route::put('/marketing/ads/campaigns/{campaign}', [AdsController::class, 'updateCampaign'])->name('marketing.ads.campaigns.update');
        Route::delete('/marketing/ads/campaigns/{campaign}', [AdsController::class, 'destroyCampaign'])->name('marketing.ads.campaigns.destroy');
        Route::post('/marketing/ads/campaigns/{campaign}/toggle', [AdsController::class, 'toggleCampaign'])->name('marketing.ads.toggle');
        Route::get('/marketing/ads/logs', [AdsController::class, 'logs'])->name('marketing.ads.logs');
        Route::get('/marketing/ads/logs/export', [AdsController::class, 'exportCsv'])->name('marketing.ads.logs.export');
        Route::post('/marketing/ads/logs', [AdsController::class, 'storeLog'])->name('marketing.ads.logs.store');
        Route::post('/marketing/ads/attribute-order', [AdsController::class, 'attributeOrder'])->name('marketing.ads.attribute');
        Route::post('/marketing/ads/auto-attribute', [AdsController::class, 'autoAttributeNow'])->name('marketing.ads.auto_attribute');
        Route::post('/marketing/ads/store-default-campaign', [AdsController::class, 'setStoreDefaultCampaign'])->name('marketing.ads.store_default_campaign');
        Route::post('/marketing/ads/sync', [AdsController::class, 'syncAll'])->name('marketing.ads.sync');
        Route::get('/marketing/ads/tiktok/connect', [\App\Http\Controllers\Marketing\TiktokAdsAuthController::class, 'connect'])->name('marketing.ads.tiktok.connect');
        Route::get('/marketing/ads/tiktok/callback', [\App\Http\Controllers\Marketing\TiktokAdsAuthController::class, 'callback'])->name('marketing.ads.tiktok.callback');
        Route::post('/marketing/ads/tiktok/select', [\App\Http\Controllers\Marketing\TiktokAdsAuthController::class, 'selectAccount'])->name('marketing.ads.tiktok.select');
        Route::post('/marketing/ads/tiktok/capi-settings', [AdsController::class, 'saveTiktokCapiSettings'])->name('marketing.ads.tiktok.capi_settings');

        // Budget Rules
        Route::get('/marketing/ads/budget-rules', [AdsController::class, 'budgetRules'])->name('marketing.ads.budget_rules');
        Route::post('/marketing/ads/budget-rules', [AdsController::class, 'storeBudgetRule'])->name('marketing.ads.budget_rules.store');
        Route::delete('/marketing/ads/budget-rules/{rule}', [AdsController::class, 'destroyBudgetRule'])->name('marketing.ads.budget_rules.destroy');
        Route::post('/marketing/ads/budget-alerts/{alert}/read', [AdsController::class, 'markAlertRead'])->name('marketing.ads.budget_alerts.read');

        // TikTok Custom Audiences
        Route::get('/marketing/ads/audiences', [AdsController::class, 'audiences'])->name('marketing.ads.audiences');
        Route::post('/marketing/ads/audiences', [AdsController::class, 'storeAudience'])->name('marketing.ads.audiences.store');
        Route::post('/marketing/ads/audiences/{audience}/sync', [AdsController::class, 'syncAudience'])->name('marketing.ads.audiences.sync');
        Route::delete('/marketing/ads/audiences/{audience}', [AdsController::class, 'destroyAudience'])->name('marketing.ads.audiences.destroy');
        Route::get('/marketing/ads/affiliates', [AdsController::class, 'affiliates'])->name('marketing.ads.affiliates');
        Route::get('/marketing/ads/live-sessions', [AdsController::class, 'liveSessions'])->name('marketing.ads.live_sessions');
        Route::post('/marketing/ads/live-sessions', [AdsController::class, 'startLiveSession'])->name('marketing.ads.live_sessions.start');
        Route::post('/marketing/ads/live-sessions/{session}/end', [AdsController::class, 'endLiveSession'])->name('marketing.ads.live_sessions.end');
        Route::delete('/marketing/ads/live-sessions/{session}', [AdsController::class, 'destroyLiveSession'])->name('marketing.ads.live_sessions.destroy');

        // Shopee LIVE Tracker
        Route::get('/marketing/ads/shopee-live', [AdsController::class, 'shopeeLiveSessions'])->name('marketing.ads.shopee_live');
        Route::post('/marketing/ads/shopee-live', [AdsController::class, 'startShopeeLiveSession'])->name('marketing.ads.shopee_live.start');
        Route::post('/marketing/ads/shopee-live/{session}/end', [AdsController::class, 'endShopeeLiveSession'])->name('marketing.ads.shopee_live.end');
        Route::delete('/marketing/ads/shopee-live/{session}', [AdsController::class, 'destroyShopeeLiveSession'])->name('marketing.ads.shopee_live.destroy');

        // Customer RFM Segments Sync
        Route::get('/marketing/ads/rfm', [AdsController::class, 'rfm'])->name('marketing.ads.rfm');
        Route::post('/marketing/ads/rfm/sync', [AdsController::class, 'syncRfmSegment'])->name('marketing.ads.rfm.sync');

        // A/B Testing Calculator
        Route::get('/marketing/ads/ab-test', [AdsController::class, 'abTest'])->name('marketing.ads.ab_test');

        // ROAS Calculator
        Route::get('/marketing/ads/roas-calculator', [AdsController::class, 'roasCalculator'])->name('marketing.ads.roas_calculator');

        // #1 Laporan Per Produk
        Route::get('/marketing/ads/product-report', [AdsController::class, 'productReport'])->name('marketing.ads.product_report');
        Route::get('/marketing/ads/product-report/export', [AdsController::class, 'exportProductReport'])->name('marketing.ads.product_report.export');

        // #3 Campaign Detail Drill-down
        Route::get('/marketing/ads/campaign/{campaign}', [AdsController::class, 'campaignDetail'])->name('marketing.ads.campaign.detail');

        // #6 Heatmap Jam & Hari
        Route::get('/marketing/ads/heatmap', [AdsController::class, 'heatmap'])->name('marketing.ads.heatmap');

        // =========================================================================
        // Flash Sale Module (Fitur 1-4)
        // =========================================================================
        Route::get('/marketing/flash-sales/calculator', [FlashSaleController::class, 'calculator'])->name('marketing.flash_sales.calculator');
        Route::get('/marketing/flash-sales', [FlashSaleController::class, 'index'])->name('marketing.flash_sales.index');
        Route::get('/marketing/flash-sales/create', [FlashSaleController::class, 'create'])->name('marketing.flash_sales.create');
        Route::post('/marketing/flash-sales', [FlashSaleController::class, 'store'])->name('marketing.flash_sales.store');
        Route::get('/marketing/flash-sales/{flashSale}', [FlashSaleController::class, 'show'])->name('marketing.flash_sales.show');
        Route::get('/marketing/flash-sales/{flashSale}/edit', [FlashSaleController::class, 'edit'])->name('marketing.flash_sales.edit');
        Route::put('/marketing/flash-sales/{flashSale}', [FlashSaleController::class, 'update'])->name('marketing.flash_sales.update');
        Route::delete('/marketing/flash-sales/{flashSale}', [FlashSaleController::class, 'destroy'])->name('marketing.flash_sales.destroy');
        Route::post('/marketing/flash-sales/{flashSale}/items', [FlashSaleController::class, 'storeItem'])->name('marketing.flash_sales.items.store');
        // Flash Sale Sync to Marketplace #5
        Route::post('/marketing/flash-sales/{flashSale}/sync', [FlashSaleController::class, 'syncToMarketplace'])->name('marketing.flash_sales.sync');

        // =========================================================================
        // Diskon Bertingkat (Fitur 2)
        // =========================================================================
        Route::get('/marketing/tiered-discounts', [\App\Http\Controllers\Marketing\TieredDiscountController::class, 'index'])->name('marketing.tiered_discounts.index');
        Route::get('/marketing/tiered-discounts/create', [\App\Http\Controllers\Marketing\TieredDiscountController::class, 'create'])->name('marketing.tiered_discounts.create');
        Route::post('/marketing/tiered-discounts', [\App\Http\Controllers\Marketing\TieredDiscountController::class, 'store'])->name('marketing.tiered_discounts.store');
        Route::post('/marketing/tiered-discounts/{tieredDiscount}/toggle', [\App\Http\Controllers\Marketing\TieredDiscountController::class, 'toggle'])->name('marketing.tiered_discounts.toggle');
        // Marketing Teams & Targets (Alias to V2 Target Komisi)
        Route::get('/marketing/teams', [\App\Http\Controllers\V2\TargetKomisiController::class, 'index'])->name('marketing.teams.index');
        Route::post('/marketing/teams', [\App\Http\Controllers\V2\TargetKomisiController::class, 'store'])->name('marketing.teams.store');
        Route::put('/marketing/teams/{marketingTeam}', [\App\Http\Controllers\V2\TargetKomisiController::class, 'update'])->name('marketing.teams.update');
        Route::delete('/marketing/teams/{marketingTeam}', [\App\Http\Controllers\V2\TargetKomisiController::class, 'destroy'])->name('marketing.teams.destroy');
        Route::post('/marketing/teams/{marketingTeam}/toggle-status', [\App\Http\Controllers\V2\TargetKomisiController::class, 'toggleStatus'])->name('marketing.teams.toggle_status');
        Route::get('/marketing/teams/{marketingTeam}/transactions', [\App\Http\Controllers\V2\TargetKomisiController::class, 'transactions'])->name('marketing.teams.transactions');
        Route::post('/marketing/teams/exclude-products', [\App\Http\Controllers\V2\TargetKomisiController::class, 'updateExcludedProducts'])->name('marketing.teams.exclude_products');
    });

    // =========================================================================
    // Public Catalog Landing Page (Fitur 4 - No Auth Required)
    // =========================================================================
    Route::get('/promo/{flashSale}', [\App\Http\Controllers\PublicPromoController::class, 'flashSaleCatalog'])->name('public.promo.flash_sale');


    // FAQ & Tutorials
    Route::get('/faq', [\App\Http\Controllers\FaqController::class, 'index'])->name('faq.index');

    // FAQ CRUD Management (Admin Only)
    Route::get('/faq/manage', [\App\Http\Controllers\FaqManagementController::class, 'manage'])->name('faq.manage');
    Route::post('/faq/categories', [\App\Http\Controllers\FaqManagementController::class, 'storeCategory'])->name('faq.categories.store');
    Route::put('/faq/categories/{category}', [\App\Http\Controllers\FaqManagementController::class, 'updateCategory'])->name('faq.categories.update');
    Route::delete('/faq/categories/{category}', [\App\Http\Controllers\FaqManagementController::class, 'destroyCategory'])->name('faq.categories.destroy');
    Route::post('/faq/items', [\App\Http\Controllers\FaqManagementController::class, 'storeItem'])->name('faq.items.store');
    Route::put('/faq/items/{item}', [\App\Http\Controllers\FaqManagementController::class, 'updateItem'])->name('faq.items.update');
    Route::delete('/faq/items/{item}', [\App\Http\Controllers\FaqManagementController::class, 'destroyItem'])->name('faq.items.destroy');

    // =========================================================================
    // Mobile Views (Secured by separate middlewares)
    // =========================================================================
    Route::get('/mobile', [\App\Http\Controllers\MobileController::class, 'index'])->name('mobile.index');

    // Owner Mobile Dashboard (Laporan Omset, Stok dll)
    Route::middleware('mobile.owner')->group(function () {
        Route::get('/mobile/owner', [\App\Http\Controllers\MobileController::class, 'ownerDashboard'])->name('mobile.owner');
        Route::get('/mobile/owner/penjualan', [\App\Http\Controllers\MobileController::class, 'ownerSales'])->name('mobile.owner.sales');
        Route::get('/mobile/owner/penjualan-offline', [\App\Http\Controllers\MobileController::class, 'ownerPenjualanOffline'])->name('mobile.owner.penjualan_offline');
        Route::get('/mobile/owner/stok-produk', [\App\Http\Controllers\MobileController::class, 'ownerStokProduk'])->name('mobile.owner.stok_produk');
        Route::get('/mobile/owner/stok-produk/{id}', [\App\Http\Controllers\MobileController::class, 'ownerStokProdukDetail'])->name('mobile.owner.stok_produk.detail');
        Route::get('/mobile/owner/stok-barang', [\App\Http\Controllers\MobileController::class, 'ownerStokBarang'])->name('mobile.owner.stok_barang');
        Route::get('/mobile/owner/stok-barang/{id}', [\App\Http\Controllers\MobileController::class, 'ownerStokBarangDetail'])->name('mobile.owner.stok_barang.detail');
        Route::get('/mobile/owner/spk', [\App\Http\Controllers\MobileController::class, 'ownerSpk'])->name('mobile.owner.spk');
        Route::get('/mobile/owner/laba-rugi', [\App\Http\Controllers\MobileController::class, 'ownerProfitLoss'])->name('mobile.owner.profit_loss');

        // Pembayaran & Setoran Titipan Barang Konsinyasi Mobile
        Route::get('/mobile/owner/titipan-settlement', [\App\Http\Controllers\MobileController::class, 'ownerTitipanSettlement'])->name('mobile.owner.titipan_settlement');
        Route::get('/mobile/owner/titipan-settlement/create', [\App\Http\Controllers\MobileController::class, 'ownerTitipanSettlementCreate'])->name('mobile.owner.titipan_settlement.create');
        Route::post('/mobile/owner/titipan-settlement', [\App\Http\Controllers\MobileController::class, 'ownerTitipanSettlementStore'])->name('mobile.owner.titipan_settlement.store');
        Route::get('/mobile/owner/titipan-settlement/{settlement}', [\App\Http\Controllers\MobileController::class, 'ownerTitipanSettlementShow'])->name('mobile.owner.titipan_settlement.show');
    });

    // Gudang Mobile Dashboard (Scan Kemasan Produk & Request Produksi)
    Route::middleware('mobile.gudang')->group(function () {
        Route::get('/mobile/gudang', [\App\Http\Controllers\MobileController::class, 'gudangDashboard'])->name('mobile.gudang');
        Route::get('/mobile/gudang/scan', [\App\Http\Controllers\MobileController::class, 'gudangScan'])->name('mobile.gudang.scan');
        Route::post('/mobile/gudang/adjust-stock/{id}', [\App\Http\Controllers\MobileController::class, 'gudangAdjustStock'])->name('mobile.gudang.adjust_stock');
        Route::post('/mobile/gudang/request-production', [\App\Http\Controllers\MobileController::class, 'gudangRequestProduction'])->name('mobile.gudang.request_production');
    });

    // Produksi Mobile Dashboard (Pesanan Produksi)
    Route::middleware('mobile.produksi')->group(function () {
        Route::get('/mobile/produksi', [\App\Http\Controllers\MobileController::class, 'produksiDashboard'])->name('mobile.produksi');
        Route::post('/mobile/produksi/{order}/start', [\App\Http\Controllers\MobileController::class, 'produksiStart'])->name('mobile.produksi.start');
        Route::post('/mobile/produksi/{order}/complete', [\App\Http\Controllers\MobileController::class, 'produksiComplete'])->name('mobile.produksi.complete');
        Route::post('/mobile/produksi/{order}/cancel', [\App\Http\Controllers\MobileController::class, 'produksiCancel'])->name('mobile.produksi.cancel');
    });

    // Mobile Dedicated SPK Detail View
    Route::get('/mobile/spk/{spk}', [\App\Http\Controllers\MobileController::class, 'showSpkDetail'])->name('mobile.spk.detail');

    // Tenant Switcher (Super Admin)
    Route::post('/settings/switch-tenant', function (\Illuminate\Http\Request $request) {
        if (auth()->user() && auth()->user()->isSuperAdmin()) {
            $tenantId = $request->input('tenant_id');
            if (\App\Models\Tenant::where('id', $tenantId)->exists()) {
                session(['selected_tenant_id' => $tenantId]);
                return back()->with('success', 'Berhasil beralih perusahaan.');
            }
        }
        return back()->with('error', 'Gagal beralih perusahaan.');
    })->name('switch-tenant');

    // 🔒 DASHBOARD RAHASIA MAINTENACE & REPAIR DATA (URL SIMPEL)
    Route::get('/fix', [\App\Http\Controllers\SecretRepairDashboardController::class, 'index'])->name('secret_repair.index');
    Route::get('/repair', [\App\Http\Controllers\SecretRepairDashboardController::class, 'index']);
    Route::get('/tools', [\App\Http\Controllers\SecretRepairDashboardController::class, 'index']);
    Route::get('/secret-system-repair-tools-x8912', [\App\Http\Controllers\SecretRepairDashboardController::class, 'index']);

    Route::post('/fix/run', [\App\Http\Controllers\SecretRepairDashboardController::class, 'runAction'])->name('secret_repair.run');
    Route::post('/secret-system-repair-tools-x8912/run', [\App\Http\Controllers\SecretRepairDashboardController::class, 'runAction']);
    Route::get('/fix/compare-stats', [\App\Http\Controllers\SecretRepairDashboardController::class, 'compareStats'])->name('secret_repair.compare_stats');
    Route::get('/fix/compare-stats-completed', [\App\Http\Controllers\SecretRepairDashboardController::class, 'compareStatsCompleted'])->name('secret_repair.compare_stats_completed');
    Route::get('/fix/compare-detail', [\App\Http\Controllers\SecretRepairDashboardController::class, 'compareDetail'])->name('secret_repair.compare_detail');
    Route::post('/fix/sync-order/{order}', [\App\Http\Controllers\SecretRepairDashboardController::class, 'syncSingleOrder'])->name('secret_repair.sync_single_order');
    Route::post('/fix/sync-mismatches', [\App\Http\Controllers\SecretRepairDashboardController::class, 'syncMismatches'])->name('secret_repair.sync_mismatches');
    Route::match(['get', 'post'], '/fix/update-hpp', [\App\Http\Controllers\SecretRepairDashboardController::class, 'recalculateHpp'])->name('secret_repair.update_hpp');
    Route::match(['get', 'post'], '/fix/diagnose-order', [\App\Http\Controllers\SecretRepairDashboardController::class, 'diagnoseOrder'])->name('secret_repair.diagnose_order');
    Route::match(['get', 'post'], '/fix/check-tiktok-order', [\App\Http\Controllers\SecretRepairDashboardController::class, 'checkTiktokOrder'])->name('secret_repair.check_tiktok_order');
});


