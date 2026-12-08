<?php

declare(strict_types=1);

use App\Http\Controllers\Api\v1\ActivityLogController;
use App\Http\Controllers\Api\v1\Admin\AdminActivityLogController;
use App\Http\Controllers\Api\v1\Admin\AdminAuditLogController;
use App\Http\Controllers\Api\v1\Admin\AdminCompanyController;
use App\Http\Controllers\Api\v1\Admin\AdminLoginLogController;
use App\Http\Controllers\Api\v1\Admin\AdminSubscriptionController;
use App\Http\Controllers\Api\v1\Admin\AdminUserController;
use App\Http\Controllers\Api\v1\Admin\SuperAdminDashboardController;
use App\Http\Controllers\Api\v1\AnalyticsController;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\CapitalController;
use App\Http\Controllers\Api\v1\CategoryController;
use App\Http\Controllers\Api\v1\CompanyController;
use App\Http\Controllers\Api\v1\CreditNoteController;
use App\Http\Controllers\Api\v1\CustomerController;
use App\Http\Controllers\Api\v1\DashboardController;
use App\Http\Controllers\Api\v1\DeliveryNoteController;
use App\Http\Controllers\Api\v1\DeliveryNotePdfController;
use App\Http\Controllers\Api\v1\EventController;
use App\Http\Controllers\Api\v1\ExpenseController;
use App\Http\Controllers\Api\v1\ExportController;
use App\Http\Controllers\Api\v1\ImportController;
use App\Http\Controllers\Api\v1\InvoiceController;
use App\Http\Controllers\Api\v1\InvoicePdfController;
use App\Http\Controllers\Api\v1\PasswordResetController;
use App\Http\Controllers\Api\v1\PaymentController;
use App\Http\Controllers\Api\v1\PayrollController;
use App\Http\Controllers\Api\v1\PosController;
use App\Http\Controllers\Api\v1\ProductController;
use App\Http\Controllers\Api\v1\ProductVariantController;
use App\Http\Controllers\Api\v1\ProfitController;
use App\Http\Controllers\Api\v1\PurchaseOrderController;
use App\Http\Controllers\Api\v1\QuoteController;
use App\Http\Controllers\Api\v1\QuotePdfController;
use App\Http\Controllers\Api\v1\RoleAndPermissionController;
use App\Http\Controllers\Api\v1\SettingController;
use App\Http\Controllers\Api\v1\StockMovementController;
use App\Http\Controllers\Api\v1\StockTransferController;
use App\Http\Controllers\Api\v1\StockValuationController;
use App\Http\Controllers\Api\v1\SubscriptionController;
use App\Http\Controllers\Api\v1\SupplierController;
use App\Http\Controllers\Api\v1\SupplierPaymentController;
use App\Http\Controllers\Api\v1\TaxController;
use App\Http\Controllers\Api\v1\TourController;
use App\Http\Controllers\Api\v1\UnitController;
use App\Http\Controllers\Api\v1\UserController;
use App\Http\Controllers\Api\v1\WarehouseController;
use App\Http\Controllers\Api\v1\WebhookEndpointController;
use Illuminate\Support\Facades\Route;

