<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use App\Models\Organization;
use App\Models\Integration;
use App\Models\User;
use App\Mail\ShopifyWelcomeEmail;
use App\Models\OrganizationAction;
use App\Services\ActionService;

class IntegrationController extends Controller
{
    /**
     * Register a new integration (WordPress/WooCommerce or initiate Shopify OAuth)
     */
    public function register(Request $request)
    {
        $request->validate([
            'provider' => 'required|in:shopify,woocommerce,wordpress',
            'shop' => 'required|string',
            'return_url' => 'nullable|url'
        ]);

        $provider = $request->input('provider');
        $shop = $request->input('shop');
        
        Log::info('Integration registration attempt', [
            'provider' => $provider,
            'shop' => $shop,
            'return_url' => $request->input('return_url'),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        if ($provider === 'shopify') {
            return $this->initiateShopifyOAuth($shop, $request->input('return_url'));
        }

        if (in_array($provider, ['woocommerce', 'wordpress'])) {
            return $this->registerWordPress($provider, $shop);
        }

        Log::warning('Invalid provider specified', ['provider' => $provider]);
        return response()->json(['ok' => false, 'message' => 'Invalid provider'], 400);
    }

    /**
     * Complete WordPress/WooCommerce registration with token
     */
    public function completeRegistration(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'site_name' => 'nullable|string',
            'admin_email' => 'nullable|email',
            'phone' => 'nullable|string',
            'description' => 'nullable|string',
            'welcome_message' => 'nullable|string'
        ]);

        $token = $request->input('token');
        
        // Find pending registration
        $pending = DB::table('integration_pending')
            ->where('token', $token)
            ->where('expires_at', '>', now())
            ->first();

        if (!$pending) {
            return response()->json(['ok' => false, 'message' => 'Invalid or expired token'], 400);
        }

        // Create organization and integration
        $orgName = $request->input('site_name', parse_url($pending->site, PHP_URL_HOST));

        $organization = null;

        $existingIntegration = Integration::where('provider', $pending->provider)
            ->where('shop', $pending->site)
            ->first();
        if ($existingIntegration && $existingIntegration->organization) {
            $organization = $existingIntegration->organization;
            Log::info('Using existing organization from integration', [
                'existing_org_id' => $organization->id,
                'website' => $pending->site,
                'provider' => $pending->provider
            ]);
        }

        if (!$organization) {
            $organization = Organization::where('website', $pending->site)->first();
        }

        if (!$organization && $request->filled('admin_email')) {
            $organization = Organization::where('contact_email', $request->input('admin_email'))->first();
        }

        if (!$organization && $request->filled('admin_email')) {
            $organization = Organization::whereHas('users', function ($q) use ($request) {
                $q->where('email', $request->input('admin_email'));
            })->first();
        }

        if ($organization) {
            $updates = [];
            if (!$organization->website) {
                $updates['website'] = $pending->site;
            }
            if (!$organization->contact_email && $request->filled('admin_email')) {
                $updates['contact_email'] = $request->input('admin_email');
            }
            if (!$organization->contact_phone && $request->filled('phone')) {
                $updates['contact_phone'] = $request->input('phone');
            }
            if (!$organization->description && $request->filled('description')) {
                $updates['description'] = $request->input('description');
            }
            if (!empty($updates)) {
                $organization->update($updates);
            }

            Log::info('Using existing organization for WordPress integration', [
                'existing_org_id' => $organization->id,
                'website' => $pending->site
            ]);
        } else {
            // Create new organization
            $slug = Str::slug($orgName . '-' . Str::random(6));

            $organization = Organization::create([
                'name' => $orgName,
                'slug' => $slug,
                'website' => $pending->site,
                'contact_email' => $request->input('admin_email'),
                'contact_phone' => $request->input('phone', ''),
                'description' => $request->input('description', "WordPress/WooCommerce site integrated via plugin"),
                'token_balance' => 20000 // Initial 20K tokens for new organizations
            ]);

            Log::info('Created new organization for WordPress integration', [
                'org_id' => $organization->id,
                'website' => $pending->site
            ]);
        }

        // Check if integration already exists, otherwise create new one
        $integration = Integration::updateOrCreate(
            [
                'organization_id' => $organization->id,
                'provider' => $pending->provider
            ],
            [
                'shop' => $pending->site,
                'settings' => [] // No widget settings here anymore
            ]
        );

        // Save widget settings to organization instead
        $organizationSettings = $organization->settings ?? [];
        $organizationSettings = array_merge($organizationSettings, [
            'widget_position' => 'bottom-right',
            'primary_color' => '#007bff',
            'welcome_message' => $request->input('welcome_message', 'Hello! How can I help you today?'),
            'widget_offset_x' => 20,
            'widget_offset_y' => 20
        ]);
        
        $organization->settings = $organizationSettings;
        $organization->save();

        // Remove pending token
        DB::table('integration_pending')->where('id', $pending->id)->delete();

        Log::info('WordPress integration completed', [
            'org_id' => $organization->id,
            'provider' => $pending->provider,
            'site' => $pending->site
        ]);

        return response()->json([
            'ok' => true,
            'org_id' => $organization->id,
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug
            ]
        ]);
    }

    /**
     * Get widget script for a specific organization
     */
    public function widgetScript($org_id)
    {
        $organization = Organization::find($org_id);
        if (!$organization) {
            return response('// Organization not found', 404)
                ->header('Content-Type', 'application/javascript');
        }

        // Use organization settings as single source of truth
        $settings = $organization->settings ?? [];

        // Generate the widget loader script
        $config = [
            'org_id' => $organization->id,
            'widget_position' => $settings['widget_position'] ?? 'bottom-right',
            'primary_color' => $settings['primary_color'] ?? '#007bff',
            'welcome_message' => $settings['welcome_message'] ?? 'Hello! How can I help you today?',
            'widget_offset_x' => $settings['widget_offset_x'] ?? 20,
            'widget_offset_y' => $settings['widget_offset_y'] ?? 20
        ];

        $js = "(function(){
            // AI Chat Support Widget Loader
            var config = " . json_encode($config) . ";
            
            // Load main widget script
            var script = document.createElement('script');
            script.src = 'https://ai-chat.support/widget/' + config.org_id + '/script.js';
            script.async = true;
            
            // Set widget configuration
            window.aiChatConfig = config;
            
            document.head.appendChild(script);
        })();";

        return response($js)->header('Content-Type', 'application/javascript');
    }

    /**
     * Update widget configuration
     */
    public function updateWidgetConfig(Request $request, $org_id)
    {
        $organization = Organization::findOrFail($org_id);

        // Configuration writes must never be authorized by a public organization ID.
        // Existing WordPress integrations only read this endpoint, so read access is unchanged.
        $providedToken = $request->bearerToken() ?: $request->header('X-Api-Token');
        if (!$organization->api_token || !$providedToken ||
            !hash_equals((string) $organization->api_token, (string) $providedToken)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $settings = $organization->settings ?? [];
        
        // Update widget settings
        if ($request->has('widget_position')) {
            $settings['widget_position'] = $request->input('widget_position');
        }
        if ($request->has('primary_color')) {
            $settings['primary_color'] = $request->input('primary_color');
        }
        if ($request->has('welcome_message')) {
            $settings['welcome_message'] = $request->input('welcome_message');
        }
        if ($request->has('widget_offset_x')) {
            $settings['widget_offset_x'] = (int) $request->input('widget_offset_x');
        }
        if ($request->has('widget_offset_y')) {
            $settings['widget_offset_y'] = (int) $request->input('widget_offset_y');
        }

        $organization->settings = $settings;
        $organization->save();

        Log::info('Widget config updated', [
            'org_id' => $org_id,
            'settings' => $settings
        ]);

        return response()->json(['ok' => true, 'settings' => $settings]);
    }

    /**
     * Get widget configuration
     */
    public function getWidgetConfig($org_id)
    {
        $organization = Organization::findOrFail($org_id);

        $settings = $organization->settings ?? [
            'widget_position' => 'bottom-right',
            'primary_color' => '#007bff',
            'welcome_message' => 'Hello! How can I help you today?',
            'widget_offset_x' => 20,
            'widget_offset_y' => 20
        ];

        return response()->json([
            'ok' => true,
            'org_id' => $org_id,
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug
            ],
            'settings' => $settings
        ]);
    }

    /**
     * Initiate Shopify OAuth flow
     */
    private function initiateShopifyOAuth($shop, $returnUrl = null)
    {
        $apiKey = config('services.shopify.key');
        
        Log::info('Initiating Shopify OAuth', [
            'shop' => $shop,
            'has_api_key' => !empty($apiKey),
            'return_url' => $returnUrl
        ]);
        
        if (!$apiKey) {
            Log::error('Shopify OAuth failed - API key not configured');
            return response()->json(['ok' => false, 'message' => 'Shopify API not configured'], 500);
        }

        // read_products: product catalog, read_orders: order history/tracking
        // read_customers: customer data (PCD Level 1+2 approved, ref #93967)
        // read_themes: widget branding colours
        $scopes = 'read_products,read_orders,read_customers,read_themes';
        $state = Str::random(24);
        $redirectUri = config('app.url') . '/api/integrations/shopify/oauth/callback';
        
        $installUrl = "https://{$shop}/admin/oauth/authorize?" . http_build_query([
            'client_id' => $apiKey,
            'scope' => $scopes,
            'redirect_uri' => $redirectUri,
            'state' => $state
        ]);

        // Store state for verification
        session(['shopify_oauth_state' => $state, 'shopify_return_url' => $returnUrl]);

        Log::info('Shopify OAuth URL generated', [
            'shop' => $shop,
            'state' => $state,
            'redirect_uri' => $redirectUri,
            'scopes' => $scopes
        ]);

        return response()->json([
            'ok' => true,
            'install_url' => $installUrl,
            'message' => 'Redirect to install_url to complete Shopify installation'
        ]);
    }

    /**
     * Register WordPress/WooCommerce site
     */
    private function registerWordPress($provider, $site)
    {
        $token = Str::random(32);
        
        DB::table('integration_pending')->insert([
            'provider' => $provider,
            'site' => $site,
            'token' => $token,
            'expires_at' => now()->addHours(24), // 24-hour expiry
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json([
            'ok' => true,
            'token' => $token,
            'message' => 'Use this token to complete registration',
            'expires_in' => '24 hours'
        ]);
    }

    /**
     * Handle Shopify OAuth callback
     */
    public function shopifyCallback(Request $request)
    {
        $shop = $request->get('shop');
        $code = $request->get('code');
        $state = $request->get('state');
        $hmac = $request->get('hmac');

        Log::info('Shopify OAuth callback received', [
            'shop' => $shop,
            'has_code' => !empty($code),
            'has_hmac' => !empty($hmac),
            'parameter_names' => array_keys($request->all())
        ]);

        // Verify HMAC instead of session state (more reliable for OAuth redirects)
        if (!$this->verifyShopifyHmac($request)) {
            Log::warning('Shopify OAuth HMAC verification failed', [
                'shop' => $shop,
                'has_hmac' => !empty($hmac)
            ]);
            return response('Invalid request signature', 400);
        }

        Log::info('Shopify OAuth HMAC verified, exchanging code for token', [
            'shop' => $shop
        ]);

        // Exchange code for access token
        $tokenResponse = Http::asForm()->post("https://{$shop}/admin/oauth/access_token", [
            'client_id' => config('services.shopify.key'),
            'client_secret' => config('services.shopify.secret'),
            'code' => $code,
            'expiring' => '1',
        ]);

        if (!$tokenResponse->successful()) {
            Log::error('Shopify token exchange failed', [
                'shop' => $shop,
                'status' => $tokenResponse->status(),
                'response' => $tokenResponse->body()
            ]);
            return response('Failed to get access token', 500);
        }

        $tokenData = $tokenResponse->json();
        if (empty($tokenData['refresh_token']) || empty($tokenData['expires_in']) || empty($tokenData['refresh_token_expires_in'])) {
            Log::error('Shopify OAuth response missing expiring offline token metadata', ['shop' => $shop]);
            return response('Shopify authorization failed: refresh metadata missing', 500);
        }
        $accessToken = $tokenData['access_token'];
        
        Log::info('Shopify access token obtained successfully', [
            'shop' => $shop,
            'has_token' => !empty($accessToken)
        ]);

        // Register mandatory webhooks dynamically (Option 1 - Best Practice)
        $this->registerShopifyWebhooks($shop, $accessToken);

        // Fetch shop details to get owner email and information
        $shopResponse = Http::withHeaders([
            'X-Shopify-Access-Token' => $accessToken,
        ])->get("https://{$shop}/admin/api/2025-01/shop.json");

        $shopData = $shopResponse->json()['shop'] ?? [];
        $shopOwnerEmail = $shopData['email'] ?? null;
        $shopOwnerName = $shopData['shop_owner'] ?? 'Store Owner';
        $shopName = $shopData['name'] ?? str_replace('.myshopify.com', '', $shop);
        $shopPhone = $shopData['phone'] ?? null;
        $shopDescription = $shopData['description'] ?? null;
        $shopDomain = $shopData['domain'] ?? $shop;
        $shopAddress = $shopData['address1'] ?? null;
        $shopCity = $shopData['city'] ?? null;
        $shopCountry = $shopData['country_name'] ?? null;
        
        Log::info('Shopify shop details fetched', [
            'shop' => $shop,
            'shop_name' => $shopName,
            'has_email' => !empty($shopOwnerEmail),
            'owner_name' => $shopOwnerName,
            'has_description' => !empty($shopDescription)
        ]);

        // Strategy: Check if an organization already exists for this specific Shopify shop
        $organization = null;
        $existingUser = null;
        
        // First, check if this exact shop already has an integration
        $existingIntegration = Integration::where('provider', 'shopify')
            ->where('shop', $shop)
            ->first();
        
        if ($existingIntegration) {
            // Shop already integrated - reuse the organization
            $organization = $existingIntegration->organization;
            
            if ($organization) {
                // Update organization with fresh Shopify data
                $orgDescription = $shopDescription ?: $organization->description;
                if ($shopAddress && $shopCity && $shopCountry && !str_contains($orgDescription, 'Location:')) {
                    $orgDescription .= " | Location: {$shopCity}, {$shopCountry}";
                }
                
                $organization->update([
                    'contact_email' => $shopOwnerEmail ?: $organization->contact_email,
                    'contact_phone' => $shopPhone ?: $organization->contact_phone,
                    'description' => $orgDescription,
                    'website' => "https://{$shopDomain}"
                ]);
                
                Log::info('Found existing organization for this Shopify shop - updated with fresh data', [
                    'org_id' => $organization->id,
                    'org_name' => $organization->name,
                    'shop' => $shop,
                    'integration_id' => $existingIntegration->id
                ]);
            }
        }
        
        // If no organization found for this shop, check by website URL
        if (!$organization) {
            $organization = Organization::where('website', "https://{$shop}")->first();
            
            if ($organization) {
                // Update organization with fresh Shopify data
                $orgDescription = $shopDescription ?: $organization->description;
                if ($shopAddress && $shopCity && $shopCountry && !str_contains($orgDescription, 'Location:')) {
                    $orgDescription .= " | Location: {$shopCity}, {$shopCountry}";
                }
                
                $organization->update([
                    'contact_email' => $shopOwnerEmail ?: $organization->contact_email,
                    'contact_phone' => $shopPhone ?: $organization->contact_phone,
                    'description' => $orgDescription,
                    'website' => "https://{$shopDomain}"
                ]);
                
                Log::info('Found existing organization by website URL - updated with fresh shop info', [
                    'org_id' => $organization->id,
                    'shop' => $shop
                ]);
            }
        }
        
        // Keep reference to existing user for later
        if ($shopOwnerEmail) {
            $existingUser = User::where('email', $shopOwnerEmail)->first();
            
            if ($existingUser) {
                Log::info('Found existing user for Shopify shop', [
                    'user_id' => $existingUser->id,
                    'email' => $shopOwnerEmail,
                    'shop' => $shop
                ]);
            }
        }
        
        // If still no organization, create a new one
        if (!$organization) {
            // Generate unique slug
            $baseSlug = Str::slug($shopName);
            $slug = $baseSlug;
            $counter = 2;
            
            while (Organization::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            
            // Build comprehensive description
            $orgDescription = $shopDescription ?: 'Shopify E-Commerce Store';
            if ($shopAddress && $shopCity && $shopCountry) {
                $orgDescription .= " | Location: {$shopCity}, {$shopCountry}";
            }
            
            $organization = Organization::create([
                'name' => $shopName, // Use shop name, not owner name
                'slug' => $slug,
                'website' => "https://{$shopDomain}",
                'contact_email' => $shopOwnerEmail,
                'contact_phone' => $shopPhone,
                'description' => $orgDescription,
                'token_balance' => 500000 // Initial 500K tokens for Shopify stores
            ]);
            
            Log::info('Created new organization for Shopify integration', [
                'org_id' => $organization->id,
                'org_name' => $organization->name,
                'org_slug' => $organization->slug,
                'shop' => $shop
            ]);
        }

        // Save integration (only provider-specific data)
        $integration = Integration::updateOrCreate(
            ['organization_id' => $organization->id, 'provider' => 'shopify'],
            [
                'shop' => $shop,
                'access_token' => $accessToken,
                'refresh_token' => $tokenData['refresh_token'],
                'access_token_expires_at' => now()->addSeconds((int) $tokenData['expires_in']),
                'refresh_token_expires_at' => now()->addSeconds((int) $tokenData['refresh_token_expires_in']),
                'settings' => [], // No widget settings here anymore
                'active' => true
            ]
        );

        Log::info('Shopify integration record saved', [
            'integration_id' => $integration->id,
            'org_id' => $organization->id,
            'shop' => $shop
        ]);

        // Ensure Shopify actions are auto-created (no manual setup needed)
        $this->ensureShopifyActions($organization, $integration);

        // Fetch theme colors from Shopify
        try {
            $shopifyService = new \App\Services\ShopifyApiService($integration);
            $themeColors = $shopifyService->getThemeColors();
            
            if ($themeColors) {
                Log::info('[SHOPIFY] Theme colors fetched successfully', [
                    'org_id' => $organization->id,
                    'colors' => $themeColors
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('[SHOPIFY] Failed to fetch theme colors during setup', [
                'error' => $e->getMessage(),
                'org_id' => $organization->id
            ]);
            $themeColors = null;
        }

        // Save widget settings to organization instead
        $organizationSettings = $organization->settings ?? [];
        $organizationSettings = array_merge($organizationSettings, [
            'widget_position' => 'bottom-right',
            'primary_color' => $themeColors['primary_color'] ?? '#007bff',
            'text_color' => $themeColors['text_color'] ?? '#333333',
            'welcome_message' => 'Hello! How can I help you today?',
            'widget_offset_x' => 20,
            'widget_offset_y' => 20
        ]);
        
        $organization->settings = $organizationSettings;
        $organization->save();

        Log::info('Organization widget settings saved', [
            'org_id' => $organization->id,
            'settings' => $organizationSettings
        ]);

        // Create or find user and associate with organization
        $user = null;
        $isNewUser = false;
        $generatedPassword = null;

        if ($shopOwnerEmail) {
            // Check if user already exists with this email
            $user = User::where('email', $shopOwnerEmail)->first();

            if (!$user) {
                // Generate strong random password
                $generatedPassword = Str::random(16);
                
                // Create new user
                $user = User::create([
                    'name' => $shopOwnerName,
                    'email' => $shopOwnerEmail,
                    'password' => Hash::make($generatedPassword),
                    'email_verified_at' => now(), // Auto-verify since from Shopify
                ]);
                
                // Give initial credits to new Shopify users (20,000 tokens for trial)
                $userCredit = \App\Models\UserCredit::getOrCreateForUser($user->id);
                $userCredit->addCredits(20000.00, 'Initial trial credits for Shopify app installation', [
                    'source' => 'shopify_install',
                    'shop' => $shop
                ]);
                
                $isNewUser = true;
                
                Log::info('Created new user for Shopify installation', [
                    'user_id' => $user->id,
                    'email' => $shopOwnerEmail,
                    'org_id' => $organization->id,
                    'initial_credits' => 20000.00
                ]);
            } else {
                Log::info('Found existing user for Shopify installation', [
                    'user_id' => $user->id,
                    'email' => $shopOwnerEmail,
                    'org_id' => $organization->id
                ]);
            }

            // Associate user with organization (if not already associated)
            if (!$organization->users()->where('user_id', $user->id)->exists()) {
                $organization->users()->attach($user->id);
                
                Log::info('Associated user with organization', [
                    'user_id' => $user->id,
                    'org_id' => $organization->id
                ]);
            }

            // Send welcome email if new user
            if ($isNewUser && $generatedPassword) {
                try {
                    Mail::to($user->email)->send(new ShopifyWelcomeEmail($user, $generatedPassword, $organization));
                    
                    Log::info('Welcome email sent to new Shopify user', [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'org_id' => $organization->id
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to send welcome email', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            // Auto-login the user for seamless experience
            Auth::login($user);
            
            // Regenerate session to ensure fresh data
            request()->session()->regenerate();
            
            // Reload user with organizations to ensure relationship is available
            $user->load('organizations');
            
            Log::info('User auto-logged in after Shopify installation', [
                'user_id' => $user->id,
                'org_id' => $organization->id,
                'organizations_count' => $user->organizations->count()
            ]);
        } else {
            Log::warning('No email found from Shopify shop data - user not created', [
                'shop' => $shop,
                'org_id' => $organization->id
            ]);
        }

        // NO LONGER AUTO-INJECT SCRIPT TAGS - Use theme app extensions instead
        // Merchants enable the widget through their theme editor
        Log::info('Shopify integration completed - merchant needs to enable widget in theme editor', [
            'shop' => $shop,
            'org_id' => $organization->id,
            'user_created' => $isNewUser,
            'user_logged_in' => $user !== null
        ]);

        // Redirect to onboarding instructions
        if ($user) {
            return redirect()->route('shopify.onboarding', ['shop' => $shop])
                ->with('success', 'Shopify app installed successfully!' . 
                    ($isNewUser ? ' Check your email for login credentials.' : ''));
        } else {
            // No user created (no email from Shopify) - redirect to manual setup
            return redirect()->route('shopify.complete-setup', [
                'org_id' => $organization->id,
                'shop' => $shop
            ])->with('warning', 'Please complete your account setup to manage your AI chat widget.');
        }
    }

    /**
     * DEPRECATED: Create Shopify ScriptTag
     * 
     * We no longer auto-inject script tags - violates Shopify requirements.
     * Merchants must enable the widget through theme app extensions in their theme editor.
     * 
     * @deprecated Replaced by theme app extensions
     */
    private function createShopifyScriptTag($shop, $accessToken, $orgId)
    {
        // INTENTIONALLY DISABLED - DO NOT USE
        // Shopify requires merchants to have control over theme modifications
        // Use theme app extensions instead
        
        Log::info('[DEPRECATED] createShopifyScriptTag called but disabled', [
            'shop' => $shop,
            'org_id' => $orgId,
            'message' => 'Script tag injection disabled per Shopify requirements'
        ]);
        
        return false; // Always return false - feature disabled
    }

    /**
     * Handle Shopify webhooks
     */
    public function shopifyWebhook(Request $request)
    {
        // Legacy endpoint: require the Shopify raw-body HMAC before any mutation.
        $signature = $request->header('X-Shopify-Hmac-Sha256');
        $secret = config('services.shopify.secret');
        if (!$signature || !$secret || !hash_equals(
            base64_encode(hash_hmac('sha256', $request->getContent(), $secret, true)),
            $signature
        )) {
            Log::warning('Rejected unauthenticated Shopify legacy webhook', [
                'topic' => $request->header('X-Shopify-Topic'),
                'shop' => $request->header('X-Shopify-Shop-Domain'),
            ]);
            return response('Unauthorized', 401);
        }

        $topic = $request->header('X-Shopify-Topic');
        $shop = $request->header('X-Shopify-Shop-Domain');
        
        Log::info('Shopify webhook received', [
            'topic' => $topic,
            'shop' => $shop
        ]);

        if ($topic === 'app/uninstalled') {
            // Find the integration and associated organization
            $integration = Integration::where('shop', $shop)
                ->where('provider', 'shopify')
                ->first();
                
            if ($integration) {
                $organization = $integration->organization;
                
                if ($organization) {
                    Log::info('Processing Shopify app uninstall - cleaning up data', [
                        'shop' => $shop,
                        'org_id' => $organization->id,
                        'org_slug' => $organization->slug
                    ]);

                    try {
                        // Delete Qdrant collection
                        $aiService = new \App\Services\AiAgentService();
                        $collectionName = str_replace('-', '_', $organization->slug);
                        $aiService->deleteCollection($collectionName);
                        Log::info('Deleted Qdrant collection for uninstalled Shopify app', [
                            'collection' => $collectionName
                        ]);
                    } catch (\Exception $e) {
                        Log::error('Failed to delete Qdrant collection during Shopify uninstall', [
                            'shop' => $shop,
                            'error' => $e->getMessage()
                        ]);
                    }

                    // Find and delete users associated ONLY with this organization
                    $users = $organization->users;
                    foreach ($users as $user) {
                        // Only delete user if they belong to just this organization
                        if ($user->organizations()->count() === 1) {
                            Log::info('Deleting user associated with uninstalled Shopify app', [
                                'user_id' => $user->id,
                                'email' => $user->email
                            ]);
                            $user->delete();
                        } else {
                            // Just detach from this organization
                            $organization->users()->detach($user->id);
                            Log::info('Detached user from organization (user has other orgs)', [
                                'user_id' => $user->id,
                                'email' => $user->email
                            ]);
                        }
                    }

                    // Delete related data
                    $organization->organizationData()->delete();
                    
                    // Delete chat sessions and their messages
                    foreach ($organization->chatSessions as $session) {
                        $session->messages()->delete();
                    }
                    $organization->chatSessions()->delete();
                    
                    // Delete chat conversations and their messages
                    foreach ($organization->chatConversations as $conversation) {
                        $conversation->messages()->delete();
                    }
                    $organization->chatConversations()->delete();
                    
                    $organization->tokenUsageLogs()->delete();
                    $organization->integrations()->delete();
                    
                    // Delete the organization itself
                    $organization->delete();
                    
                    Log::info('Successfully cleaned up organization for uninstalled Shopify app', [
                        'shop' => $shop,
                        'org_id' => $organization->id
                    ]);
                } else {
                    // Just delete the integration if no organization found
                    $integration->delete();
                    Log::warning('Shopify integration found but no organization - deleted integration only', [
                        'shop' => $shop
                    ]);
                }
            } else {
                Log::warning('Shopify uninstall webhook received but no integration found', [
                    'shop' => $shop
                ]);
            }
        }

        return response('ok', 200);
    }

    /**
     * Verify Shopify HMAC signature
     */
    private function verifyShopifyHmac(Request $request)
    {
        $hmac = $request->get('hmac');
        
        if (!$hmac) {
            return false;
        }

        // Get all parameters except hmac and signature
        $params = $request->except(['hmac', 'signature']);
        
        // Sort parameters alphabetically
        ksort($params);
        
        // Build query string
        $queryString = http_build_query($params);
        
        // Calculate HMAC
        $calculatedHmac = hash_hmac('sha256', $queryString, config('services.shopify.secret'));
        
        // Compare HMACs (constant time comparison to prevent timing attacks)
        return hash_equals($calculatedHmac, $hmac);
    }

    /**
     * Register mandatory Shopify webhooks dynamically after OAuth
     * This is the recommended approach (Option 1 - Best Practice)
     */
    /**
     * Register mandatory Shopify webhooks dynamically after OAuth
     * This is the recommended approach (Option 1 - Best Practice)
     * Checks for existing webhooks before creating to avoid duplicates
     */
    private function registerShopifyWebhooks($shop, $accessToken)
    {
        // NOTE: GDPR compliance webhooks (customers/data_request, customers/redact, shop/redact)
        // CANNOT be registered via Admin API - they return 404
        // These MUST be configured manually in Shopify Partner Dashboard under:
        // App Setup → Compliance webhooks
        
        Log::info('⚠️ REMINDER: Configure GDPR webhooks in Partner Dashboard', [
            'shop' => $shop,
            'required_gdpr_topics' => [
                'customers/data_request',
                'customers/redact', 
                'shop/redact'
            ],
            'endpoint_url' => config('app.url') . '/shopify/webhooks',
            'dashboard_url' => 'https://partners.shopify.com/',
            'instructions' => 'Go to Partner Dashboard → Apps → Your App → App Setup → Compliance webhooks'
        ]);

        // Only register webhooks that CAN be created via Admin API
        $webhooks = [
            [
                'topic' => 'app/uninstalled',
                'address' => config('app.url') . '/shopify/webhooks',
                'format' => 'json'
            ]
            // GDPR webhooks removed - must be configured in Partner Dashboard
        ];

        // First, get list of existing webhooks to avoid duplicates
        try {
            $existingResponse = Http::withHeaders([
                'X-Shopify-Access-Token' => $accessToken,
                'Content-Type' => 'application/json'
            ])->get("https://{$shop}/admin/api/2025-01/webhooks.json");

            $existingWebhooks = [];
            if ($existingResponse->successful()) {
                foreach ($existingResponse->json()['webhooks'] ?? [] as $existing) {
                    $key = ($existing['topic'] ?? '') . '|' . ($existing['address'] ?? '');
                    $existingWebhooks[$key] = $existing;
                }
                
                Log::info('Found existing Shopify webhooks', [
                    'shop' => $shop,
                    'count' => count($existingWebhooks)
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('Could not fetch existing webhooks, will attempt to create all', [
                'shop' => $shop,
                'error' => $e->getMessage()
            ]);
            $existingWebhooks = [];
        }

        // Register each webhook (skip if already exists)
        foreach ($webhooks as $webhook) {
            $key = $webhook['topic'] . '|' . $webhook['address'];
            
            // Skip if webhook already exists
            if (isset($existingWebhooks[$key])) {
                Log::info('Shopify webhook already exists, skipping', [
                    'shop' => $shop,
                    'topic' => $webhook['topic']
                ]);
                continue;
            }

            // Create the webhook
            try {
                $response = Http::withHeaders([
                    'X-Shopify-Access-Token' => $accessToken,
                    'Content-Type' => 'application/json',
                ])->post("https://{$shop}/admin/api/2025-01/webhooks.json", [
                    'webhook' => $webhook
                ]);

                if ($response->successful()) {
                    Log::info('Shopify webhook registered successfully', [
                        'shop' => $shop,
                        'topic' => $webhook['topic'],
                        'address' => $webhook['address'],
                        'webhook_id' => $response->json()['webhook']['id'] ?? 'unknown'
                    ]);
                } else {
                    Log::warning('Failed to register Shopify webhook', [
                        'shop' => $shop,
                        'topic' => $webhook['topic'],
                        'status' => $response->status(),
                        'response' => $response->body()
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Exception while registering Shopify webhook', [
                    'shop' => $shop,
                    'topic' => $webhook['topic'],
                    'error' => $e->getMessage()
                ]);
            }
        }

        Log::info('Completed Shopify webhook registration process', [
            'shop' => $shop,
            'api_webhooks_registered' => count($webhooks),
            'gdpr_webhooks_status' => 'Must be configured in Partner Dashboard manually'
        ]);
    }

    /**
     * Ensure default Shopify actions exist for the organization
     */
    private function ensureShopifyActions(Organization $organization, Integration $integration): void
    {
        if (!$integration->shop) {
            Log::warning('Skipping Shopify action setup: missing shop domain', [
                'org_id' => $organization->id,
                'integration_id' => $integration->id
            ]);
            return;
        }

        $baseUrl = rtrim(config('app.url'), '/');
        $shopDomain = $integration->shop;

        $actions = [
            [
                'name' => 'Shopify Product Search',
                'action_type' => 'search',
                'description' => 'Search Shopify products, prices, availability, and catalog items.',
                'aliases' => ['product search', 'catalog lookup', 'item search', 'find products'],
                'keywords' => ['product', 'products', 'item', 'items', 'catalog', 'price', 'pricing', 'cost', 'cheapest', 'cheap', 'lowest', 'buy', 'purchase', 'available', 'in stock', 'stock', 'inventory'],
                'source_type' => 'api',
                'source_config' => [
                    'method' => 'POST',
                    'url' => $baseUrl . '/api/shopify/query',
                    'headers' => [
                        'Accept' => 'application/json'
                    ],
                    'body' => [
                        'shop_domain' => $shopDomain,
                        'query' => '{query}',
                        'query_type' => 'products'
                    ],
                    'timeout' => 12
                ],
                'min_score_threshold' => 0.6,
                'cache_ttl' => 120,
                'is_active' => true
            ],
            [
                'name' => 'Shopify Order Tracking',
                'action_type' => 'status',
                'description' => 'Track orders and delivery status by order number or email.',
                'aliases' => ['order status', 'track order', 'delivery status', 'shipment tracking'],
                'keywords' => ['order', 'orders', 'tracking', 'track', 'shipment', 'delivery', 'where is my order', 'order status', 'order number'],
                'source_type' => 'api',
                'source_config' => [
                    'method' => 'POST',
                    'url' => $baseUrl . '/api/shopify/query',
                    'headers' => [
                        'Accept' => 'application/json'
                    ],
                    'body' => [
                        'shop_domain' => $shopDomain,
                        'query' => '{query}',
                        'query_type' => 'order'
                    ],
                    'timeout' => 12
                ],
                'min_score_threshold' => 0.6,
                'cache_ttl' => 60,
                'is_active' => true
            ],
            [
                'name' => 'Shopify Store Info',
                'action_type' => 'search',
                'description' => 'Get Shopify store contact, address, and business information.',
                'aliases' => ['store info', 'shop info', 'contact info', 'address info'],
                'keywords' => ['store info', 'shop info', 'contact', 'address', 'phone', 'email', 'location', 'about your store', 'about you', 'who are you'],
                'source_type' => 'api',
                'source_config' => [
                    'method' => 'POST',
                    'url' => $baseUrl . '/api/shopify/query',
                    'headers' => [
                        'Accept' => 'application/json'
                    ],
                    'body' => [
                        'shop_domain' => $shopDomain,
                        'query' => '{query}',
                        'query_type' => 'shop_info'
                    ],
                    'timeout' => 12
                ],
                'min_score_threshold' => 0.6,
                'cache_ttl' => 600,
                'is_active' => true
            ]
        ];

        $actionService = app(ActionService::class);
        $createdOrUpdated = 0;

        foreach ($actions as $actionData) {
            $action = OrganizationAction::updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'name' => $actionData['name']
                ],
                array_merge($actionData, [
                    'organization_id' => $organization->id,
                    'source_config' => $actionData['source_config'],
                    'aliases' => $actionData['aliases'],
                    'keywords' => $actionData['keywords']
                ])
            );

            $actionService->syncActionToVectorDB($action);
            $createdOrUpdated++;
        }

        Log::info('Shopify actions ensured for organization', [
            'org_id' => $organization->id,
            'shop' => $shopDomain,
            'actions_count' => $createdOrUpdated
        ]);
    }

    /**
     * Upgrade Shopify app scopes for existing installations
     */
    public function shopifyUpgradeScopes(Request $request)
    {
        $shop = $request->query('shop');
        
        if (!$shop) {
            return response()->json([
                'error' => 'Missing shop parameter',
                'usage' => 'Visit: /api/integrations/shopify/upgrade?shop=your-store.myshopify.com'
            ], 400);
        }

        $apiKey = config('services.shopify.key');
        
        if (!$apiKey) {
            return response()->json(['error' => 'Shopify API not configured'], 500);
        }

        // All scopes match the published app listing (read_customers: PCD Level 1+2 approved, ref #93967)
        $scopes = 'read_products,read_orders,read_customers,read_themes';
        $state = Str::random(24);
        $redirectUri = config('app.url') . '/api/integrations/shopify/oauth/callback';
        
        // Use standard authorize endpoint - Shopify handles upgrade automatically
        $upgradeUrl = "https://{$shop}/admin/oauth/authorize?" . http_build_query([
            'client_id' => $apiKey,
            'scope' => $scopes,
            'redirect_uri' => $redirectUri,
            'state' => $state
        ]);

        // Store state for verification
        session(['shopify_oauth_state' => $state, 'shopify_scope_upgrade' => true]);

        Log::info('Shopify scope upgrade initiated', [
            'shop' => $shop,
            'new_scopes' => $scopes,
            'method' => 'oauth_authorize'
        ]);

        // Redirect to Shopify's permission request page
        return redirect($upgradeUrl);
    }
}

