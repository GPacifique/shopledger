<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShopAdminController;
use App\Http\Controllers\BusinessOwnerController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\AccountantController;
use App\Http\Controllers\SystemAdminController;
use App\Http\Controllers\LanguageController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WaiterController;
use App\Http\Controllers\DocumentVerificationController;
use App\Http\Controllers\OtherIncomeController;
use App\Http\Controllers\IncomeCategoryController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\PrintSettingsController;
use App\Http\Controllers\AdminSubscriptionController;
use App\Http\Controllers\ShopSubscriptionController;
use App\Http\Controllers\SubscriptionNotificationController;
 Route::resource('purchases', PurchaseController::class);

Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active', 'shop.roles:shop_admin,seller,cashier'])
    ->prefix('pos')
    ->name('pos.')
    ->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
        Route::get('/sales/{sale}/export', [SaleController::class, 'export'])->name('sales.export');

        Route::post('/checkout', [PosController::class, 'checkout'])
            ->middleware('throttle:60,1')
            ->name('checkout');
    });

Route::prefix('buyer')->name('buyer.')->group(function () {
    Route::get('dashboard', [BuyerController::class, 'dashboard'])->name('dashboard');
});

Route::get('/documents/verify/{uuid}', [DocumentVerificationController::class, 'show'])
    ->middleware('signed')
    ->name('documents.verify');

Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])->group(function () {
    Route::post('shops/{shop}/waiter/orders', [WaiterController::class, 'storeOrder'])
        ->name('waiter.orders.store');

    Route::patch('shops/{shop}/waiter/orders/{order}/status', [WaiterController::class, 'updateStatus'])
        ->name('waiter.orders.status');

    Route::get('shops/{shop}/waiter/orders/{order}/bill', [WaiterController::class, 'downloadBill'])
        ->name('waiter.orders.bill');

    Route::get('shops/{shop}/waiter/orders/{order}/receipt', [WaiterController::class, 'printOrder'])
        ->name('waiter.orders.receipt');
});
Route::middleware('auth')->get(
    '/shop-assignment-required',
    function () {
        return view('shop.assignment-required');
    }
)->name('shop.assignment.required');
Route::get('/reports/purchases', [ReportController::class, 'purchases'])
    ->name('reports.purchases');
Route::middleware('auth')->post(
    '/notifications/{notification}/read',
    [SubscriptionNotificationController::class, 'markRead']
)->name('notifications.read');

Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])
        ->name('pos.index');
});

Route::middleware(['auth', 'verified', 'shop.approved'])
    ->middleware('subscription.active')
    ->prefix('reports')
    ->name('reports.')
    ->group(function () {

        Route::get('/', [ReportController::class, 'index'])
            ->name('index');

        Route::get('/daily', [ReportController::class, 'daily'])
            ->name('daily');

        Route::get('/weekly', [ReportController::class, 'weekly'])
            ->name('weekly');

        Route::get('/monthly', [ReportController::class, 'monthly'])
            ->name('monthly');

        Route::get('/yearly', [ReportController::class, 'yearly'])
            ->name('yearly');

        Route::get('/sales', [ReportController::class, 'sales'])
            ->name('sales');
   Route::get('purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
   Route::put('purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
        Route::get('/purchases', [ReportController::class, 'purchases'])
            ->name('purchases');
             Route::get('/purchases', [ReportController::class, 'edit'])
            ->name('purchases.edit');

        Route::get('/expenses', [ReportController::class, 'expenses'])
            ->name('expenses');

        Route::get('/other-income', [ReportController::class, 'otherIncome'])
            ->name('other-income');

        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])
            ->name('profit-loss');


        /*
        |--------------------------------------------------------------------------
        | REPORT EXPORTS
        |--------------------------------------------------------------------------
        */

        Route::get('/export/pdf', [ReportController::class, 'exportPdf'])
            ->name('export.pdf');

        Route::get('/export/excel', [ReportController::class, 'exportExcel'])
            ->name('export.excel');

        Route::get('/export/csv', [ReportController::class, 'exportCsv'])
            ->name('export.csv');
    });
Route::get('/products/export', [ProductController::class, 'export'])
    ->middleware(['auth', 'verified', 'shop.approved', 'subscription.active', 'role:shop_admin,seller'])
    ->name('products.export');

