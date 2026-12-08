<?php

use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProductsExport;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseItemController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductPermissionController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\ProfitReportController;
use App\Http\Controllers\ProductionTypeController;
use App\Http\Controllers\ProductionReportController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProductionEntryController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Auth\ProductKeyController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\CollectableController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\DebtorController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\Api\Auth\PasswordResetController;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC (no login)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return view('welcome');
});
Route::view('/privacy-policy', 'privacy')->name('privacy');
Route::get('/app/reset-password/{token}', [PasswordResetController::class, 'showAppResetLanding'])->name('app.password.reset');
Route::get('/admin/plan', [PlanController::class, 'index'])->name('plans.index');
Route::get('/subscription-expired', function () {
    return view('subscription.expired');
});
Route::post('/free-mode', function () {
    session(['free_mode' => now('Africa/Lagos')->toDateString()]);

    return redirect('/home');
})->middleware('auth')->name('free.mode');
Route::get('/invoice/share/{invoice}', [InvoiceController::class, 'share'])->name('invoice.share')->middleware('signed');

/*
|--------------------------------------------------------------------------
| 2. ACCOUNT (login only, never blocked by subscription)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // payment
    Route::get('/pricing', function () {
        return view('pricing');
    });
    Route::get('/subscribe/{plan}/{billing}', [SubscriptionController::class, 'pay'])->name('subscribe.plan');
    Route::get('/payment/callback', [SubscriptionController::class, 'callback'])->name('payment.callback');

    // email verification and product key
    Route::get('/email/verify', [EmailVerificationController::class, 'show'])->name('verification.notice');
    Route::post('/email/verify-otp', [EmailVerificationController::class, 'verifyOtp'])->name('verification.otp');
    Route::post('/email/resend-otp', [EmailVerificationController::class, 'resendOtp'])->name('verification.otp.resend');
    Route::get('/show-product-key', [ProductKeyController::class, 'show'])->name('product.key.form');
    Route::post('/verify-product-key', [ProductKeyController::class, 'verify'])->name('product.key.check');

    // profile
    Route::get('/admin/profile', [AdminController::class, 'editProfile'])->name('admin.profile');
    Route::post('/admin/profile/update', [AdminController::class, 'updateProfile'])->name('admin.profile.update');
    Route::get('/manager/profile', [ManagerController::class, 'editProfile'])->name('manager.profile');
    Route::post('/manager/profile/update', [ManagerController::class, 'updateProfile'])->name('manager.profile.update');

    // support and notifications
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('user.notifications')->middleware('restricted');
    Route::get('/notifications/{notification}/mark-read', [NotificationController::class, 'markAsRead'])->name('notifications.markAsRead');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.delete');
});

// Must stay below the custom verification routes above
Auth::routes(['verify' => true]);

/*
|--------------------------------------------------------------------------
| 3. SUPERADMIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'superadmin'])->group(function () {
    Route::get('/superadmin-dashboard', [SuperAdminController::class, 'dashboard'])->name('superadmin.dashboard');
    Route::get('/create-admin', [SuperAdminController::class, 'create'])->name('superadmin.create');
    Route::post('/create-admin', [SuperAdminController::class, 'store'])->name('superadmin.store');
    Route::get('/superadmin/subscriptions', [SuperAdminController::class, 'subscriptions'])->name('superadmin.subscriptions');
});

/*
|--------------------------------------------------------------------------
| 4. FREE TO VIEW when expired
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'restricted', 'subscription:view'])->group(function () {
    // dashboards
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home')->middleware('verified');
    Route::get('/admin-dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard')->middleware('role:admin');
    Route::get('/manager-dashboard', [ManagerController::class, 'dashboard'])->name('manager.dashboard')->middleware('role:manager');
    Route::get('/admin', [AdminController::class, 'index'])->middleware('role:admin');

    // products and lookups
    Route::get('/inventory/products', [ProductStockController::class, 'index'])->name('inventory.products');
    Route::get('/manager/products', [ManagerController::class, 'viewProducts'])->name('manager.product');
    Route::get('/products/by-category/{categoryId}', [ProductController::class, 'getByCategory']);
    Route::get('/products/search-suggestions', [ProductController::class, 'searchSuggestions']);
    Route::get('/products/search', [ProductController::class, 'liveSearch'])->name('products.live-search');
    Route::get('/products/{id}/price', function ($id) {
        $product = \App\Models\Product::findOrFail($id);

        return response()->json(['cost_price' => $product->cost_price]);
    });
    Route::get('/api/product-stock/{id}', [ProductController::class, 'getStock']);
    Route::get('/purchaseitem/products/{categoryId}', [PurchaseItemController::class, 'getProductsByCategory']);
    Route::get('/get-product/{barcode}', [BarcodeController::class, 'getProductName']);
    Route::get('/get-product-name/{barcode}', [BarcodeController::class, 'getProductName']);
    Route::get('/barcode-Admin', function () {
        return view('barcode-manager');
    })->name('barcode.manager');
    Route::get('/barcode-Manager', function () {
        return view('manager.barcode');
    })->name('manager.barcode');

    // sales history and receipts
    Route::get('/admin/sales', [AdminController::class, 'salespage'])->name('admin.sales');
    Route::get('/admin/filter-sales', [AdminController::class, 'filterSales'])->name('admin.sales.filter');
    Route::get('/manager/sales', [PurchaseItemController::class, 'managersales'])->name('manage.sales');
    Route::get('/cashiersales', [PurchaseItemController::class, 'cashiersales'])->name('cashier.home-sales');
    Route::get('/purchaseitem/receipt/{id}', [PurchaseItemController::class, 'showReceipt'])->name('purchaseitem.receipt');
    Route::get('/receipt/search', [PurchaseItemController::class, 'searchReceipt'])->name('receipt.search');

    // invoices
    Route::get('/admin/invoices/{invoice}/preview', [InvoiceController::class, 'preview'])->name('admin.invoices.preview');
    Route::get('/admin/invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('admin.invoices.download');
    Route::get('/admin/receivables', [InvoiceController::class, 'receivables'])->name('admin.invoices.receivables');
    Route::get('/cashier/receivables', [InvoiceController::class, 'receivablesforcash'])->name('cashier.invoices.receivables');
    Route::get('/cashier/invoice/search', [InvoiceController::class, 'searchCashierCustomerInvoices'])->name('invoices.search');
    Route::get('/admin/invoice/search', [InvoiceController::class, 'searchCustomerInvoices'])->name('invoice.search')->middleware('role:admin');
    Route::get('/admin/invoices/owing', [InvoiceController::class, 'owing'])->name('admin.invoices.owing')->middleware('role:admin');
    Route::get('/manager/invoices/owing', [InvoiceController::class, 'owing'])->name('manager.invoices.owing')->middleware('role:manager');
    Route::get('/cashier/invoices/owing', [InvoiceController::class, 'owing'])->name('cashier.invoices.owing')->middleware('role:cashier');

    // expense lists
    Route::get('/Adminexpenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/Cashierexpense', [ExpenseController::class, 'indexcash'])->name('cashierexpense.index');
    Route::get('/Managerexpense', [ExpenseController::class, 'indexmanager'])->name('managerexpense.index');
});

/*
|--------------------------------------------------------------------------
| 5. LIMITED PER DAY when expired
| Opening a page is free, only saving counts.
|--------------------------------------------------------------------------
*/

