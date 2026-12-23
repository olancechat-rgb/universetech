<?php

use App\Http\Controllers\Admin\Accounts\AccountController;
use App\Http\Controllers\Admin\Accounts\ExpenseController;
use App\Http\Controllers\Admin\Accounts\ReportController as AccountReportController;
use App\Http\Controllers\Admin\Accounts\VoucherController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\AppearanceController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\Branch\BranchController;
use App\Http\Controllers\Admin\Branch\DashboardController as BranchDashboardController;
use App\Http\Controllers\Admin\Branch\ExpenseController as BranchExpenseController;
use App\Http\Controllers\Admin\Branch\ReportController as BranchReportController;
use App\Http\Controllers\Admin\Branch\StockController as BranchStockController;
use App\Http\Controllers\Admin\Branch\StockRequestController as BranchStockRequestController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\Courier\ConsignmentController as CourierConsignmentController;
use App\Http\Controllers\Admin\Courier\CourierController as CourierManageController;
use App\Http\Controllers\Admin\Courier\LogController as CourierLogController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Messaging\MailLogController;
use App\Http\Controllers\Admin\Messaging\MailSettingController;
use App\Http\Controllers\Admin\Messaging\MailTemplateController;
use App\Http\Controllers\Admin\Messaging\SmsGatewayController;
use App\Http\Controllers\Admin\Messaging\SmsLogController;
use App\Http\Controllers\Admin\Messaging\SmsTemplateController;
use App\Http\Controllers\Admin\Hr\AttendanceController;
use App\Http\Controllers\Admin\Hr\CommissionController;
use App\Http\Controllers\Admin\Hr\DepartmentController;
use App\Http\Controllers\Admin\Hr\EmployeeController;
use App\Http\Controllers\Admin\Hr\LeaveController;
use App\Http\Controllers\Admin\Hr\PayrollController;
use App\Http\Controllers\Admin\Hr\SalaryComponentController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\LiveChat\DepartmentController as LiveChatDepartmentController;
use App\Http\Controllers\Admin\LiveChat\InboxController as LiveChatInboxController;
use App\Http\Controllers\Admin\LiveChat\ProviderController as LiveChatProviderController;
use App\Http\Controllers\Admin\LiveChat\SettingsController as LiveChatSettingsController;
use App\Http\Controllers\Admin\LiveChat\UniversityController as LiveChatUniversityController;
use App\Http\Controllers\Admin\Inventory\MovementController;
use App\Http\Controllers\Admin\Inventory\PurchaseOrderController;
use App\Http\Controllers\Admin\Inventory\StockAdjustmentController;
use App\Http\Controllers\Admin\Inventory\StockController;
use App\Http\Controllers\Admin\Inventory\StockTransferController;
use App\Http\Controllers\Admin\Inventory\WarehouseController;
use App\Http\Controllers\Admin\MerchantController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderStatusController;
use App\Http\Controllers\Admin\PageAdminController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\PaymentGatewayHubController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\PopupController;
use App\Http\Controllers\Admin\Pos\PosController;
use App\Http\Controllers\Admin\Pos\PosSaleController;
use App\Http\Controllers\Admin\Pos\PosShiftController;
use App\Http\Controllers\Admin\PostAdminController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SupplyChain\BillController as SupplyChainBillController;
use App\Http\Controllers\Admin\SupplyChain\PaymentController as SupplyChainPaymentController;
use App\Http\Controllers\Admin\SupplyChain\ReportController as SupplyChainReportController;
use App\Http\Controllers\Admin\SupplyChain\SupplierController as SupplyChainSupplierController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RmaController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login')->name('admin.login.attempt');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('admin.two-factor');
Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:admin-two-factor-confirm')->name('admin.two-factor.confirm');
Route::post('/two-factor/send', [TwoFactorController::class, 'send'])->middleware('throttle:admin-otp-send')->name('admin.two-factor.send');
Route::post('/two-factor/verify', [TwoFactorController::class, 'verify'])->middleware('throttle:admin-otp-verify')->name('admin.two-factor.verify');
Route::post('/two-factor/cancel', [TwoFactorController::class, 'cancel'])->name('admin.two-factor.cancel');

