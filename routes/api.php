<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Auth\GoogleLoginController;
// use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LoginController as ApiLoginController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\FCMTokenController;
use App\Http\Controllers\Api\PurchaseItemController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\ProfitReportController;
use App\Http\Controllers\Api\ProductionReportController;
use App\Http\Controllers\Api\SalesReportController;
use App\Http\Controllers\Api\StockReportController;
use App\Http\Controllers\Api\CollectableController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\Api\ProductionController;
use App\Http\Controllers\Api\ProductionEntryController;
use App\Http\Controllers\Api\ProductionTypeController;
use App\Http\Controllers\Api\OfflineSalesSyncController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\StockTransferController;
use App\Http\Controllers\Api\ProductPermissionController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\PlanAccessController;
use App\Http\Controllers\Api\HardwareOrderController;
use App\Http\Controllers\Api\BarcodeController;
use App\Http\Controllers\Api\HardwareProductController;
use App\Http\Controllers\Api\ProductStockController;
use App\Http\Controllers\Api\DebtorApiController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
Route::prefix('hardware-orders')->group(function () {

    // Create order and initialize Paystack
    Route::post('/initialize', [
        HardwareOrderController::class,
        'initializePayment'
    ]);

    // Verify Paystack payment
    Route::get('/verify/{reference}', [
        HardwareOrderController::class,
        'verifyPayment'
    ]);

});


Route::get('/admin/orders', [HardwareOrderController::class, 'adminIndex'])
    ->middleware('throttle:30,1');


Route::post('/forgot-password', [
    PasswordResetController::class,
    'sendResetLink',
])->middleware('throttle:5,1');

Route::post('/reset-password', [
    PasswordResetController::class,
    'resetPassword',
])->middleware('throttle:5,1');


Route::post('/register', [RegisterController::class, 'register']);
Route::post('/google-login', [GoogleLoginController::class, 'googleLogin']);
Route::post('/login', [ApiLoginController::class, 'login']);


    Route::get('/subscription/plans', [SubscriptionController::class, 'plans']);

    Route::post('/subscription/initialize', [SubscriptionController::class, 'initialize']);
    Route::get('/subscription/verify/{reference}', [SubscriptionController::class, 'verify']);
    
    Route::post('/email/resend', [RegisterController::class, 'resendVerification']);

// ACCOUNT: never blocked by subscription
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/email/verify-otp', [EmailVerificationController::class, 'verifyOtp']);
    Route::post('/email/resend-otp', [EmailVerificationController::class, 'resendOtp']);
    Route::get('/plan-access', [PlanAccessController::class, 'index']);
    Route::post('/logout', [ApiLoginController::class, 'logout']);

    Route::middleware('restricted')->group(function () {
        Route::get('/user', function (Request $request) {
            return $request->user();
        });
        Route::get('/plan', [PlanController::class, 'index']);
        Route::get('/profile', [AdminController::class, 'editProfile']);
        Route::put('/profile/update', [AdminController::class, 'updateProfile']);
        Route::post('/fcm-token', [FCMTokenController::class, 'saveFcmToken']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
        Route::delete('/notifications', [NotificationController::class, 'destroyAll']);
    });
});

