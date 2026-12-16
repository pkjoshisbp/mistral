<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\AnalyticsTrackingController;
use App\Http\Controllers\Api\FaqSyncController;
use App\Http\Controllers\Api\WhatsappWebhookController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\Api\OrderStatusController;
use App\Http\Controllers\Api\ShopifyDataController;
use App\Http\Controllers\Api\MobilePersonalAssistantController;
use App\Http\Controllers\Webhooks\MailgunInboundController;

Route::post('/leads', [LeadController::class, 'store']);
Route::get('/leads', [LeadController::class, 'index']);

// Analytics tracking endpoints
Route::post('/analytics/track', [AnalyticsTrackingController::class, 'track']);

// Import FAQs for an organization (auth via organization api_token)
Route::post('/organizations/{slug}/faqs/import', [FaqSyncController::class, 'import']);

// WhatsApp webhook endpoints (global/back-compat)
Route::get('/webhooks/whatsapp', [WhatsappWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', [WhatsappWebhookController::class, 'receive']);

// Mailgun inbound reply webhook
Route::post('/webhooks/mailgun/inbound', [MailgunInboundController::class, 'handle']);

// Per-organization WhatsApp webhook endpoints (preferred)
Route::get('/webhooks/whatsapp/{org_slug}', [WhatsappWebhookController::class, 'verifyForOrg']);
Route::post('/webhooks/whatsapp/{org_slug}', [WhatsappWebhookController::class, 'receiveForOrg']);

// Order status lookup (rate limited)
Route::get('/order-status/latest', [OrderStatusController::class, 'latest'])->middleware('throttle:20,1');

// Shopify API endpoints for AI backend
Route::prefix('shopify')->group(function () {
    Route::post('/query', [ShopifyDataController::class, 'query']);
    Route::get('/shop/{shop_domain}', [ShopifyDataController::class, 'getShopInfo']);
    Route::get('/health', [ShopifyDataController::class, 'health']);
});

// Organization Shopify integration endpoints
Route::get('/organizations/{org_slug}/shopify-domain', [ShopifyDataController::class, 'getOrgShopDomain']);

// Plugin/App Integration endpoints
Route::prefix('integrations')->group(function () {
    Route::post('/register', [IntegrationController::class, 'register']);
    Route::post('/complete', [IntegrationController::class, 'completeRegistration']);
    Route::get('/widget-script/{org_id}', [IntegrationController::class, 'widgetScript']);
    Route::get('/widget-config/{org_id}', [IntegrationController::class, 'getWidgetConfig']);
    Route::post('/widget-config/{org_id}', [IntegrationController::class, 'updateWidgetConfig']);
    
    // Shopify webhook route (still in API, webhook doesn't need sessions)
    Route::post('/webhook/shopify', [IntegrationController::class, 'shopifyWebhook'])->name('api.integrations.shopify.webhook');
});

Route::prefix('mobile-assistant')->middleware(\App\Http\Middleware\BlockPersonalAssistantImpersonation::class)->group(function () {
    Route::post('/login', [MobilePersonalAssistantController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [MobilePersonalAssistantController::class, 'logout']);
        Route::get('/me', [MobilePersonalAssistantController::class, 'me']);

        Route::get('/settings', [MobilePersonalAssistantController::class, 'getSettings']);
        Route::put('/settings', [MobilePersonalAssistantController::class, 'updateSettings']);

        Route::get('/training/samples', [MobilePersonalAssistantController::class, 'trainingSamples']);
        Route::post('/training/save-correction', [MobilePersonalAssistantController::class, 'saveTrainingCorrection']);
        Route::put('/training/preferences', [MobilePersonalAssistantController::class, 'trainingPreferences']);
        Route::get('/training/dataset', [MobilePersonalAssistantController::class, 'trainingDataset']);
        Route::delete('/training/dataset/{id}', [MobilePersonalAssistantController::class, 'deleteTrainingRecording']);


        Route::post('/voice/transcribe', [MobilePersonalAssistantController::class, 'transcribe']);
        Route::post('/commands/process', [MobilePersonalAssistantController::class, 'processCommand']);

        Route::get('/items', [MobilePersonalAssistantController::class, 'listItems']);
        Route::post('/items', [MobilePersonalAssistantController::class, 'createItem']);
        Route::put('/items/{id}', [MobilePersonalAssistantController::class, 'updateItem']);
        Route::delete('/items/{id}', [MobilePersonalAssistantController::class, 'deleteItem']);
    });
});

// Versioned partner administration interface: server-to-server bearer token required.
Route::prefix('v1/partner/{slug}')->middleware('throttle:60,1')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\Api\PartnerPanelController::class, 'overview']);
    Route::get('/conversations', [\App\Http\Controllers\Api\PartnerPanelController::class, 'conversations']);
    Route::get('/conversations/{id}/messages', [\App\Http\Controllers\Api\PartnerPanelController::class, 'messages']);
    Route::get('/faqs', [\App\Http\Controllers\Api\PartnerPanelController::class, 'faqs']);
    Route::get('/settings', [\App\Http\Controllers\Api\PartnerPanelController::class, 'settings']);
});

Route::prefix('v1/partner/{slug}')->middleware('throttle:30,1')->group(function () {
    Route::post('/conversations/{id}/{action}', [\App\Http\Controllers\Api\PartnerPanelController::class, 'conversationAction']);
    Route::post('/faqs', [\App\Http\Controllers\Api\PartnerPanelController::class, 'saveFaq']);
    Route::put('/faqs/{id}', [\App\Http\Controllers\Api\PartnerPanelController::class, 'saveFaq']);
    Route::delete('/faqs/{id}', [\App\Http\Controllers\Api\PartnerPanelController::class, 'deleteFaq']);
    Route::put('/settings', [\App\Http\Controllers\Api\PartnerPanelController::class, 'updateSettings']);
});

// Companion app uses per-device, user-scoped Sanctum tokens, never organization API keys.
Route::prefix('v1/companion')->group(function () {
    Route::post('/login', [\App\Http\Controllers\Api\CompanionController::class, 'login'])->middleware('throttle:8,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [\App\Http\Controllers\Api\CompanionController::class, 'me']);
        Route::post('/logout', [\App\Http\Controllers\Api\CompanionController::class, 'logout']);
        Route::get('/organizations/{orgId}/overview', [\App\Http\Controllers\Api\CompanionController::class, 'overview']);
        Route::get('/organizations/{orgId}/faqs', [\App\Http\Controllers\Api\CompanionController::class, 'faqs']);
        Route::post('/organizations/{orgId}/faqs', [\App\Http\Controllers\Api\CompanionController::class, 'saveFaq']);
        Route::put('/organizations/{orgId}/faqs/{id}', [\App\Http\Controllers\Api\CompanionController::class, 'saveFaq']);
        Route::get('/organizations/{orgId}/settings', [\App\Http\Controllers\Api\CompanionController::class, 'settings']);
        Route::put('/organizations/{orgId}/settings', [\App\Http\Controllers\Api\CompanionController::class, 'updateSettings']);
        Route::get('/organizations/{orgId}/conversations', [\App\Http\Controllers\Api\CompanionController::class, 'conversations']);
        Route::get('/organizations/{orgId}/conversations/{id}', [\App\Http\Controllers\Api\CompanionController::class, 'messages']);
        Route::post('/organizations/{orgId}/conversations/{id}/{action}', [\App\Http\Controllers\Api\CompanionController::class, 'action']);
    });
});