Route::middleware(['auth:admin', 'role:admin,admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Phase 20 — admin notification centre (own notifications; header bell links here)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('admin.notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('admin.notifications.readAll');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->whereUuid('id')->name('admin.notifications.open');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('admin.notifications.read');

    Route::middleware('admin.can:orders.manage')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('admin.orders.show');
        Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.status');
        Route::post('/orders/{order}/payments', [OrderController::class, 'storePayment'])->name('admin.orders.payments.store');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('admin.orders.cancel');
        Route::post('/orders/{order}/reassign', [OrderController::class, 'reassign'])->name('admin.orders.reassign');

        // Phase 11A — Order Status Engine dictionary
        Route::get('/order-statuses', [OrderStatusController::class, 'index'])->name('admin.order-statuses');
        Route::post('/order-statuses', [OrderStatusController::class, 'store'])->name('admin.order-statuses.store');
        Route::post('/order-statuses/{orderStatus}', [OrderStatusController::class, 'update'])->whereNumber('orderStatus')->name('admin.order-statuses.update');
        Route::post('/order-statuses/{orderStatus}/toggle', [OrderStatusController::class, 'toggle'])->whereNumber('orderStatus')->name('admin.order-statuses.toggle');
        Route::delete('/order-statuses/{orderStatus}', [OrderStatusController::class, 'destroy'])->whereNumber('orderStatus')->name('admin.order-statuses.destroy');
    });

    Route::middleware('admin.can:payments.manage')->group(function () {
        // Phase 11B — Transactions: every payment attempt, manual verification queue
        Route::get('/transactions', [TransactionController::class, 'index'])->name('admin.transactions');
        Route::get('/transactions/{payment}', [TransactionController::class, 'show'])->whereNumber('payment')->name('admin.transactions.show');
        Route::post('/transactions/{payment}/approve', [TransactionController::class, 'approve'])->whereNumber('payment')->name('admin.transactions.approve');
        Route::post('/transactions/{payment}/reject', [TransactionController::class, 'reject'])->whereNumber('payment')->name('admin.transactions.reject');
        Route::get('/transactions/{payment}/screenshot', [TransactionController::class, 'screenshot'])->whereNumber('payment')->name('admin.transactions.screenshot');
    });

    // Phase 22A — Customer 360: add/edit, quick search, wallet, login as customer
    Route::middleware('admin.can:customers.manage')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('admin.customers');
        Route::get('/customers/search', [CustomerController::class, 'search'])->name('admin.customers.search');
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('admin.customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('admin.customers.store');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('admin.customers.show');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->whereNumber('customer')->name('admin.customers.edit');
        Route::post('/customers/{customer}', [CustomerController::class, 'update'])->whereNumber('customer')->name('admin.customers.update');
        Route::post('/customers/{customer}/toggle', [CustomerController::class, 'toggle'])->whereNumber('customer')->name('admin.customers.toggle');
        Route::post('/customers/{customer}/wallet', [CustomerController::class, 'wallet'])->whereNumber('customer')->name('admin.customers.wallet');
        Route::post('/customers/{customer}/login-as', [CustomerController::class, 'loginAs'])->whereNumber('customer')->name('admin.customers.login-as');
    });

    // Phase 24 — Merchant 360: add / edit / block / login-as / wallet, full profile
    Route::middleware('admin.can:vendors.manage')->group(function () {
        Route::get('/merchants', [MerchantController::class, 'index'])->name('admin.merchants');
        Route::get('/merchants/create', [MerchantController::class, 'create'])->name('admin.merchants.create');
        Route::post('/merchants', [MerchantController::class, 'store'])->name('admin.merchants.store');
        Route::get('/merchants/{merchant}', [MerchantController::class, 'show'])->whereNumber('merchant')->name('admin.merchants.show');
        Route::get('/merchants/{merchant}/edit', [MerchantController::class, 'edit'])->whereNumber('merchant')->name('admin.merchants.edit');
        Route::post('/merchants/{merchant}', [MerchantController::class, 'update'])->whereNumber('merchant')->name('admin.merchants.update');
        Route::get('/merchants/{merchant}/documents/{document}', [MerchantController::class, 'document'])->whereNumber('merchant')->whereNumber('document')->name('admin.merchants.document');
        Route::post('/merchants/{merchant}/approve', [MerchantController::class, 'approve'])->whereNumber('merchant')->name('admin.merchants.approve');
        Route::post('/merchants/{merchant}/reject', [MerchantController::class, 'reject'])->whereNumber('merchant')->name('admin.merchants.reject');
        Route::post('/merchants/{merchant}/suspend', [MerchantController::class, 'toggleSuspend'])->whereNumber('merchant')->name('admin.merchants.suspend');
        Route::post('/merchants/{merchant}/block', [MerchantController::class, 'block'])->whereNumber('merchant')->name('admin.merchants.block');
        Route::post('/merchants/{merchant}/unblock', [MerchantController::class, 'unblock'])->whereNumber('merchant')->name('admin.merchants.unblock');
        Route::post('/merchants/{merchant}/login-as', [MerchantController::class, 'loginAs'])->whereNumber('merchant')->name('admin.merchants.login-as');
        Route::post('/merchants/{merchant}/wallet', [MerchantController::class, 'wallet'])->whereNumber('merchant')->name('admin.merchants.wallet');
        Route::post('/merchants/{merchant}/reset-password', [MerchantController::class, 'resetPassword'])->whereNumber('merchant')->name('admin.merchants.reset-password');
    });

    Route::middleware('admin.can:reviews.moderate')->group(function () {
        Route::get('/reviews', [ReviewController::class, 'index'])->name('admin.reviews');
        Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('admin.reviews.approve');
        Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject'])->name('admin.reviews.reject');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('admin.reviews.destroy');
    });

    Route::middleware('admin.can:orders.refund')->group(function () {
        Route::get('/rmas', [RmaController::class, 'index'])->name('admin.rmas');
        Route::post('/rmas/{rma}/approve', [RmaController::class, 'approve'])->name('admin.rmas.approve');
        Route::post('/rmas/{rma}/reject', [RmaController::class, 'reject'])->name('admin.rmas.reject');
        Route::post('/rmas/{rma}/complete', [RmaController::class, 'complete'])->name('admin.rmas.complete');
    });

    Route::middleware('admin.can:payouts.manage')->group(function () {
        Route::get('/payouts', [PayoutController::class, 'index'])->name('admin.payouts');
        Route::post('/payouts/{payout}/pay', [PayoutController::class, 'pay'])->name('admin.payouts.pay');
        Route::post('/payouts/{payout}/reject', [PayoutController::class, 'reject'])->name('admin.payouts.reject');
    });

    Route::middleware('admin.can:catalog.manage')->group(function () {
        Route::get('/attributes', [AttributeController::class, 'index'])->name('admin.attributes');
        Route::post('/attributes', [AttributeController::class, 'store'])->name('admin.attributes.store');
        Route::post('/attributes/{attribute}', [AttributeController::class, 'update'])->name('admin.attributes.update');
        Route::post('/attributes/{attribute}/toggle', [AttributeController::class, 'toggle'])->name('admin.attributes.toggle');
        Route::delete('/attributes/{attribute}', [AttributeController::class, 'destroy'])->name('admin.attributes.destroy');
        Route::post('/attributes/{attribute}/values', [AttributeController::class, 'storeValue'])->name('admin.attributes.values.store');
        Route::delete('/attribute-values/{value}', [AttributeController::class, 'destroyValue'])->name('admin.attributes.values.destroy');

        Route::get('/products', [ProductController::class, 'index'])->name('admin.products');
        Route::get('/products/create', [ProductController::class, 'create'])->name('admin.products.create');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('admin.products.edit');
        Route::post('/products', [ProductController::class, 'store'])->name('admin.products.store');
        Route::post('/products/{product}', [ProductController::class, 'update'])->name('admin.products.update');
        Route::post('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('admin.products.toggle');
        Route::post('/products/{product}/featured', [ProductController::class, 'toggleFeatured'])->name('admin.products.featured');

        // Phase 9 — cover + gallery image manager
        Route::post('/products/{product}/images', [ProductImageController::class, 'store'])->name('admin.products.images.store');
        Route::post('/products/{product}/images/reorder', [ProductImageController::class, 'reorder'])->name('admin.products.images.reorder');
        Route::post('/products/{product}/images/{image}/primary', [ProductImageController::class, 'setPrimary'])->whereNumber('image')->name('admin.products.images.primary');
        Route::post('/products/{product}/images/{image}', [ProductImageController::class, 'updateAlt'])->whereNumber('image')->name('admin.products.images.update');
        Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->whereNumber('image')->name('admin.products.images.destroy');

        Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories');
        Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
        Route::post('/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
        Route::post('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('admin.categories.toggle');
    });

    Route::middleware('admin.can:coupons.manage')->group(function () {
        Route::get('/coupons', [CouponController::class, 'index'])->name('admin.coupons');
        Route::post('/coupons', [CouponController::class, 'store'])->name('admin.coupons.store');
        Route::post('/coupons/{coupon}', [CouponController::class, 'update'])->name('admin.coupons.update');
        Route::post('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('admin.coupons.toggle');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('admin.coupons.destroy');
    });

    Route::middleware('admin.can:cms.manage')->group(function () {
        Route::get('/pages', [PageAdminController::class, 'index'])->name('admin.pages');
        Route::get('/pages/edit/{page?}', [PageAdminController::class, 'edit'])->name('admin.pages.edit');
        Route::post('/pages', [PageAdminController::class, 'store'])->name('admin.pages.store');
        Route::post('/pages/{page}', [PageAdminController::class, 'update'])->name('admin.pages.update');
        Route::post('/pages/{page}/toggle', [PageAdminController::class, 'toggle'])->name('admin.pages.toggle');
        Route::delete('/pages/{page}', [PageAdminController::class, 'destroy'])->name('admin.pages.destroy');

        Route::get('/posts', [PostAdminController::class, 'index'])->name('admin.posts');
        Route::get('/posts/edit/{post?}', [PostAdminController::class, 'edit'])->name('admin.posts.edit');
        Route::post('/posts', [PostAdminController::class, 'store'])->name('admin.posts.store');
        Route::post('/posts/{post}', [PostAdminController::class, 'update'])->name('admin.posts.update');
        Route::post('/posts/{post}/toggle', [PostAdminController::class, 'toggle'])->name('admin.posts.toggle');
        Route::delete('/posts/{post}', [PostAdminController::class, 'destroy'])->name('admin.posts.destroy');

        Route::get('/inbox', [InboxController::class, 'index'])->name('admin.inbox');
        Route::post('/inbox/{message}/read', [InboxController::class, 'read'])->name('admin.inbox.read');
        Route::delete('/inbox/{message}', [InboxController::class, 'destroy'])->name('admin.inbox.destroy');
        Route::get('/tickets', [InboxController::class, 'tickets'])->name('admin.tickets');
        Route::post('/tickets/{ticket}/advance', [InboxController::class, 'advance'])->name('admin.tickets.advance');

        Route::get('/banners', [BannerController::class, 'index'])->name('admin.banners');
        Route::post('/banners', [BannerController::class, 'store'])->name('admin.banners.store');
        Route::post('/banners/{banner}', [BannerController::class, 'update'])->name('admin.banners.update');
        Route::post('/banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('admin.banners.toggle');
        Route::post('/banners/{banner}/move/{dir}', [BannerController::class, 'move'])->whereIn('dir', ['up', 'down'])->name('admin.banners.move');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('admin.banners.destroy');
    });

    // Phase 23 — Header & Footer Management (branding, top bar, announcement strip, footer, social, payment logos, favicon & SEO)
    Route::prefix('appearance')->name('admin.appearance.')->group(function () {
        Route::middleware('admin.can:appearance.view,appearance.manage')->group(function () {
            Route::get('/header', [AppearanceController::class, 'header'])->name('header');
            Route::get('/topbar', [AppearanceController::class, 'topbar'])->name('topbar');
            Route::get('/footer', [AppearanceController::class, 'footer'])->name('footer');
            Route::get('/social', [AppearanceController::class, 'social'])->name('social');
            Route::get('/seo', [AppearanceController::class, 'seo'])->name('seo');
        });
        Route::middleware('admin.can:appearance.manage')->group(function () {
            Route::post('/header', [AppearanceController::class, 'updateHeader'])->name('header.update');
            Route::post('/topbar', [AppearanceController::class, 'updateTopbar'])->name('topbar.update');
            Route::post('/footer', [AppearanceController::class, 'updateFooter'])->name('footer.update');
            Route::post('/social', [AppearanceController::class, 'updateSocial'])->name('social.update');
            Route::post('/seo', [AppearanceController::class, 'updateSeo'])->name('seo.update');
        });
    });

    Route::middleware('admin.can:popups.manage')->group(function () {
        Route::get('/popups', [PopupController::class, 'index'])->name('admin.popups');
        Route::get('/popups/create', [PopupController::class, 'create'])->name('admin.popups.create');
        Route::post('/popups', [PopupController::class, 'store'])->name('admin.popups.store');
        Route::get('/popups/{popup}/edit', [PopupController::class, 'edit'])->name('admin.popups.edit');
        Route::post('/popups/{popup}', [PopupController::class, 'update'])->name('admin.popups.update');
        Route::post('/popups/{popup}/toggle', [PopupController::class, 'toggle'])->name('admin.popups.toggle');
        Route::delete('/popups/{popup}', [PopupController::class, 'destroy'])->name('admin.popups.destroy');
    });

    // Phase 12 — Warehouse & Inventory Management
    Route::prefix('inventory')->name('admin.inventory.')->group(function () {
        Route::middleware('admin.can:inventory.view')->group(function () {
            Route::get('/warehouses', [WarehouseController::class, 'index'])->name('warehouses');
            Route::get('/warehouses/create', [WarehouseController::class, 'create'])->name('warehouses.create');
            Route::get('/warehouses/{warehouse}/edit', [WarehouseController::class, 'edit'])->whereNumber('warehouse')->name('warehouses.edit');

            Route::get('/stock', [StockController::class, 'index'])->name('stock');
            Route::get('/products/search', [StockController::class, 'searchProducts'])->name('products.search');

            Route::get('/adjustments', [StockAdjustmentController::class, 'index'])->name('adjustments');
            Route::get('/adjustments/create', [StockAdjustmentController::class, 'create'])->name('adjustments.create');
            Route::get('/adjustments/{adjustment}', [StockAdjustmentController::class, 'show'])->whereNumber('adjustment')->name('adjustments.show');

            Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers');
            Route::get('/transfers/create', [StockTransferController::class, 'create'])->name('transfers.create');
            Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->whereNumber('transfer')->name('transfers.show');

            Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders');
            Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
            Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->whereNumber('purchaseOrder')->name('purchase-orders.show');
            Route::get('/purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])->whereNumber('purchaseOrder')->name('purchase-orders.edit');

            Route::get('/movements', [MovementController::class, 'index'])->name('movements');
        });

        Route::middleware('admin.can:inventory.manage')->group(function () {
            Route::post('/warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
            Route::post('/warehouses/{warehouse}', [WarehouseController::class, 'update'])->whereNumber('warehouse')->name('warehouses.update');
            Route::post('/warehouses/{warehouse}/toggle', [WarehouseController::class, 'toggle'])->whereNumber('warehouse')->name('warehouses.toggle');
            Route::post('/warehouses/{warehouse}/default', [WarehouseController::class, 'makeDefault'])->whereNumber('warehouse')->name('warehouses.default');

            Route::post('/adjustments', [StockAdjustmentController::class, 'store'])->name('adjustments.store');

            Route::post('/transfers', [StockTransferController::class, 'store'])->name('transfers.store');
            Route::post('/transfers/{transfer}/dispatch', [StockTransferController::class, 'dispatch'])->whereNumber('transfer')->name('transfers.dispatch');
            Route::post('/transfers/{transfer}/complete', [StockTransferController::class, 'complete'])->whereNumber('transfer')->name('transfers.complete');
            Route::post('/transfers/{transfer}/cancel', [StockTransferController::class, 'cancel'])->whereNumber('transfer')->name('transfers.cancel');

            Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
            Route::post('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->whereNumber('purchaseOrder')->name('purchase-orders.update');
            Route::post('/purchase-orders/{purchaseOrder}/status', [PurchaseOrderController::class, 'changeStatus'])->whereNumber('purchaseOrder')->name('purchase-orders.status');
            Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->whereNumber('purchaseOrder')->name('purchase-orders.receive');
        });
    });

    // Legacy supplier URLs (Phase 12) → Supply Chain directory (Phase 18)
    Route::prefix('inventory')->name('admin.inventory.')->middleware('admin.can:supplychain.view')->group(function () {
        Route::get('/suppliers', fn () => redirect()->route('admin.supplychain.suppliers'))->name('suppliers');
        Route::get('/suppliers/create', fn () => redirect()->route('admin.supplychain.suppliers.create'))->name('suppliers.create');
        Route::get('/suppliers/{supplier}/edit', fn ($supplier) => redirect()->route('admin.supplychain.suppliers.edit', (int) $supplier))->whereNumber('supplier')->name('suppliers.edit');
    });

    // Phase 18 — Supply Chain: Supplier 360 (directory, price list, bills, payments, ledger & ageing)
    Route::prefix('supply-chain')->name('admin.supplychain.')->group(function () {
        Route::middleware('admin.can:supplychain.view')->group(function () {
            Route::get('/suppliers', [SupplyChainSupplierController::class, 'index'])->name('suppliers');
            Route::get('/suppliers/create', [SupplyChainSupplierController::class, 'create'])->name('suppliers.create');
            Route::get('/suppliers/{supplier}', [SupplyChainSupplierController::class, 'show'])->whereNumber('supplier')->name('suppliers.show');
            Route::get('/suppliers/{supplier}/edit', [SupplyChainSupplierController::class, 'edit'])->whereNumber('supplier')->name('suppliers.edit');

            Route::get('/bills', [SupplyChainBillController::class, 'index'])->name('bills');
            Route::get('/bills/create', [SupplyChainBillController::class, 'create'])->name('bills.create');

            Route::get('/payments', [SupplyChainPaymentController::class, 'index'])->name('payments');
            Route::get('/payments/create', [SupplyChainPaymentController::class, 'create'])->name('payments.create');

            Route::get('/reports/ledger', [SupplyChainReportController::class, 'ledger'])->name('reports.ledger');
        });

        Route::middleware('admin.can:supplychain.manage')->group(function () {
            Route::post('/suppliers', [SupplyChainSupplierController::class, 'store'])->name('suppliers.store');
            Route::post('/suppliers/{supplier}', [SupplyChainSupplierController::class, 'update'])->whereNumber('supplier')->name('suppliers.update');
            Route::post('/suppliers/{supplier}/toggle', [SupplyChainSupplierController::class, 'toggle'])->whereNumber('supplier')->name('suppliers.toggle');
            Route::post('/suppliers/{supplier}/products', [SupplyChainSupplierController::class, 'storeProduct'])->whereNumber('supplier')->name('suppliers.products.store');
            Route::post('/suppliers/{supplier}/products/{supplierProduct}/remove', [SupplyChainSupplierController::class, 'destroyProduct'])->whereNumber('supplier')->whereNumber('supplierProduct')->name('suppliers.products.destroy');

            Route::post('/bills', [SupplyChainBillController::class, 'store'])->name('bills.store');
            Route::post('/bills/{bill}/delete', [SupplyChainBillController::class, 'destroy'])->whereNumber('bill')->name('bills.destroy');

            Route::post('/payments', [SupplyChainPaymentController::class, 'store'])->name('payments.store');
            Route::post('/payments/{payment}/void', [SupplyChainPaymentController::class, 'void'])->whereNumber('payment')->name('payments.void');
        });
    });

    // Phase 20 — Inter-Branch Stock Requests (pending → approved → dispatched → received | rejected | cancelled)
    Route::prefix('branches/requests')->name('admin.branches.requests.')->group(function () {
        Route::middleware('admin.can:branch.view,branch.manage,branch.request')->group(function () {
            Route::get('/', [BranchStockRequestController::class, 'index'])->name('index');
            Route::get('/{stockRequest}', [BranchStockRequestController::class, 'show'])->whereNumber('stockRequest')->name('show');
        });

        Route::middleware('admin.can:branch.request,branch.manage')->group(function () {
            Route::get('/products/search', [StockController::class, 'searchProducts'])->name('products.search');
            Route::get('/create', [BranchStockRequestController::class, 'create'])->name('create');
            Route::post('/', [BranchStockRequestController::class, 'store'])->name('store');
            Route::post('/{stockRequest}/cancel', [BranchStockRequestController::class, 'cancel'])->whereNumber('stockRequest')->name('cancel');
            Route::post('/{stockRequest}/receive', [BranchStockRequestController::class, 'receive'])->whereNumber('stockRequest')->name('receive');
        });

        Route::middleware('admin.can:branch.manage')->group(function () {
            Route::post('/{stockRequest}/approve', [BranchStockRequestController::class, 'approve'])->whereNumber('stockRequest')->name('approve');
            Route::post('/{stockRequest}/reject', [BranchStockRequestController::class, 'reject'])->whereNumber('stockRequest')->name('reject');
            Route::post('/{stockRequest}/dispatch', [BranchStockRequestController::class, 'dispatch'])->whereNumber('stockRequest')->name('dispatch');
        });
    });

    // Phase 19 — Branch & Hub Network (directory, dashboard, stock matrix, branch expenses, branch sales, branch P&L)
    Route::prefix('branches')->name('admin.branches.')->group(function () {
        Route::middleware('admin.can:branch.view')->group(function () {
            Route::get('/', [BranchController::class, 'index'])->name('index');
            Route::get('/dashboard', [BranchDashboardController::class, 'index'])->name('dashboard');
            Route::get('/stock', [BranchStockController::class, 'index'])->name('stock');
            Route::get('/expenses', [BranchExpenseController::class, 'index'])->name('expenses');
            Route::get('/reports/sales', [BranchReportController::class, 'sales'])->name('reports.sales');
            Route::get('/reports/profit-loss', [BranchReportController::class, 'profitLoss'])->name('reports.pl');
        });

        Route::middleware('admin.can:branch.manage')->group(function () {
            Route::get('/create', [BranchController::class, 'create'])->name('create');
            Route::get('/{warehouse}/edit', [BranchController::class, 'edit'])->whereNumber('warehouse')->name('edit');
            Route::post('/expenses', [BranchExpenseController::class, 'store'])->name('expenses.store');
            Route::post('/', [BranchController::class, 'store'])->name('store');
            Route::post('/{warehouse}/toggle', [BranchController::class, 'toggle'])->whereNumber('warehouse')->name('toggle');
            Route::post('/{warehouse}', [BranchController::class, 'update'])->whereNumber('warehouse')->name('update');
        });
    });

    // Phase 13 — POS Sales System
    Route::prefix('pos')->name('admin.pos.')->middleware('admin.can:pos.access')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('terminal');
        Route::post('/shift/open', [PosController::class, 'openShift'])->name('shift.open');
        Route::post('/shift/close', [PosController::class, 'closeShift'])->name('shift.close');
        Route::get('/products', [PosController::class, 'products'])->name('products');
        Route::get('/customers', [PosController::class, 'customers'])->name('customers');
        Route::post('/sale', [PosController::class, 'completeSale'])->name('sale.complete');
        Route::get('/holds', [PosController::class, 'holds'])->name('holds');
        Route::post('/holds', [PosController::class, 'holdStore'])->name('holds.store');
        Route::delete('/holds/{hold}', [PosController::class, 'holdDestroy'])->whereNumber('hold')->name('holds.destroy');
        Route::get('/receipt/{order}', [PosController::class, 'receipt'])->name('receipt');

        Route::get('/sales', [PosSaleController::class, 'index'])->name('sales');
        Route::get('/sales/{order}/return', [PosSaleController::class, 'returnForm'])->name('sales.return');
        Route::post('/sales/{order}/return', [PosSaleController::class, 'returnStore'])->name('sales.return.store');
        Route::get('/sales/{order}', [PosSaleController::class, 'show'])->name('sales.show');

        Route::get('/shifts', [PosShiftController::class, 'index'])->name('shifts');
        Route::get('/shifts/{shift}', [PosShiftController::class, 'show'])->whereNumber('shift')->name('shifts.show');
    });

    // Phase 14 — Accounts Department (double-entry)
    Route::prefix('accounts')->name('admin.accounts.')->group(function () {
        Route::middleware('admin.can:accounts.view')->group(function () {
            Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
            Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
            Route::get('/accounts/{account}/edit', [AccountController::class, 'edit'])->whereNumber('account')->name('accounts.edit');

            Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers');
            Route::get('/vouchers/create', [VoucherController::class, 'create'])->name('vouchers.create');
            Route::get('/vouchers/{voucher}', [VoucherController::class, 'show'])->whereNumber('voucher')->name('vouchers.show');

            Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses');

            Route::get('/cash-bank', [AccountReportController::class, 'cashBank'])->name('cash-bank');
            Route::get('/reports/ledger', [AccountReportController::class, 'ledger'])->name('reports.ledger');
            Route::get('/reports/trial-balance', [AccountReportController::class, 'trial'])->name('reports.trial');
            Route::get('/reports/profit-loss', [AccountReportController::class, 'profitLoss'])->name('reports.pl');
            Route::get('/reports/balance-sheet', [AccountReportController::class, 'balanceSheet'])->name('reports.bs');
            Route::get('/reports/day-book', [AccountReportController::class, 'dayBook'])->name('reports.daybook');
        });

        Route::middleware('admin.can:accounts.manage')->group(function () {
            Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
            Route::post('/accounts/{account}', [AccountController::class, 'update'])->whereNumber('account')->name('accounts.update');
            Route::post('/accounts/{account}/toggle', [AccountController::class, 'toggle'])->whereNumber('account')->name('accounts.toggle');

            Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
            Route::post('/vouchers/{voucher}/void', [VoucherController::class, 'void'])->whereNumber('voucher')->name('vouchers.void');

            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        });
    });

    // Phase 15 — HR Department (employees, attendance, leave, salary components, payroll)
    Route::prefix('hr')->name('admin.hr.')->group(function () {
        Route::middleware('admin.can:hr.view')->group(function () {
            Route::get('/', fn () => redirect()->route('admin.hr.employees'))->name('index');

            Route::get('/employees', [EmployeeController::class, 'index'])->name('employees');
            Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
            Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee')->name('employees.show');
            Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->whereNumber('employee')->name('employees.edit');

            Route::get('/departments', [DepartmentController::class, 'index'])->name('departments');

            Route::get('/attendance', [AttendanceController::class, 'register'])->name('attendance');
            Route::get('/attendance/matrix', [AttendanceController::class, 'matrix'])->name('attendance.matrix');

            Route::get('/leave', [LeaveController::class, 'index'])->name('leave');
            Route::get('/leave-types', [LeaveController::class, 'leaveTypes'])->name('leave-types');

            Route::get('/salary-components', [SalaryComponentController::class, 'index'])->name('salary-components');

            Route::get('/payrolls', [PayrollController::class, 'index'])->name('payrolls');
            Route::get('/payrolls/create', [PayrollController::class, 'create'])->name('payrolls.create');
            Route::get('/payrolls/{payroll}', [PayrollController::class, 'show'])->whereNumber('payroll')->name('payrolls.show');
            Route::get('/payslips/{payrollItem}', [PayrollController::class, 'payslip'])->whereNumber('payrollItem')->name('payslips.show');
        });

        Route::middleware('admin.can:hr.manage')->group(function () {
            Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
            Route::post('/employees/{employee}', [EmployeeController::class, 'update'])->whereNumber('employee')->name('employees.update');
            Route::post('/employees/{employee}/toggle', [EmployeeController::class, 'toggle'])->whereNumber('employee')->name('employees.toggle');

            Route::post('/departments', [DepartmentController::class, 'storeDepartment'])->name('departments.store');
            Route::post('/departments/{department}', [DepartmentController::class, 'updateDepartment'])->whereNumber('department')->name('departments.update');
            Route::post('/departments/{department}/toggle', [DepartmentController::class, 'toggleDepartment'])->whereNumber('department')->name('departments.toggle');

            Route::post('/designations', [DepartmentController::class, 'storeDesignation'])->name('designations.store');
            Route::post('/designations/{designation}', [DepartmentController::class, 'updateDesignation'])->whereNumber('designation')->name('designations.update');
            Route::post('/designations/{designation}/toggle', [DepartmentController::class, 'toggleDesignation'])->whereNumber('designation')->name('designations.toggle');

            Route::post('/attendance', [AttendanceController::class, 'saveDaily'])->name('attendance.save');

            Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
            Route::post('/leave/{leaveRequest}/approve', [LeaveController::class, 'approve'])->whereNumber('leaveRequest')->name('leave.approve');
            Route::post('/leave/{leaveRequest}/reject', [LeaveController::class, 'reject'])->whereNumber('leaveRequest')->name('leave.reject');
            Route::post('/leave/{leaveRequest}/cancel', [LeaveController::class, 'cancel'])->whereNumber('leaveRequest')->name('leave.cancel');

            Route::post('/leave-types', [LeaveController::class, 'storeLeaveType'])->name('leave-types.store');
            Route::post('/leave-types/{leaveType}', [LeaveController::class, 'updateLeaveType'])->whereNumber('leaveType')->name('leave-types.update');
            Route::post('/leave-types/{leaveType}/toggle', [LeaveController::class, 'toggleLeaveType'])->whereNumber('leaveType')->name('leave-types.toggle');

            Route::post('/salary-components', [SalaryComponentController::class, 'store'])->name('salary-components.store');
            Route::post('/salary-components/{salaryComponent}', [SalaryComponentController::class, 'update'])->whereNumber('salaryComponent')->name('salary-components.update');
            Route::post('/salary-components/{salaryComponent}/toggle', [SalaryComponentController::class, 'toggle'])->whereNumber('salaryComponent')->name('salary-components.toggle');

            Route::post('/payrolls', [PayrollController::class, 'store'])->name('payrolls.store');
            Route::post('/payrolls/{payroll}/save', [PayrollController::class, 'save'])->whereNumber('payroll')->name('payrolls.save');
            Route::post('/payrolls/{payroll}/recalculate', [PayrollController::class, 'recalculate'])->whereNumber('payroll')->name('payrolls.recalculate');
            Route::post('/payrolls/{payroll}/finalize', [PayrollController::class, 'finalize'])->whereNumber('payroll')->name('payrolls.finalize');
            Route::post('/payrolls/{payroll}/paid', [PayrollController::class, 'paid'])->whereNumber('payroll')->name('payrolls.paid');
            Route::post('/payrolls/{payroll}/voucher', [PayrollController::class, 'voucher'])->whereNumber('payroll')->name('payrolls.voucher');
            Route::post('/payrolls/{payroll}/destroy', [PayrollController::class, 'destroy'])->whereNumber('payroll')->name('payrolls.destroy');
        });

        // Phase 21 — Staff Sales & Commission (rules, entries ledger, statement)
        Route::middleware('admin.can:commission.view,commission.manage')->group(function () {
            Route::get('/commission/entries', [CommissionController::class, 'entries'])->name('commission.entries');
            Route::get('/commission/rules', [CommissionController::class, 'rules'])->name('commission.rules');
            Route::get('/commission/statement', [CommissionController::class, 'statement'])->name('commission.statement');
        });

        Route::middleware('admin.can:commission.manage')->group(function () {
            Route::post('/commission/rules', [CommissionController::class, 'storeRule'])->name('commission.rules.store');
            Route::post('/commission/rules/{commissionRule}', [CommissionController::class, 'updateRule'])->whereNumber('commissionRule')->name('commission.rules.update');
            Route::post('/commission/rules/{commissionRule}/toggle', [CommissionController::class, 'toggleRule'])->whereNumber('commissionRule')->name('commission.rules.toggle');
            Route::post('/commission/rules/{commissionRule}/destroy', [CommissionController::class, 'destroyRule'])->whereNumber('commissionRule')->name('commission.rules.destroy');
            Route::post('/commission/entries/{entry}/approve', [CommissionController::class, 'approveEntry'])->whereNumber('entry')->name('commission.entries.approve');
            Route::post('/commission/entries/approve-all', [CommissionController::class, 'approveAll'])->name('commission.entries.approve-all');
        });
    });

    // Phase 16 — Staff & Roles (admin console users + custom admin roles & permissions)
    Route::prefix('staff')->name('admin.staff.')->group(function () {
        Route::middleware('admin.can:staff.view,staff.manage')->group(function () {
            Route::get('/', [StaffController::class, 'index'])->name('index');
        });

        Route::middleware('admin.can:staff.manage')->group(function () {
            Route::get('/create', [StaffController::class, 'create'])->name('create');
            Route::post('/', [StaffController::class, 'store'])->name('store');
            Route::get('/{staff}/edit', [StaffController::class, 'edit'])->whereNumber('staff')->name('edit');
            Route::post('/{staff}', [StaffController::class, 'update'])->whereNumber('staff')->name('update');
            Route::post('/{staff}/toggle', [StaffController::class, 'toggle'])->whereNumber('staff')->name('toggle');
            Route::post('/{staff}/password', [StaffController::class, 'resetPassword'])->whereNumber('staff')->name('password');
            Route::delete('/{staff}', [StaffController::class, 'destroy'])->whereNumber('staff')->name('destroy');
        });
    });

    Route::prefix('roles')->name('admin.roles.')->group(function () {
        Route::middleware('admin.can:staff.view,staff.manage')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::get('/{role}/edit', [RoleController::class, 'edit'])->whereNumber('role')->name('edit');
        });

        Route::middleware('admin.can:staff.manage')->group(function () {
            Route::get('/create', [RoleController::class, 'create'])->name('create');
            Route::post('/', [RoleController::class, 'store'])->name('store');
            Route::post('/{role}', [RoleController::class, 'update'])->whereNumber('role')->name('update');
            Route::delete('/{role}', [RoleController::class, 'destroy'])->whereNumber('role')->name('destroy');
        });
    });

    Route::middleware('admin.can:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports');
    });

    Route::middleware('admin.can:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('admin.settings');
        Route::post('/settings', [SettingController::class, 'update'])->name('admin.settings.update');

        // Phase 11B — Settings → Payment Gateways
        Route::get('/settings/payments', [PaymentGatewayController::class, 'index'])->name('admin.settings.payments');
        Route::post('/settings/payments/{paymentGateway}', [PaymentGatewayController::class, 'update'])->whereNumber('paymentGateway')->name('admin.settings.payments.update');
        Route::post('/settings/payments/{paymentGateway}/test', [PaymentGatewayController::class, 'test'])->whereNumber('paymentGateway')->name('admin.settings.payments.test');
    });

    // Phase 17 — Live Chat: staff inbox (manual replies + AI auto-reply), settings, departments, AI providers, Live Chat University
    Route::prefix('livechat')->name('admin.livechat.')->group(function () {
        Route::middleware('admin.can:livechat.view,livechat.manage')->group(function () {
            Route::get('/', [LiveChatInboxController::class, 'index'])->name('index');
            Route::get('/conversations', [LiveChatInboxController::class, 'conversations'])->name('conversations');
            Route::get('/conversations/{conversation}/messages', [LiveChatInboxController::class, 'messages'])->whereNumber('conversation')->name('conversations.messages');
            Route::post('/conversations/{conversation}/reply', [LiveChatInboxController::class, 'reply'])->whereNumber('conversation')->name('conversations.reply');
            Route::post('/conversations/{conversation}/takeover', [LiveChatInboxController::class, 'takeover'])->whereNumber('conversation')->name('conversations.takeover');
            Route::post('/conversations/{conversation}/resume-ai', [LiveChatInboxController::class, 'resumeAi'])->whereNumber('conversation')->name('conversations.resume-ai');
            Route::post('/conversations/{conversation}/close', [LiveChatInboxController::class, 'close'])->whereNumber('conversation')->name('conversations.close');
            Route::post('/conversations/{conversation}/reopen', [LiveChatInboxController::class, 'reopen'])->whereNumber('conversation')->name('conversations.reopen');
        });

        Route::middleware('admin.can:livechat.manage')->group(function () {
            Route::get('/settings', [LiveChatSettingsController::class, 'index'])->name('settings');
            Route::post('/settings', [LiveChatSettingsController::class, 'update'])->name('settings.update');
            Route::post('/settings/test-ai', [LiveChatSettingsController::class, 'testAi'])->name('settings.test-ai');

            Route::get('/departments', [LiveChatDepartmentController::class, 'index'])->name('departments.index');
            Route::get('/departments/create', [LiveChatDepartmentController::class, 'create'])->name('departments.create');
            Route::post('/departments', [LiveChatDepartmentController::class, 'store'])->name('departments.store');
            Route::get('/departments/{department}/edit', [LiveChatDepartmentController::class, 'edit'])->whereNumber('department')->name('departments.edit');
            Route::post('/departments/{department}', [LiveChatDepartmentController::class, 'update'])->whereNumber('department')->name('departments.update');
            Route::post('/departments/{department}/toggle', [LiveChatDepartmentController::class, 'toggle'])->whereNumber('department')->name('departments.toggle');
            Route::delete('/departments/{department}', [LiveChatDepartmentController::class, 'destroy'])->whereNumber('department')->name('departments.destroy');

            Route::get('/providers', [LiveChatProviderController::class, 'index'])->name('providers');
            Route::post('/providers', [LiveChatProviderController::class, 'store'])->name('providers.store');
            Route::post('/providers/{provider}', [LiveChatProviderController::class, 'update'])->whereNumber('provider')->name('providers.update');
            Route::post('/providers/{provider}/test', [LiveChatProviderController::class, 'test'])->whereNumber('provider')->name('providers.test');
            Route::delete('/providers/{provider}', [LiveChatProviderController::class, 'destroy'])->whereNumber('provider')->name('providers.destroy');

            Route::get('/university', [LiveChatUniversityController::class, 'index'])->name('university.index');
            Route::get('/university/create', [LiveChatUniversityController::class, 'create'])->name('university.create');
            Route::post('/university', [LiveChatUniversityController::class, 'store'])->name('university.store');
            Route::get('/university/{knowledge}/edit', [LiveChatUniversityController::class, 'edit'])->whereNumber('knowledge')->name('university.edit');
            Route::post('/university/{knowledge}', [LiveChatUniversityController::class, 'update'])->whereNumber('knowledge')->name('university.update');
            Route::post('/university/{knowledge}/toggle', [LiveChatUniversityController::class, 'toggle'])->whereNumber('knowledge')->name('university.toggle');
            Route::delete('/university/{knowledge}', [LiveChatUniversityController::class, 'destroy'])->whereNumber('knowledge')->name('university.destroy');
        });
    });

    // Phase 22D — Payment Gateway Management hub (overview of gateways + payment proofs awaiting verification)
    Route::middleware('admin.can:payments.manage')->group(function () {
        Route::get('/payment-gateway', [PaymentGatewayHubController::class, 'index'])->name('admin.payment-gateway.index');
    });

    // Phase 22B — Courier Management (Bangladesh couriers: Pathao, Steadfast, RedX APIs + manual couriers)
    Route::prefix('couriers')->name('admin.couriers.')->group(function () {
        Route::middleware('admin.can:courier.view,courier.manage')->group(function () {
            Route::get('/', [CourierManageController::class, 'index'])->name('index');
            Route::get('/consignments', [CourierConsignmentController::class, 'index'])->name('consignments');
            Route::get('/consignments/{consignment}', [CourierConsignmentController::class, 'show'])->whereNumber('consignment')->name('consignments.show');
            Route::get('/logs', [CourierLogController::class, 'index'])->name('logs');
        });

        Route::middleware('admin.can:courier.manage')->group(function () {
            Route::post('/', [CourierManageController::class, 'store'])->name('store');
            Route::post('/settings', [CourierManageController::class, 'settings'])->name('settings');
            Route::get('/{courier}/edit', [CourierManageController::class, 'edit'])->whereNumber('courier')->name('edit');
            Route::post('/{courier}', [CourierManageController::class, 'update'])->whereNumber('courier')->name('update');
            Route::post('/{courier}/toggle', [CourierManageController::class, 'toggle'])->whereNumber('courier')->name('toggle');
            Route::post('/{courier}/test', [CourierManageController::class, 'test'])->whereNumber('courier')->name('test');

            Route::post('/consignments/sync-all', [CourierConsignmentController::class, 'syncAll'])->name('consignments.sync-all');
            Route::post('/consignments/{consignment}/sync', [CourierConsignmentController::class, 'sync'])->whereNumber('consignment')->name('consignments.sync');
            Route::post('/consignments/{consignment}/status', [CourierConsignmentController::class, 'status'])->whereNumber('consignment')->name('consignments.status');
            Route::post('/consignments/{consignment}/cancel', [CourierConsignmentController::class, 'cancel'])->whereNumber('consignment')->name('consignments.cancel');
        });
    });

    // Phase 22B — booking a courier parcel for an order (from the admin order page)
    Route::middleware('admin.can:courier.manage')->group(function () {
        Route::post('/orders/{order}/courier', [CourierConsignmentController::class, 'book'])->name('admin.orders.courier.book');
    });

    // Phase 22C — SMS & Mail Centre (SMS gateways, SMS/mail templates, SMTP settings, logs)
    Route::prefix('messaging')->name('admin.messaging.')->group(function () {
        Route::middleware('admin.can:messaging.view,messaging.manage')->group(function () {
            Route::get('/sms', [SmsGatewayController::class, 'index'])->name('sms.index');
            Route::get('/sms/templates', [SmsTemplateController::class, 'index'])->name('sms.templates');
            Route::get('/sms/logs', [SmsLogController::class, 'index'])->name('sms.logs');
            Route::get('/mail', [MailSettingController::class, 'index'])->name('mail.settings');
            Route::get('/mail/templates', [MailTemplateController::class, 'index'])->name('mail.templates');
            Route::get('/mail/logs', [MailLogController::class, 'index'])->name('mail.logs');
        });

        Route::middleware('admin.can:messaging.manage')->group(function () {
            Route::post('/sms/{gateway}', [SmsGatewayController::class, 'update'])->whereNumber('gateway')->name('sms.update');
            Route::post('/sms/{gateway}/toggle', [SmsGatewayController::class, 'toggle'])->whereNumber('gateway')->name('sms.toggle');
            Route::post('/sms/{gateway}/default', [SmsGatewayController::class, 'makeDefault'])->whereNumber('gateway')->name('sms.default');
            Route::post('/sms/{gateway}/test', [SmsGatewayController::class, 'test'])->whereNumber('gateway')->name('sms.test');
            Route::post('/sms/templates/{template}', [SmsTemplateController::class, 'update'])->whereNumber('template')->name('sms.templates.update');

            Route::post('/mail', [MailSettingController::class, 'update'])->name('mail.update');
            Route::post('/mail/test', [MailSettingController::class, 'test'])->name('mail.test');
            Route::post('/mail/templates/{template}', [MailTemplateController::class, 'update'])->whereNumber('template')->name('mail.templates.update');
        });
    });
});