// SALES: 10 a day
Route::post('/purchaseitem/store', [PurchaseItemController::class, 'store'])
    ->name('purchaseitem.store')
    ->middleware(['auth', 'restricted', 'subscription:sales,10']);

// PRODUCTS AND CATEGORIES: 3 saves a day (shared)
Route::middleware(['auth', 'restricted', 'subscription:products,3'])->group(function () {
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create')->middleware('admin');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{id}', [CategoryController::class, 'show'])->name('categories.show');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
});

// CUSTOMERS: 3 saves a day
Route::middleware(['auth', 'restricted'])->group(function () {
    Route::get('/customers', [CustomerController::class, 'index'])->name('cashier.customers.index')->middleware('subscription:view');
    Route::post('/customers', [CustomerController::class, 'store'])->name('cashier.customers.store')->middleware('subscription:customers,3');

    Route::get('/admin/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('admin.customers.edit')->middleware('subscription:view');
    Route::put('/admin/customers/{customer}', [CustomerController::class, 'update'])->name('admin.customers.update')->middleware('subscription:customers,3');

    foreach (['admin', 'manager'] as $role) {
        Route::get("/$role/customers", [CustomerController::class, 'index'])->name("$role.customers.index")->middleware(["role:$role", 'subscription:view']);
        Route::post("/$role/customers", [CustomerController::class, 'store'])->name("$role.customers.store")->middleware(["role:$role", 'subscription:customers,3']);
    }
});

// EXPENSES: 3 a day
Route::middleware(['auth', 'restricted', 'subscription:expenses,3'])->group(function () {
    Route::get('/Adminexpenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/Adminexpenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/Cashierexpenses/create', [ExpenseController::class, 'createcash'])->name('cashierexpense.create');
    Route::post('/Cashierexpenses', [ExpenseController::class, 'storecash'])->name('cashierexpense.store');
    Route::get('/Managerexpenses/create', [ExpenseController::class, 'createmanager'])->name('managerexpense.create');
    Route::post('/Managerexpenses', [ExpenseController::class, 'storemanager'])->name('managerexpense.store');
});

// INVOICES AND PAYMENTS: 3 a day
Route::middleware(['auth', 'restricted'])->group(function () {
    foreach (['admin', 'manager', 'cashier'] as $role) {
        $edit = $role === 'cashier' ? 'editPaymentcash' : 'editPayment';
        $update = $role === 'cashier' ? 'updatePaymentcash' : 'updatePayment';

        Route::prefix($role)->middleware(["role:$role", 'subscription:invoices,3'])->group(function () use ($role, $edit, $update) {
            Route::get('/invoices/create', [InvoiceController::class, 'create'])->name("$role.invoices.create");
            Route::post('/invoices', [InvoiceController::class, 'store'])->name("$role.invoices.store");
            Route::get('/invoices/{invoice}/edit-payment', [InvoiceController::class, $edit])->name("$role.invoices.edit-payment");
            Route::post('/invoices/{invoice}/update-payment', [InvoiceController::class, $update])->name("$role.invoices.update-payment");
        });
    }

    Route::post('/admin/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid'])
        ->name('admin.invoices.mark-paid')
        ->middleware(['role:admin', 'subscription:invoices,3']);
});