Route::post('/products/import', [ProductController::class, 'import'])
    ->middleware(['auth', 'verified', 'shop.approved', 'subscription.active', 'role:shop_admin'])
    ->name('products.import');

Route::get('/products/import/template', [ProductController::class, 'importTemplate'])
    ->middleware(['auth', 'verified', 'shop.approved', 'subscription.active', 'role:shop_admin,seller'])
    ->name('products.import.template');
Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active', 'role:shop_admin,seller'])->group(function () {

    Route::resource('expenses', ExpenseController::class);

    Route::patch(
        'expenses/{expense}/toggle-status',
        [ExpenseController::class, 'toggleStatus']
    )->name('expenses.toggle-status');

    Route::get(
        'expenses/{expense}/download',
        [ExpenseController::class, 'download']
    )->name('expenses.download');
});
Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active', 'role:shop_admin,accountant'])->group(function () {
    Route::resource('other_incomes', OtherIncomeController::class);
    Route::resource('income_categories', IncomeCategoryController::class);
    Route::patch(
        'income_categories/{incomeCategory}/toggle-status',
        [IncomeCategoryController::class, 'toggleStatus']
    )->name('income_categories.toggle-status');
});

Route::get('/shops/{shop}/orders/{order}/bill', [WaiterController::class, 'downloadBill'])
    ->middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])
    ->name('shops.orders.bill.download');

Route::get('/shops/{shop}/orders/{order}/print', [WaiterController::class, 'printOrder'])
    ->middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])
    ->name('shops.orders.print');

Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])->group(function () {

    Route::prefix('shops/{shop}')->name('shops.')->group(function () {
Route::get('orders/take', [OrderController::class, 'create'])
    ->name('orders.waiter');
        Route::get('waiter-dashboard', [WaiterController::class, 'dashboard'])
            ->name('waiter.dashboard');

        Route::get('orders', [OrderController::class, 'index'])
            ->name('orders.index');

        Route::get('orders/notifications', [OrderController::class, 'notifications'])
            ->middleware('throttle:30,1')
            ->name('orders.notifications');

        Route::get('orders/{order}', [OrderController::class, 'show'])
            ->name('orders.show');

        Route::post('orders', [OrderController::class, 'store'])
            ->name('orders.store');

        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->name('orders.cancel');

        Route::post('orders/{order}/approve', [OrderController::class, 'approve'])
            ->name('orders.approve');

        Route::post('orders/{order}/reject', [OrderController::class, 'reject'])
            ->name('orders.reject');
    });

});
Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])->group(function () {
    Route::prefix('shops/{shop}')->name('shops.')->group(function () {

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

        // waiter actions
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

        // seller actions
        Route::post('orders/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
        Route::post('orders/{order}/reject', [OrderController::class, 'reject'])->name('orders.reject');
    });
});


Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])->group(function () {
    Route::prefix('shops/{shop}')->name('shops.')->group(function () {

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])
            ->name('orders.status');

        Route::post('orders/{order}/payments', [OrderController::class, 'recordPayment'])
            ->name('orders.payments.store');
    });
});



Route::middleware(['auth', 'verified','role:system_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/settings', [SystemAdminController::class, 'settings'])->name('settings');
    Route::get('/shops', [SystemAdminController::class, 'shopsIndex'])->name('shops.index');
    Route::get('/shops/create', [SystemAdminController::class, 'createShop'])->name('shops.create');
    Route::post('/shops', [SystemAdminController::class, 'storeShop'])->name('shops.store');
    Route::put('/settings', [SystemAdminController::class, 'updateSettings'])->name('settings.update');
    Route::resource('subscription-plans', SubscriptionPlanController::class)
        ->parameters(['subscription-plans' => 'subscriptionPlan'])
        ->except(['show']);
    Route::post('/shops/{shop}/subscription', [AdminSubscriptionController::class, 'assignPlan'])->name('shops.subscription.assign');
    Route::post('/subscriptions/{subscription}/payments', [AdminSubscriptionController::class, 'recordPayment'])->name('subscriptions.payments.store');
    Route::post('/subscriptions/{subscription}/extend', [AdminSubscriptionController::class, 'extend'])->name('subscriptions.extend');
    Route::post('/subscriptions/{subscription}/plan', [AdminSubscriptionController::class, 'changePlan'])->name('subscriptions.plan.update');
    Route::post('/subscriptions/{subscription}/suspend', [AdminSubscriptionController::class, 'suspend'])->name('subscriptions.suspend');
    Route::post('/subscriptions/{subscription}/reactivate', [AdminSubscriptionController::class, 'reactivate'])->name('subscriptions.reactivate');
});
Route::get('/contact', function () {
    return view('contact');
})->name('contact');