// FREE TO VIEW when expired
Route::middleware(['auth:sanctum', 'restricted', 'subscription:view'])->group(function () {
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard']);
    Route::get('/shops', [ShopController::class, 'index']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::get('categories/{categoryId}/products', [PurchaseItemController::class, 'getProductsByCategory']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/search/suggestions', [ProductController::class, 'searchSuggestions']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::get('/products/{id}/stock', [ProductController::class, 'getStock']);
    Route::get('/product-stock', [ProductStockController::class, 'index']);
    Route::get('/barcode/product/{barcode}', [BarcodeController::class, 'getProduct']);

    // sales and receipts
    Route::get('cashier/home', [PurchaseItemController::class, 'index']);
    Route::get('cashier/sales', [PurchaseItemController::class, 'cashiersales']);
    Route::get('manager/sales', [PurchaseItemController::class, 'managersales']);
    Route::get('admin/sales', [PurchaseItemController::class, 'allSales']);
    Route::get('/admin/sales-page', [AdminController::class, 'salesPage']);
    Route::get('/admin/filter-sales', [AdminController::class, 'filterSales']);
    Route::get('receipts/search', [PurchaseItemController::class, 'searchReceipt']);
    Route::get('receipts/{id}', [PurchaseItemController::class, 'showReceipt']);

    // invoices (specific routes before {id})
    Route::get('/invoices/create', [InvoiceController::class, 'create']);
    Route::get('/invoices', [InvoiceController::class, 'owing']);
    Route::get('/invoices/search', [InvoiceController::class, 'search']);
    Route::get('/invoices/receivables', [InvoiceController::class, 'receivables']);
    Route::get('/invoices/{id}', [InvoiceController::class, 'show']);
    Route::get('/invoices/{id}/preview', [InvoiceController::class, 'preview']);
    Route::get('/invoices/{id}/download', [InvoiceController::class, 'download']);

    // customers
    Route::get('/customers', [CustomerController::class, 'index']);
    Route::get('/customers/search', [CustomerController::class, 'search']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);

    // expenses
    Route::get('admin/expenses', [ExpenseController::class, 'index']);
    Route::get('cashier/expenses', [ExpenseController::class, 'indexcash']);
    Route::get('manager/expenses', [ExpenseController::class, 'indexmanager']);
});

// LIMITED PER DAY when expired (shared with the website)
Route::middleware(['auth:sanctum', 'restricted'])->group(function () {

    // SALES: 10 a day
    Route::middleware('subscription:sales,10')->group(function () {
        Route::post('purchase-items', [PurchaseItemController::class, 'store']);
        Route::post('/products/{id}/sell', [ProductController::class, 'sellProduct']);
    });

    // PRODUCTS AND CATEGORIES: 3 a day
    Route::middleware('subscription:products,3')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{id}', [CategoryController::class, 'update']);
    });

    // CUSTOMERS: 3 a day
    Route::middleware('subscription:customers,3')->group(function () {
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::put('/customers/{id}', [CustomerController::class, 'update']);
    });

    // EXPENSES: 3 a day
    Route::middleware('subscription:expenses,3')->group(function () {
        Route::post('admin/expenses', [ExpenseController::class, 'store']);
        Route::post('cashier/expenses', [ExpenseController::class, 'storecash']);
        Route::post('manager/expenses', [ExpenseController::class, 'storemanager']);
    });

    // INVOICES AND PAYMENTS: 3 a day
    Route::middleware('subscription:invoices,3')->group(function () {
        Route::post('/invoices', [InvoiceController::class, 'store']);
        Route::post('/invoices/{id}/payment', [InvoiceController::class, 'updatePayment']);
        Route::post('/invoices/{id}/mark-paid', [InvoiceController::class, 'markPaid']);
    });
});