/*
|--------------------------------------------------------------------------
| 6. LOCKED when expired
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'restricted', 'subscription'])->group(function () {

    // reports, PDFs, exports, import
    Route::get('/debtors-log', [DebtorController::class, 'index'])->name('debtors.index');
    Route::get('/debtors-log/data', [DebtorController::class, 'data'])->name('debtors.data');
    Route::get('/debtors-log/pdf', [DebtorController::class, 'pdf'])->name('debtors.pdf');
    Route::get('/products/export', function () {
        return Excel::download(new ProductsExport, 'products.xlsx');
    })->name('products.export');
    Route::post('/products/import', [ProductController::class, 'import'])->name('products.import');
    Route::get('/inventory/products/download', [ProductStockController::class, 'download'])->name('inventory.products.download');
    Route::get('/admin/collectables', [CollectableController::class, 'index'])->name('admin.collectables');
    Route::get('/collectables/pdf', [CollectableController::class, 'downloadPdf'])->name('admin.collectables.pdf');
    Route::get('/admin/report/sales-report', [SalesReportController::class, 'index'])->name('admin.report.sales_report')->middleware('admin');
    Route::get('/admin/reports/sales-report/pdf', [SalesReportController::class, 'downloadPdf'])->name('admin.report.sales_report.pdf');
    Route::get('/admin/reports/stock', [StockReportController::class, 'index'])->name('admin.report.stock_report');
    Route::get('/admin/stock-report/pdf', [StockReportController::class, 'downloadPdf'])->name('admin.stock.report.pdf');
    Route::get('/admin/report/profit-loss', [ProfitReportController::class, 'profitLoss'])->name('admin.report.profit_loss');
    Route::get('/admin/report/profit-loss/download', [ProfitReportController::class, 'downloadProfitGoodsPdf'])->name('admin.report.profit_loss.download');
    Route::get('/reports/production', [ProductionReportController::class, 'productionReport'])->name('admin.report.production_report');
    Route::get('/reports/production/pdf', [ProductionReportController::class, 'productionReportPdf'])->name('admin.report.pdf.production_report.pdf');

    // deletes
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::delete('/admin/sales/{id}', [PurchaseItemController::class, 'destroy'])->name('admin.sales.destroy')->middleware('role:admin');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('cashier.customers.destroy');
    Route::delete('/admin/customers/{customer}', [CustomerController::class, 'destroy'])->name('admin.customers.destroy')->middleware('role:admin');
    Route::delete('/manager/customers/{customer}', [CustomerController::class, 'destroy'])->name('manager.customers.destroy')->middleware('role:manager');
    Route::delete('/Adminexpenses/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::delete('/Cashierexpenses/{id}', [ExpenseController::class, 'destroycash'])->name('cashierexpense.destroy');
    Route::delete('/Managerexpenses/{id}', [ExpenseController::class, 'destroymanager'])->name('managerexpense.destroy');
    Route::delete('/admin/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('admin.invoices.destroy')->middleware('role:admin');
    Route::delete('/admin/invoice/delete/{invoice}', [InvoiceController::class, 'deleteInvoice'])->name('invoice.delete')->middleware('role:admin');

    // staff, roles, permissions
    Route::get('/admin/register', [AdminController::class, 'showRegisterForm'])->name('admin.register')->middleware('admin');
    Route::post('/admin/register', [AdminController::class, 'storeStaff'])->name('admin.storeStaff')->middleware('admin');
    Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser'])->name('admin.deleteUser')->middleware('admin');
    Route::patch('/admin/users/{id}/toggle-restrict', [AdminController::class, 'toggleRestrict'])->name('users.toggle-restrict')->middleware('admin');
    Route::get('/admin/manage-roles', [RoleController::class, 'index'])->name('admin.manage_roles')->middleware('role:admin');
    Route::patch('/admin/update-role/{id}', [RoleController::class, 'updateRole'])->name('admin.updateRole')->middleware('role:admin');
    Route::get('/manager/register', [ManagerController::class, 'showRegisterForm'])->name('manager.register')->middleware('role:manager');
    Route::post('/manager/register', [ManagerController::class, 'storeStaff'])->name('manager.storeStaff')->middleware('role:manager');
    Route::get('/manager/manage-roles', [ManagerController::class, 'role'])->name('manager.manage_role')->middleware('role:manager');
    Route::patch('/manager/update-role/{id}', [ManagerController::class, 'updateRole'])->name('manager.updateRole')->middleware('role:manager');
    Route::get('/admin/manager-permissions', [ProductPermissionController::class, 'show'])->name('admin.manager-permissions')->middleware('admin');
    Route::post('/admin/grant-product-access', [ProductPermissionController::class, 'grantAccess'])->name('admin.give-product-access')->middleware('admin');
    Route::post('/admin/revoke-product-access', [ProductPermissionController::class, 'revokeAccess'])->name('admin.revoke-product-access')->middleware('admin');

    // units
    Route::get('/admin/units', [UnitController::class, 'index'])->name('admin.units.index');
    Route::post('/admin/units', [UnitController::class, 'store'])->name('admin.units.store');
    Route::delete('/admin/units/{id}', [UnitController::class, 'destroy'])->name('admin.units.destroy');

    // shops and stock transfers
    Route::get('/shops/create', [ShopController::class, 'index'])->name('shops.create');
    Route::post('/shops', [ShopController::class, 'store'])->name('shops.store');
    Route::get('/shops/{id}/edit', [ShopController::class, 'edit'])->name('shops.edit');
    Route::put('/shops/{id}', [ShopController::class, 'update'])->name('shops.update');
    Route::delete('/shops/{id}', [ShopController::class, 'destroy'])->name('shops.destroy');
    Route::get('/stock-transfers/create', [StockTransferController::class, 'create'])->name('stock-transfers.create');
    Route::post('/stock-transfers', [StockTransferController::class, 'store'])->name('stock-transfers.store');
    Route::get('/products-by-shop/{shopId}', [StockTransferController::class, 'getProductsByShop']);

    // production
    Route::get('/production-type', [ProductionTypeController::class, 'index'])->name('admin.production_type.index');
    Route::get('/production-type/create', [ProductionTypeController::class, 'create'])->name('admin.production_type.create');
    Route::post('/production-type/store', [ProductionTypeController::class, 'store'])->name('admin.production_type.store');
    Route::delete('/production-type/{id}', [ProductionTypeController::class, 'destroy'])->name('admin.production.destroy');
    Route::get('/productions', [ProductionController::class, 'index'])->name('admin.production.index');
    Route::get('/productions/create', [ProductionController::class, 'create'])->name('admin.production.create');
    Route::post('/productions/store', [ProductionController::class, 'store'])->name('admin.production.store');
    Route::put('/production/{production}/status', [ProductionController::class, 'updateStatus'])->name('admin.production.status');
    Route::get('/production-entries/{production}/fill', [ProductionEntryController::class, 'fill'])->name('admin.production_entries.fill');
    Route::get('/production-entries/{production}/edit', [ProductionEntryController::class, 'edit'])->name('admin.production_entries.edit');
    Route::post('/production-entries/{production}', [ProductionEntryController::class, 'store']);
    Route::post('/production-entries/{productionId}/update', [ProductionEntryController::class, 'update'])->name('admin.production_entries.update');
    Route::get('/admin/production-entries', [ProductionEntryController::class, 'index'])->name('admin.production_entries.index');
    Route::get('/admin/production-entries/{production}', [ProductionEntryController::class, 'show'])->name('admin.production_entries.show');
    Route::post('/admin/production-entries/{production}', [ProductionEntryController::class, 'store'])->name('admin.production_entries.store');
});