Route::get('/subscription/expired', [\App\Http\Controllers\ShopSubscriptionController::class, 'expired'])
    ->middleware(['auth', 'verified'])
    ->name('shop.subscription.expired');

Route::get('/shop/subscription', [ShopSubscriptionController::class, 'index'])
    ->middleware(['auth', 'verified', 'role:shop_admin', 'shop.approved'])
    ->name('shop.subscriptions.index');

// Language Switch Route
Route::get('/language/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = Auth::user();

    if ($user->role === 'business_owner') {
        return redirect()->route('business.dashboard');
    }

    // System admin dashboard
    if ($user->role === 'system_admin') {
        return redirect()->route('admin.dashboard');
    }
//waiter dashboard
if ($user->role==='waiter'){
    return redirect()->route('shops.waiter.dashboard', ['shop' => auth()->user()->shop]);
    }
    // Shop admin dashboard
    if ($user->role === 'shop_admin') {
        return redirect()->route('shop.dashboard');
    }
//cashier Dashboard
if ($user->role === 'cashier') {
        return redirect()->route('cashier.dashboard');
    }
    // Seller dashboard
    if ($user->role === 'seller') {
        return redirect()->route('seller.dashboard');
    }
    //buyer dashboard
    if ($user->role === 'buyer') {
        return redirect()->route('buyer.dashboard');
    }

    // Accountant dashboard
    if ($user->role === 'accountant') {
        return redirect()->route('accountant.dashboard');
    }

    // User with pending shop or no shop - show under review
    $shop = $user->shop;
    return view('dashboard.user', compact('shop'));
})->middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])->name('dashboard');