// LOCKED when expired
Route::middleware(['auth:sanctum', 'restricted', 'subscription'])->group(function () {

    // debtor report
    Route::get('/', [DebtorApiController::class, 'index']);
    Route::get('/data', [DebtorApiController::class, 'data']);
    Route::get('/pdf', [DebtorApiController::class, 'pdf']);

    // downloads, import, offline sync
    Route::get('/product-stock/download', [ProductStockController::class, 'download']);
    Route::post('/products/import', [ProductController::class, 'import']);
    Route::post('admin/sales/sync', [OfflineSalesSyncController::class, 'sync']);

    // deletes
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    Route::delete('/admin/sales/{id}', [AdminController::class, 'deleteSale']);
    Route::delete('purchase-items/{id}', [PurchaseItemController::class, 'destroy']);
    Route::delete('/invoices/{id}', [InvoiceController::class, 'destroy']);
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy']);
    Route::delete('admin/expenses/{id}', [ExpenseController::class, 'destroy']);
    Route::delete('cashier/expenses/{id}', [ExpenseController::class, 'destroycash']);
    Route::delete('manager/expenses/{id}', [ExpenseController::class, 'destroymanager']);

    // shops and stock transfers
    Route::post('/shops', [ShopController::class, 'store']);
    Route::put('/shops/{id}', [ShopController::class, 'update']);
    Route::delete('/shops/{id}', [ShopController::class, 'destroy']);
    Route::post('/stock-transfers', [StockTransferController::class, 'store']);
    Route::get('/stock-transfers/shops', [StockTransferController::class, 'shops']);
    Route::get('/stock-transfers/products', [StockTransferController::class, 'products']);
    Route::get('/stock-transfers/categories', [StockTransferController::class, 'categories']);
    Route::get('/shops/{shopId}/products', [StockTransferController::class, 'getProductsByShop']);

    // staff, roles, permissions
    Route::get('/product-permissions', [ProductPermissionController::class, 'index']);
    Route::post('/product-permissions/grant', [ProductPermissionController::class, 'grantAccess']);
    Route::post('/product-permissions/revoke', [ProductPermissionController::class, 'revokeAccess']);
    Route::get('/admin/register-form', [AdminController::class, 'showRegisterForm']);
    Route::post('/admin/store-staff', [AdminController::class, 'storeStaff']);
    Route::get('/admin/users', [RoleController::class, 'index']);
    Route::patch('/admin/users/{id}/role', [RoleController::class, 'updateRole']);
    Route::delete('/admin/users/{id}', [RoleController::class, 'deleteUser']);
    Route::patch('/admin/users/{id}/shop', [RoleController::class, 'updateShop']);
    Route::patch('/admin/users/{id}/toggle-restrict', [RoleController::class, 'toggleRestrict']);

    Route::prefix('admin')->group(function () {
        // collectables and reports
        Route::get('collectables', [CollectableController::class, 'index']);
        Route::get('collectables/download', [CollectableController::class, 'downloadPdf']);
        Route::get('reports/profit-loss', [ProfitReportController::class, 'profitLoss']);
        Route::get('reports/profit-loss/goods-pdf', [ProfitReportController::class, 'downloadProfitGoodsPdf']);
        Route::get('reports/production', [ProductionReportController::class, 'productionReport']);
        Route::get('reports/production/pdf', [ProductionReportController::class, 'productionReportPdf']);
        Route::get('reports/sales', [SalesReportController::class, 'index']);
        Route::get('reports/sales/pdf', [SalesReportController::class, 'downloadPdf']);
        Route::get('reports/stock', [StockReportController::class, 'index']);
        Route::get('reports/stock/pdf', [StockReportController::class, 'downloadPdf']);

        // production
        Route::get('production', [ProductionController::class, 'index']);
        Route::get('production/create', [ProductionController::class, 'create']);
        Route::post('production', [ProductionController::class, 'store']);
        Route::patch('production/{production}/status', [ProductionController::class, 'updateStatus']);
        Route::get('production-entries', [ProductionEntryController::class, 'index']);
        Route::get('production-entries/{production}', [ProductionEntryController::class, 'show']);
        Route::get('production-entries/{production}/fill', [ProductionEntryController::class, 'fill']);
        Route::get('production-entries/{production}/edit', [ProductionEntryController::class, 'edit']);
        Route::post('production-entries/{productionId}', [ProductionEntryController::class, 'store']);
        Route::put('production-entries/{productionId}', [ProductionEntryController::class, 'update']);
        Route::delete('production-entries/{id}', [ProductionEntryController::class, 'destroy']);
        Route::get('production-types', [ProductionTypeController::class, 'index']);
        Route::post('production-types', [ProductionTypeController::class, 'store']);
        Route::delete('production-types/{id}', [ProductionTypeController::class, 'destroy']);
    });
});

// PUBLIC webhooks and hardware products
Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'receive']);


Route::post('/paystack/webhook', [SubscriptionController::class, 'webhook']);

// HARDWARE PRODUCTS ROUTES
Route::get('/hardware-products', [HardwareProductController::class, 'index']);
Route::post('/hardware-products', [HardwareProductController::class, 'store']);
Route::get('/hardware-products/{id}', [HardwareProductController::class, 'show']);
Route::apiResource('hardware-products', HardwareProductController::class);