<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AiCopilotController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AnalyticsReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthPasswordController;
use App\Http\Controllers\B2bBillingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\EcommerceController;
use App\Http\Controllers\EcommerceCustomerController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MerchantMessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StoreActionRequestController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SuperAdminActivityController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SuperAdminMessageController;
use App\Http\Controllers\SuperAdminProductDeletionRequestController;
use App\Http\Controllers\SuperAdminSubscriptionController;
use App\Http\Middleware\TrackStoreActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'index'])->name('login');
    Route::get('/login', [AuthController::class, 'index'])->name('login.page');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::get('/mot-de-passe-oublie', [AuthPasswordController::class, 'requestForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [AuthPasswordController::class, 'sendResetLink'])->middleware('throttle:login')->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [AuthPasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [AuthPasswordController::class, 'reset'])->name('password.update');
});

Route::get('/boutique/{store}', [EcommerceController::class, 'shop'])->name('ecommerce.shop');
Route::prefix('/boutique/{store}/compte')->name('ecommerce.customer.')->group(function () {
    Route::get('/inscription', [EcommerceCustomerController::class, 'registerForm'])->name('register');
    Route::post('/inscription', [EcommerceCustomerController::class, 'register'])->middleware('throttle:login')->name('register.store');
    Route::get('/connexion', [EcommerceCustomerController::class, 'loginForm'])->name('login');
    Route::post('/connexion', [EcommerceCustomerController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/', [EcommerceCustomerController::class, 'account'])->name('account');
    Route::post('/deconnexion', [EcommerceCustomerController::class, 'logout'])->name('logout');
});
Route::post('/boutique/{store}/commander', [EcommerceController::class, 'checkout'])->name('ecommerce.checkout');
Route::get('/health', function () {
    try {
        DB::connection()->getPdo();

        return response()->json(['status' => 'ok', 'database' => 'ok']);
    } catch (Throwable $exception) {
        report($exception);

        return response()->json(['status' => 'degraded', 'database' => 'unavailable'], 503);
    }
})->name('health');

Route::middleware(['auth', TrackStoreActivity::class])->group(function () {
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('store-owner')->group(function () {
        Route::get('/abonnement', [SubscriptionController::class, 'index'])->name('subscription.index');
        Route::post('/abonnement/demandes', [SubscriptionController::class, 'store'])->name('subscription.requests.store');
        Route::get('/messagerie', [MerchantMessageController::class, 'index'])->name('merchant-messages.index');
        Route::post('/messagerie', [MerchantMessageController::class, 'store'])->name('merchant-messages.store');
    });

    Route::middleware('super-admin')->prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/', [SuperAdminController::class, 'index'])->name('index');
        Route::get('/activite-boutiques', [SuperAdminActivityController::class, 'index'])->name('activity');
        Route::get('/activite-boutiques/{store}/rapport.pdf', [SuperAdminActivityController::class, 'download'])->name('activity.pdf');
        Route::get('/marchands', [SuperAdminController::class, 'merchants'])->name('merchants');
        Route::post('/marchands', [SuperAdminController::class, 'storeMerchant'])->name('merchants.store');
        Route::get('/marchands/{store}', [SuperAdminController::class, 'showMerchant'])->name('merchants.show');
        Route::get('/demandes-suppression-articles', [SuperAdminProductDeletionRequestController::class, 'index'])->name('product-deletion-requests');
        Route::post('/demandes-suppression-articles/{actionRequest}/approuver', [SuperAdminProductDeletionRequestController::class, 'approve'])->name('product-deletion-requests.approve');
        Route::post('/demandes-suppression-articles/{actionRequest}/refuser', [SuperAdminProductDeletionRequestController::class, 'reject'])->name('product-deletion-requests.reject');
        Route::get('/marchands/{store}/modifier', [SuperAdminController::class, 'editMerchant'])->name('merchants.edit');
        Route::put('/marchands/{store}', [SuperAdminController::class, 'updateMerchant'])->name('merchants.update');
        Route::delete('/marchands/{store}', [SuperAdminController::class, 'destroyMerchant'])->name('merchants.destroy');
        Route::put('/marchands/{store}/statut', [SuperAdminController::class, 'toggleMerchant'])->name('merchants.toggle');
        Route::put('/marchands/{store}/forfait', [SuperAdminController::class, 'assignPlan'])->name('merchants.plan');
        Route::get('/abonnements', [SuperAdminSubscriptionController::class, 'index'])->name('subscriptions');
        Route::put('/abonnements/demandes/{subscriptionRequest}/approuver', [SuperAdminSubscriptionController::class, 'approve'])->name('subscriptions.approve');
        Route::put('/abonnements/demandes/{subscriptionRequest}/refuser', [SuperAdminSubscriptionController::class, 'reject'])->name('subscriptions.reject');
        Route::get('/messages', [SuperAdminMessageController::class, 'index'])->name('messages');
        Route::get('/messages/{store}', [SuperAdminMessageController::class, 'show'])->name('messages.show');
        Route::post('/messages/{store}', [SuperAdminMessageController::class, 'store'])->name('messages.store');
        Route::get('/forfaits', [SuperAdminController::class, 'plans'])->name('plans');
        Route::post('/forfaits', [SuperAdminController::class, 'storePlan'])->name('plans.store');
        Route::put('/forfaits/{plan}', [SuperAdminController::class, 'updatePlan'])->name('plans.update');
        Route::delete('/forfaits/{plan}', [SuperAdminController::class, 'destroyPlan'])->name('plans.destroy');
        Route::get('/journal', [SuperAdminController::class, 'logs'])->name('logs');
        Route::get('/parametres', [SuperAdminController::class, 'systemSettings'])->name('settings');
        Route::put('/parametres', [SuperAdminController::class, 'updateSystemSettings'])->name('settings.update');
        Route::get('/administrateurs', [SuperAdminController::class, 'platformAdmins'])->name('admins');
        Route::post('/administrateurs', [SuperAdminController::class, 'storePlatformAdmin'])->name('admins.store');
        Route::put('/administrateurs/{user}', [SuperAdminController::class, 'updatePlatformAdmin'])->name('admins.update');
        Route::delete('/administrateurs/{user}', [SuperAdminController::class, 'destroyPlatformAdmin'])->name('admins.destroy');
    });
    Route::get('/exports/{resource}/{format}', [ExportController::class, 'download'])
        ->whereIn('format', ['pdf', 'xlsx', 'docx'])
        ->name('exports.download');
    Route::middleware('merchant-subscription')->group(function () {
        Route::get('/accueil', [AccueilController::class, 'index'])->name('accueil');
        Route::get('/recherche', [GlobalSearchController::class, 'index'])->name('search.index');
        Route::middleware('module:analytics')->group(function () {
            Route::get('/analytique', [AnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('/comptabilite', [AccountingController::class, 'index'])->name('accounting.index');
            Route::post('/comptabilite/ecritures', [AccountingController::class, 'store'])->name('accounting.entries.store');
            Route::get('/analytique/rapports/{report}', [AnalyticsReportController::class, 'show'])->name('analytics.reports.show');
            Route::post('/analytique/depenses', [AnalyticsController::class, 'storeExpense'])->name('analytics.expenses.store');
            Route::delete('/analytique/depenses/{expense}', [AnalyticsController::class, 'destroyExpense'])->name('analytics.expenses.destroy');
        });
        Route::middleware(['module:copilot', 'ai-access'])->group(function () {
            Route::get('/copilot', [AiCopilotController::class, 'index'])->name('copilot.index');
            Route::post('/copilot/contenu', [AiCopilotController::class, 'generateContent'])->name('copilot.content');
            Route::post('/copilot/post-social', [AiCopilotController::class, 'generateSocialPost'])->name('copilot.social');
            Route::post('/copilot/faq', [AiCopilotController::class, 'generateFaqResponse'])->name('copilot.faq');
            Route::post('/copilot/paniers/{salesOrder}/relance', [AiCopilotController::class, 'abandonedMessage'])->name('copilot.abandoned-message');
        });
        Route::middleware('module:shop')->group(function () {
            Route::get('/ecommerce', [EcommerceController::class, 'index'])->name('ecommerce.index');
            Route::put('/ecommerce', [EcommerceController::class, 'update'])->name('ecommerce.update');
            Route::put('/ecommerce/produits/{product}/publication', [EcommerceController::class, 'publish'])->name('ecommerce.products.publish');
        });
        Route::middleware('module:invoice')->group(function () {
            Route::get('/facturation-b2b', [B2bBillingController::class, 'index'])->name('billing.index');
            Route::post('/facturation-b2b', [B2bBillingController::class, 'store'])->name('billing.store');
            Route::get('/facturation-b2b/{document}', [B2bBillingController::class, 'show'])->name('billing.show');
            Route::post('/facturation-b2b/{document}/convertir', [B2bBillingController::class, 'convert'])->name('billing.convert');
            Route::put('/facturation-b2b/{document}/statut', [B2bBillingController::class, 'updateStatus'])->name('billing.status');
            Route::post('/facturation-b2b/{document}/paiements', [B2bBillingController::class, 'payment'])->name('billing.payments.store');
        });
        Route::middleware('module:delivery')->group(function () {
            Route::get('/livraisons', [DeliveryController::class, 'index'])->name('delivery.index');
            Route::put('/livraisons/commandes/{salesOrder}', [DeliveryController::class, 'updateOrder'])->name('delivery.orders.update');
            Route::post('/livraisons/livreurs', [DeliveryController::class, 'courier'])->name('delivery.couriers.store');
            Route::post('/livraisons/zones', [DeliveryController::class, 'zone'])->name('delivery.zones.store');
            Route::post('/livraisons/rapprochements', [DeliveryController::class, 'settle'])->name('delivery.settlements.store');
        });
        Route::middleware('store-owner')->group(function () {
            Route::get('/parametres', [SettingsController::class, 'index'])->name('settings');
            Route::put('/parametres', [SettingsController::class, 'update'])->name('settings.update');
            Route::post('/parametres/equipe', [SettingsController::class, 'addMember'])->name('settings.team.store');
            Route::put('/parametres/equipe/{member}/role', [SettingsController::class, 'updateMemberRole'])->name('settings.team.role.update');
            Route::delete('/parametres/equipe/{member}', [SettingsController::class, 'removeMember'])->name('settings.team.destroy');
            Route::post('/parametres/demandes/{actionRequest}/approuver', [StoreActionRequestController::class, 'approve'])->name('settings.action-requests.approve');
            Route::post('/parametres/demandes/{actionRequest}/refuser', [StoreActionRequestController::class, 'reject'])->name('settings.action-requests.reject');
        });
        Route::middleware('module:stock')->group(function () {
            Route::get('/stocks', [InventoryController::class, 'index'])->name('inventory.index');
            Route::get('/stocks/produits/recherche', [InventoryController::class, 'searchProducts'])->name('inventory.products.search');
            Route::post('/stocks/produits', [InventoryController::class, 'store'])->name('inventory.products.store');
            Route::get('/stocks/produits/{product}', [InventoryController::class, 'show'])->name('inventory.products.show');
            Route::put('/stocks/produits/{product}', [InventoryController::class, 'update'])->name('inventory.products.update');
            Route::delete('/stocks/produits/{product}', [InventoryController::class, 'destroy'])->name('inventory.products.destroy');
            Route::post('/stocks/produits/{product}/mouvements', [InventoryController::class, 'movement'])->name('inventory.movements.store');
            Route::post('/stocks/fournisseurs', [InventoryController::class, 'supplier'])->name('inventory.suppliers.store');
            Route::post('/stocks/bons-de-commande', [InventoryController::class, 'purchaseOrder'])->name('inventory.purchase-orders.store');
            Route::post('/stocks/bons-de-commande/{purchaseOrder}/receptionner', [InventoryController::class, 'receivePurchaseOrder'])->name('inventory.purchase-orders.receive');
        });
        Route::middleware('module:pos')->group(function () {
            Route::get('/caisse', [PosController::class, 'index'])->name('pos.index');
            Route::post('/caisse/commandes', [PosController::class, 'store'])->name('pos.orders.store');
            Route::get('/caisse/commandes/{salesOrder}', [PosController::class, 'show'])->name('pos.orders.show');
            Route::get('/caisse/commandes/{salesOrder}/pdf', [PosController::class, 'downloadPdf'])->name('pos.orders.pdf');
            Route::put('/caisse/commandes/{salesOrder}/statut', [PosController::class, 'updateStatus'])->name('pos.orders.status');
            Route::post('/caisse/commandes/{salesOrder}/retours', [SalesReturnController::class, 'store'])->name('pos.orders.returns.store');
        });
        Route::middleware('module:crm')->group(function () {
            Route::get('/clients', [CustomerController::class, 'index'])->name('customers.index');
            Route::post('/clients', [CustomerController::class, 'store'])->name('customers.store');
            Route::get('/clients/{customer}', [CustomerController::class, 'show'])->name('customers.show');
            Route::post('/clients/{customer}/paiements', [CustomerController::class, 'payment'])->name('customers.payments.store');
            Route::post('/clients/{customer}/relancer', [CustomerController::class, 'remind'])->name('customers.reminders.store');
        });
    });
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout.post');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
});