Route::name('api.v1.')->prefix('v1')->group(function () {

    // Registration does not require tenant context (creates new tenant)
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register')->middleware('throttle:10,10');
    Route::post('/auth/verify-email', [AuthController::class, 'verifyEmail'])->name('auth.verify-email')->middleware('throttle:10,10');
    Route::post('/auth/resend-verification', [AuthController::class, 'resendVerification'])->name('auth.resend-verification')->middleware('throttle:3,5');

    // Login detects tenant from user email (no tenant middleware required)
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login')->middleware('throttle:10,15');

    // Vérification 2FA super-admin (token de challenge requis).
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/2fa/verify', [AuthController::class, 'verifyTwoFactor'])->name('auth.2fa.verify')->middleware('throttle:10,5');
        Route::post('/auth/2fa/resend', [AuthController::class, 'resendTwoFactor'])->name('auth.2fa.resend')->middleware('throttle:3,5');
    });

    // Gestion TOTP/codes de secours super-admin (token normal authentifié).
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/2fa/totp/setup', [AuthController::class, 'totpSetup'])->name('auth.2fa.totp.setup')->middleware('throttle:10,5');
        Route::post('/auth/2fa/totp/confirm', [AuthController::class, 'totpConfirm'])->name('auth.2fa.totp.confirm')->middleware('throttle:10,5');
        Route::post('/auth/2fa/totp/disable', [AuthController::class, 'totpDisable'])->name('auth.2fa.totp.disable')->middleware('throttle:5,5');
        Route::post('/auth/2fa/totp/recovery-codes', [AuthController::class, 'totpRecoveryCodesRegenerate'])->name('auth.2fa.totp.recovery')->middleware('throttle:5,5');
    });

    // Google OAuth (ID token verified server-side, creates tenant or links account)
    Route::post('/auth/google/profile', [AuthController::class, 'googleProfile'])->name('auth.google.profile')->middleware('throttle:10,10');
    Route::post('/auth/google', [AuthController::class, 'google'])->name('auth.google')->middleware('throttle:10,10');

    // Password reset (no auth required) - rate limited
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot'])->name('auth.forgot-password')->middleware('throttle:3,60');
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->name('auth.reset-password')->middleware('throttle:5,60');

    // Public plans (no auth required) - for registration
    Route::get('subscriptions/plans', [SubscriptionController::class, 'plans'])->name('subscriptions.plans')->middleware('throttle:30,1');

    // Authenticated routes with tenant context
    Route::middleware(['auth:sanctum', 'tenant', 'bindings', 'quota', 'throttle:100,1'])->group(function () {

        // Auth profile
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/ping', [AuthController::class, 'ping'])->name('auth.ping');
        Route::put('/auth/locale', [AuthController::class, 'updateLocale'])->name('auth.locale');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        // Guided tour (personalised from the authenticated user's real permissions)
        Route::get('/auth/tour', [TourController::class, 'show'])->name('auth.tour');
        Route::post('/auth/tour/complete', [TourController::class, 'complete'])->name('auth.tour.complete');
        Route::post('/auth/tour/restart', [TourController::class, 'restart'])->name('auth.tour.restart');

        // Products
        Route::apiResource('products', ProductController::class);
        Route::post('products/bulk-delete', [ProductController::class, 'bulkDelete'])->name('products.bulk-delete');
        Route::post('products/bulk-update', [ProductController::class, 'bulkUpdate'])->name('products.bulk-update');
        Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
        Route::apiResource('products.variants', ProductVariantController::class)->shallow();

        // Categories
        Route::apiResource('categories', CategoryController::class);

        // Warehouses
        Route::apiResource('warehouses', WarehouseController::class);

        // Customers
        Route::post('customers/bulk-delete', [CustomerController::class, 'bulkDelete'])->name('customers.bulk-delete');
        Route::apiResource('customers', CustomerController::class);

        // Suppliers
        Route::post('suppliers/bulk-delete', [SupplierController::class, 'bulkDelete'])->name('suppliers.bulk-delete');
        Route::apiResource('suppliers', SupplierController::class);

        // Purchase Orders
        Route::post('purchase-orders/bulk-delete', [PurchaseOrderController::class, 'bulkDelete'])->name('purchase-orders.bulk-delete');
        Route::apiResource('purchase-orders', PurchaseOrderController::class);
        Route::post('purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'markAsReceived'])->name('purchase-orders.receive');

        // Supplier Payments
        Route::apiResource('supplier-payments', SupplierPaymentController::class)->only(['index', 'store']);

        // Credit Notes
        Route::get('credit-notes/summary', [CreditNoteController::class, 'summary'])->name('credit-notes.summary');
        Route::get('credit-notes/creditable-quantities', [CreditNoteController::class, 'creditableQuantities'])->name('credit-notes.creditable-quantities');
        Route::post('credit-notes/bulk-delete', [CreditNoteController::class, 'bulkDelete'])->name('credit-notes.bulk-delete');
        Route::apiResource('credit-notes', CreditNoteController::class);
        Route::post('credit-notes/{credit_note}/validate', [CreditNoteController::class, 'validateCreditNote'])->name('credit-notes.validate');

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Invoices
        Route::get('invoices/summary', [InvoiceController::class, 'summary'])->name('invoices.summary');
        Route::apiResource('invoices', InvoiceController::class);
        Route::post('invoices/bulk-delete', [InvoiceController::class, 'bulkDelete'])->name('invoices.bulk-delete');
        Route::patch('invoices/{invoice}/mark-as-sent', [InvoiceController::class, 'markAsSent'])->name('invoices.mark-as-sent');
        Route::patch('invoices/{invoice}/mark-as-cancelled', [InvoiceController::class, 'markAsCancelled'])->name('invoices.mark-as-cancelled');
        Route::get('invoices/{invoice}/pdf', [InvoicePdfController::class, 'download'])->name('invoices.pdf');
        Route::get('invoices/{invoice}/pdf/preview', [InvoicePdfController::class, 'preview'])->name('invoices.pdf.preview');
        Route::post('invoices/{invoice}/pdf/async', [InvoicePdfController::class, 'exportAsync'])->name('invoices.pdf.async');

        // Payments
        Route::get('payments/summary', [PaymentController::class, 'summary'])->name('payments.summary');
        Route::apiResource('payments', PaymentController::class);

        // Stock Transfers
        Route::apiResource('stock-transfers', StockTransferController::class)->only(['index', 'store', 'show']);

        // Stock Movements
        Route::apiResource('stock-movements', StockMovementController::class)->only(['index', 'store']);

        // Stock Valuation
        Route::prefix('stock-valuation')->name('stock-valuation.')->group(function () {
            Route::get('/summary', [StockValuationController::class, 'summary'])->name('summary');
            Route::get('/products/{product}', [StockValuationController::class, 'product'])->name('product');
            Route::get('/products/{product}/average-cost', [StockValuationController::class, 'averageCost'])->name('average-cost');
        });

        // Delivery Notes
        Route::post('delivery-notes/bulk-delete', [DeliveryNoteController::class, 'bulkDelete'])->name('delivery-notes.bulk-delete');
        Route::apiResource('delivery-notes', DeliveryNoteController::class);
        Route::patch('delivery-notes/{delivery_note}/mark-as-shipped', [DeliveryNoteController::class, 'markAsShipped'])->name('delivery-notes.mark-as-shipped');
        Route::patch('delivery-notes/{delivery_note}/mark-as-delivered', [DeliveryNoteController::class, 'markAsDelivered'])->name('delivery-notes.mark-as-delivered');
        Route::patch('delivery-notes/{delivery_note}/mark-as-returned', [DeliveryNoteController::class, 'markAsReturned'])->name('delivery-notes.mark-as-returned');
        Route::get('delivery-notes/{delivery_note}/pdf', [DeliveryNotePdfController::class, 'download'])->name('delivery-notes.pdf');
        Route::get('delivery-notes/{delivery_note}/pdf/preview', [DeliveryNotePdfController::class, 'preview'])->name('delivery-notes.pdf.preview');
        Route::post('delivery-notes/{delivery_note}/pdf/async', [DeliveryNotePdfController::class, 'exportAsync'])->name('delivery-notes.pdf.async');

        // Taxes
        Route::apiResource('taxes', TaxController::class);

        // Quotes
        Route::post('quotes/bulk-delete', [QuoteController::class, 'bulkDelete'])->name('quotes.bulk-delete');
        Route::apiResource('quotes', QuoteController::class);
        Route::patch('quotes/{quote}/mark-as-sent', [QuoteController::class, 'markAsSent'])->name('quotes.mark-as-sent');
        Route::patch('quotes/{quote}/mark-as-accepted', [QuoteController::class, 'markAsAccepted'])->name('quotes.mark-as-accepted');
        Route::patch('quotes/{quote}/mark-as-rejected', [QuoteController::class, 'markAsRejected'])->name('quotes.mark-as-rejected');
        Route::post('quotes/{quote}/convert-to-invoice', [QuoteController::class, 'convertToInvoice'])->name('quotes.convert-to-invoice');
        Route::get('quotes/{quote}/pdf', [QuotePdfController::class, 'download'])->name('quotes.pdf');
        Route::get('quotes/{quote}/pdf/preview', [QuotePdfController::class, 'preview'])->name('quotes.pdf.preview');
        Route::post('quotes/{quote}/pdf/async', [QuotePdfController::class, 'exportAsync'])->name('quotes.pdf.async');

        // Subscriptions (lecture seule : la gestion est dans le panneau Super Admin)
        Route::get('subscriptions/current', [SubscriptionController::class, 'current'])->name('subscriptions.current');

        // Users
        Route::apiResource('users', UserController::class);

        // Roles & Permissions
        Route::get('roles', [RoleAndPermissionController::class, 'roles']);
        Route::post('roles', [RoleAndPermissionController::class, 'store']);
        Route::put('roles/{role}', [RoleAndPermissionController::class, 'update']);
        Route::delete('roles/{role}', [RoleAndPermissionController::class, 'destroy']);
        Route::get('permissions', [RoleAndPermissionController::class, 'permissions']);

        // Activity Logs
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

        // Company
        Route::get('/company', [CompanyController::class, 'show'])->name('company.show');
        Route::put('/company', [CompanyController::class, 'update'])->name('company.update');
        Route::post('company/logo', [CompanyController::class, 'uploadLogo'])->name('company.logo');
        Route::delete('company/logo', [CompanyController::class, 'deleteLogo'])->name('company.logo.delete');

        // Units
        Route::apiResource('units', UnitController::class);

        // Events
        Route::apiResource('events', EventController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

        // Expenses
        Route::apiResource('expenses', ExpenseController::class)->only(['index', 'store', 'destroy']);

        // Payroll (RH / paie)
        Route::apiResource('employees', PayrollController::class)->parameters(['employees' => 'employee'])->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::get('payroll-runs', [PayrollController::class, 'runsIndex'])->name('payroll-runs.index');
        Route::post('payroll-runs', [PayrollController::class, 'runsStore'])->name('payroll-runs.store');
        Route::get('payroll-runs/{payrollRun}', [PayrollController::class, 'runsShow'])->name('payroll-runs.show');
        Route::post('payroll-runs/{payrollRun}/validate', [PayrollController::class, 'runsValidate'])->name('payroll-runs.validate');
        Route::post('payroll-runs/{payrollRun}/pay', [PayrollController::class, 'runsPay'])->name('payroll-runs.pay');
        Route::delete('payroll-runs/{payrollRun}', [PayrollController::class, 'runsDestroy'])->name('payroll-runs.destroy');

        // Webhook Endpoints
        Route::get('webhook-events', [WebhookEndpointController::class, 'events'])->name('webhook-events');
        Route::apiResource('webhook-endpoints', WebhookEndpointController::class);

        // Settings
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-mail', [SettingController::class, 'testMail'])->name('settings.test-mail');

        // Analytics
        Route::prefix('analytics')->name('analytics.')->group(function () {
            Route::get('/overview', [AnalyticsController::class, 'overview'])->name('overview');
            Route::get('/revenue-growth', [AnalyticsController::class, 'revenueGrowth'])->name('revenue-growth');
            Route::get('/top-products', [AnalyticsController::class, 'topProducts'])->name('top-products');
            Route::get('/top-customers', [AnalyticsController::class, 'topCustomers'])->name('top-customers');
            Route::get('/recent-invoices', [AnalyticsController::class, 'recentInvoices'])->name('recent-invoices');
            Route::get('/expenses-by-category', [AnalyticsController::class, 'expensesByCategory'])->name('expenses-by-category');
        });

        // Profits
        Route::prefix('profits')->name('profits.')->group(function () {
            Route::get('/summary', [ProfitController::class, 'summary'])->name('summary');
            Route::get('/by-product', [ProfitController::class, 'byProduct'])->name('by-product');
            Route::get('/by-customer', [ProfitController::class, 'byCustomer'])->name('by-customer');
            Route::get('/by-invoice', [ProfitController::class, 'byInvoice'])->name('by-invoice');
            Route::post('/recalculate/{invoice}', [ProfitController::class, 'recalculate'])->name('recalculate');
        });

        // Capital
        Route::get('capital', [CapitalController::class, 'show'])->name('capital.show');
        Route::put('capital', [CapitalController::class, 'update'])->name('capital.update');

        // POS (Point of Sale)
        Route::prefix('pos')->name('pos.')->group(function () {
            Route::get('/session/current', [PosController::class, 'currentSession'])->name('session.current');
            Route::post('/session/open', [PosController::class, 'openSession'])->name('session.open');
            Route::post('/session/{session}/close', [PosController::class, 'closeSession'])->name('session.close');
            Route::get('/catalog', [PosController::class, 'catalog'])->name('catalog');
            Route::post('/sale', [PosController::class, 'processSale'])->name('sale');
            Route::get('/sessions', [PosController::class, 'sessions'])->name('sessions');
            Route::get('/sessions/{session}', [PosController::class, 'sessionSales'])->name('sessions.sales');
        });

        // Exports (sync - immediate download)
        Route::get('exports/products', [ExportController::class, 'exportProducts'])->name('exports.products');
        Route::get('exports/products/csv', [ExportController::class, 'exportProductsCsv'])->name('exports.products.csv');
        Route::get('exports/customers', [ExportController::class, 'exportCustomers'])->name('exports.customers');
        Route::get('exports/customers/csv', [ExportController::class, 'exportCustomersCsv'])->name('exports.customers.csv');
        Route::get('exports/invoices', [ExportController::class, 'exportInvoices'])->name('exports.invoices');
        Route::get('exports/invoices/csv', [ExportController::class, 'exportInvoicesCsv'])->name('exports.invoices.csv');
        Route::get('exports/stock', [ExportController::class, 'exportStock'])->name('exports.stock');
        Route::get('exports/delivery-notes', [ExportController::class, 'exportDeliveryNotes'])->name('exports.delivery-notes');
        Route::get('exports/delivery-notes/csv', [ExportController::class, 'exportDeliveryNotesCsv'])->name('exports.delivery-notes.csv');
        Route::get('exports/expenses', [ExportController::class, 'exportExpenses'])->name('exports.expenses');
        Route::get('exports/expenses/csv', [ExportController::class, 'exportExpensesCsv'])->name('exports.expenses.csv');
        Route::get('exports/quotes', [ExportController::class, 'exportQuotes'])->name('exports.quotes');
        Route::get('exports/quotes/csv', [ExportController::class, 'exportQuotesCsv'])->name('exports.quotes.csv');
        Route::get('exports/credit-notes', [ExportController::class, 'exportCreditNotes'])->name('exports.credit-notes');
        Route::get('exports/credit-notes/csv', [ExportController::class, 'exportCreditNotesCsv'])->name('exports.credit-notes.csv');
        Route::get('exports/suppliers', [ExportController::class, 'exportSuppliers'])->name('exports.suppliers');
        Route::get('exports/suppliers/csv', [ExportController::class, 'exportSuppliersCsv'])->name('exports.suppliers.csv');
        Route::get('exports/purchase-orders', [ExportController::class, 'exportPurchaseOrders'])->name('exports.purchase-orders');
        Route::get('exports/purchase-orders/csv', [ExportController::class, 'exportPurchaseOrdersCsv'])->name('exports.purchase-orders.csv');

        // Exports (async - queued)
        Route::post('exports/async/{type}', [ExportController::class, 'exportAsync'])->name('exports.async');
        Route::get('exports/async/{export}/status', [ExportController::class, 'status'])->name('exports.async.status');
        Route::get('exports/async/{export}/download', [ExportController::class, 'download'])->name('exports.async.download');

        // Imports
        Route::post('imports/products', [ImportController::class, 'importProducts'])->name('imports.products');
        Route::post('imports/customers', [ImportController::class, 'importCustomers'])->name('imports.customers');
    });

    // Super admin routes (global, no tenant scope)
    // Limitation de débit dédiée pour réduire les abus sur le panneau sensible.
    Route::middleware(['auth:sanctum', 'admin', 'bindings', 'throttle:60,1', 'admin.audit'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/companies/stats', [AdminCompanyController::class, 'stats'])->name('companies.stats');
        Route::get('/companies/export', [AdminCompanyController::class, 'export'])->name('companies.export');
        Route::get('/companies', [AdminCompanyController::class, 'index'])->name('companies.index');
        Route::get('/companies/{company}', [AdminCompanyController::class, 'show'])->name('companies.show');
        Route::put('/companies/{company}', [AdminCompanyController::class, 'update'])->name('companies.update');
        // Actions sensibles : re-confirmation du mot de passe admin obligatoire.
        Route::delete('/companies/{company}', [AdminCompanyController::class, 'destroy'])->middleware('admin.confirm')->name('companies.destroy');
        Route::post('/companies/{company}/suspend', [AdminCompanyController::class, 'suspend'])->middleware('admin.confirm')->name('companies.suspend');
        Route::post('/companies/{company}/activate', [AdminCompanyController::class, 'activate'])->middleware('admin.confirm')->name('companies.activate');
        Route::post('/companies/{company}/assign-plan', [AdminCompanyController::class, 'assignPlan'])->middleware('admin.confirm')->name('companies.assign-plan');

        // Gestion centralisée des abonnements
        Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('/subscriptions/plans', [AdminSubscriptionController::class, 'plans'])->name('subscriptions.plans');
        Route::put('/subscriptions/plans/{plan}', [AdminSubscriptionController::class, 'updatePlan'])->middleware('admin.confirm')->name('subscriptions.plans.update');
        Route::get('/subscriptions/over-quota', [AdminSubscriptionController::class, 'overQuota'])->name('subscriptions.over-quota');
        Route::get('/subscriptions/{company}', [AdminSubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('/subscriptions/{company}/assign', [AdminSubscriptionController::class, 'assign'])->middleware('admin.confirm')->name('subscriptions.assign');
        Route::post('/subscriptions/{company}/renew', [AdminSubscriptionController::class, 'renew'])->middleware('admin.confirm')->name('subscriptions.renew');
        Route::post('/subscriptions/{company}/trial/extend', [AdminSubscriptionController::class, 'extendTrial'])->middleware('admin.confirm')->name('subscriptions.trial.extend');
        Route::post('/subscriptions/{company}/trial/reset', [AdminSubscriptionController::class, 'resetTrial'])->middleware('admin.confirm')->name('subscriptions.trial.reset');
        Route::post('/subscriptions/{company}/suspend', [AdminSubscriptionController::class, 'suspend'])->middleware('admin.confirm')->name('subscriptions.suspend');
        Route::post('/subscriptions/{company}/reactivate', [AdminSubscriptionController::class, 'reactivate'])->middleware('admin.confirm')->name('subscriptions.reactivate');
        Route::post('/subscriptions/{company}/sync-freeze', [AdminSubscriptionController::class, 'syncFreeze'])->middleware('admin.confirm')->name('subscriptions.sync-freeze');

        Route::get('/login-logs', [AdminLoginLogController::class, 'index'])->name('login-logs');
        Route::get('/login-logs/export', [AdminLoginLogController::class, 'export'])->name('login-logs.export');
        Route::get('/login-logs/summary', [AdminLoginLogController::class, 'summary'])->name('login-logs.summary');
        Route::get('/activity-logs', [AdminActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/activity-logs/export', [AdminActivityLogController::class, 'export'])->name('activity-logs.export');
        // Journal dédié des actions sensibles du super-admin (IP, user-agent, avant/après).
        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/export', [AdminAuditLogController::class, 'export'])->name('audit-logs.export');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users/{id}/suspend', [AdminUserController::class, 'suspend'])->middleware('admin.confirm')->name('users.suspend');
        Route::post('/users/{id}/activate', [AdminUserController::class, 'activate'])->middleware('admin.confirm')->name('users.activate');
    });
});