Route::middleware(['auth', 'verified', RoleMiddleware::class.':business_owner'])->prefix('business')->name('business.')->group(function () {
    Route::get('/dashboard', [BusinessOwnerController::class, 'dashboard'])->name('dashboard');
    Route::post('/shops', [BusinessOwnerController::class, 'storeShop'])->name('shops.store');
    Route::post('/shops/{shop}/select', [BusinessOwnerController::class, 'selectShop'])->name('shops.select');
});

Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Shop Admin Routes - Only accessible by shop_admin
    Route::middleware(RoleMiddleware::class.':shop_admin','shop.approved')->group(function () {
        Route::get('/business/print-settings', [PrintSettingsController::class, 'edit'])
            ->name('print-settings.edit');
        Route::put('/business/print-settings', [PrintSettingsController::class, 'update'])
            ->name('print-settings.update');
        Route::get('/shop/dashboard', [ShopAdminController::class, 'dashboard'])->name('shop.dashboard');
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('suppliers', SupplierController::class);
        Route::resource('customers', CustomerController::class);
        Route::resource('staff', StaffController::class);
        Route::resource('products',ProductController::class);
        Route::resource('expensecategories', ExpenseCategoryController::class);
        Route::get('/stats', [StatsController::class, 'summary'])->name('stats.summary');
    });

    Route::middleware(RoleMiddleware::class.':shop_admin,seller','shop.approved')->group(function () {
        Route::resource('products', ProductController::class)->only(['index', 'show']);
        Route::get('products/{product}/qr-code', [ProductController::class, 'qrCode'])->name('products.qr-code');
        Route::resource('expenses', ExpenseController::class)->only(['index']);
    });

    Route::middleware(RoleMiddleware::class.':shop_admin','shop.approved')->group(function () {
        Route::resource('expenses', ExpenseController::class)->except(['index', 'show']);
        Route::resource('products', ProductController::class)->except(['index', 'edit','create','show']);
    
    });

    // Bulk import/export templates
    Route::middleware(RoleMiddleware::class . ':shop_admin,seller','shop.approved')->group(function () {
        Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/template/{type}', [ImportController::class, 'template'])->name('imports.template');
        Route::post('/imports/upload', [ImportController::class, 'upload'])->name('imports.upload');
        Route::get('/imports/preview/{token}', [ImportController::class, 'preview'])->name('imports.preview');
        Route::post('/imports/confirm/{token}', [ImportController::class, 'confirm'])->name('imports.confirm');
        Route::post('/imports/cancel/{token}', [ImportController::class, 'cancel'])->name('imports.cancel');
    });

    // Sales and purchases are accessible to both shop_admin and seller
    Route::middleware(RoleMiddleware::class.':shop_admin,seller','shop.approved')->group(function () {
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
        Route::get('purchases/{purchase}/download', [PurchaseController::class, 'downloadPdf'])->name('purchases.download');
        Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
        Route::get('sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
        Route::get('sales/{sale}/export', [SaleController::class, 'export'])->name('sales.export');
    });

    // System Admin Routes - Only accessible by system_admin
    Route::middleware(RoleMiddleware::class.':system_admin','shop.approved')->group(function () {
        Route::get('/admin/dashboard', [SystemAdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::post('/admin/shops/{shop}/approve', [SystemAdminController::class, 'approveShop'])->name('admin.shops.approve');
        Route::post('/admin/shops/{shop}/reject', [SystemAdminController::class, 'rejectShop'])->name('admin.shops.reject');
        Route::get('/admin/shops/create', [SystemAdminController::class, 'createShop'])->name('admin.shops.create');
        Route::post('/admin/shops', [SystemAdminController::class, 'storeShop'])->name('admin.shops.store');
        Route::get('/admin/users', [SystemAdminController::class, 'listUsers'])->name('admin.users.index');
        Route::get('/admin/users/{user}/edit', [SystemAdminController::class, 'editUser'])->name('admin.users.edit');
        Route::put('/admin/users/{user}', [SystemAdminController::class, 'updateUser'])->name('admin.users.update');
    });

    Route::middleware(RoleMiddleware::class.':seller','shop.approved')->group(function () {
        Route::get('/seller/dashboard', [SellerController::class, 'dashboard'])->name('seller.dashboard');
    });

    // Accountant Routes - Only accessible by accountant
    Route::middleware(RoleMiddleware::class.':accountant','shop.approved')->group(function () {
        Route::get('/accountant/dashboard', [AccountantController::class, 'dashboard'])->name('accountant.dashboard');
    });
});

Route::middleware(['auth', 'verified', 'shop.approved', 'subscription.active', 'shop.roles:shop_admin,manager,seller'])
    ->prefix('equipment')
    ->name('equipment.')
    ->controller(\App\Http\Controllers\EquipmentController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/reports', 'reports')->name('reports');
        Route::get('/reports/export.csv', 'exportCsv')->name('export.csv');
        Route::get('/reports/export.xlsx', 'exportExcel')->name('export.xlsx');
        Route::get('/reports/export.pdf', 'exportPdf')->name('export.pdf');
        Route::post('/inspections', 'storeInspection')->name('inspections.store');
        Route::post('/events', 'storeEvent')->name('events.store');
        Route::get('/events/{event}/evidence', 'downloadEventEvidence')->name('events.evidence');
        Route::get('/events/{event}/items/{item}/evidence', 'downloadEventItemEvidence')->name('events.items.evidence');
        Route::post('/events/{event}/issue', 'issueEventEquipment')->name('events.issue');
        Route::post('/events/{event}/items/{item}/return', 'returnEventEquipment')->name('events.return');
        Route::post('/incidents', 'storeIncident')->name('incidents.store');
        Route::patch('/incidents/{incident}/review', 'approveIncident')->name('incidents.review');
        Route::get('/incidents/{incident}/evidence', 'downloadIncidentEvidence')->name('incidents.evidence');
        Route::post('/transfers', 'storeTransfer')->name('transfers.store');
        Route::patch('/transfers/{transfer}/receive', 'receiveTransfer')->name('transfers.receive');
        Route::post('/maintenance', 'storeMaintenance')->name('maintenance.store');
        Route::patch('/maintenance/{record}/complete', 'completeMaintenance')->name('maintenance.complete');
        Route::get('/assets/{equipment}/attachments/{kind}', 'downloadAttachment')->name('attachments');
        Route::patch('/{equipment}/status', 'changeStatus')->name('status');
        Route::get('/{equipment}', 'show')->name('show');
    });

require __DIR__.'/auth.php';