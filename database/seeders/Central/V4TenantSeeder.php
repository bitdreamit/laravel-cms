<?php

namespace Database\Seeders\Central;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use App\Models\Central\Theme;
use App\Models\Central\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class V4TenantSeeder extends Seeder
{
    public function run(): void
    {
        // Get the enterprise plan for V4 demo tenants
        $enterprisePlan = \App\Models\Central\BillingPlan::where('slug', 'multi-domain-enterprise')->first();
        $proPlan = \App\Models\Central\BillingPlan::where('slug', 'multi-domain-pro')->first();

        // ============================================
        // V3 Test Tenants (AdvMedi, BitDreamIT)
        // ============================================

        $advmedi = Tenant::updateOrCreate(['slug' => 'advmedi'], ['name' => 'AdvMedi',
            'plan_id' => $proPlan?->id,
            'status' => 'active',
            'features' => ['multi_domain', 'workflow_engine', 'ai_rag', 'personalization'],]);

        Domain::updateOrCreate(['domain' => 'advmedi.test'], ['tenant_id' => $advmedi->id,
            'is_primary' => true,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        Domain::updateOrCreate(['domain' => 'shop.advmedi.test'], ['tenant_id' => $advmedi->id,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',
            'default_collection_handle' => 'products',]);

        Domain::updateOrCreate(['domain' => 'blog.advmedi.test'], ['tenant_id' => $advmedi->id,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',
            'default_collection_handle' => 'blog',]);

        $bitdream = Tenant::updateOrCreate(['slug' => 'bitdreamit'], ['name' => 'BitDreamIT',
            'plan_id' => $proPlan?->id,
            'status' => 'active',
            'features' => ['multi_domain'],]);

        Domain::updateOrCreate(['domain' => 'bitdreamit.test'], ['tenant_id' => $bitdream->id,
            'is_primary' => true,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        // ============================================
        // V4 Test Tenant: Shopland (Connector demo)
        // ============================================

        $shopland = Tenant::updateOrCreate(['slug' => 'shopland'], ['name' => 'Shopland',
            'plan_id' => $proPlan?->id,
            'status' => 'active',
            'features' => ['connector', 'multi_domain'],]);

        Domain::updateOrCreate(['domain' => 'shopland.test'], ['tenant_id' => $shopland->id,
            'is_primary' => true,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        // ============================================
        // V4 Test Tenant: EnterpriseCorp (SAML + SCIM + Audit)
        // ============================================

        $enterprise = Tenant::updateOrCreate(['slug' => 'enterprisecorp'], ['name' => 'EnterpriseCorp',
            'plan_id' => $enterprisePlan?->id,
            'status' => 'active',
            'features' => ['saml_sso', 'scim_provisioning', 'audit_streaming', 'workflow_engine'],]);

        Domain::updateOrCreate(['domain' => 'enterprise.test'], ['tenant_id' => $enterprise->id,
            'is_primary' => true,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        // ============================================
        // V4 Test Tenant: Multilingual Co. (Wildcard + Per-Domain Locale)
        // ============================================

        $multilingual = Tenant::updateOrCreate(['slug' => 'multilingual'], ['name' => 'Multilingual Co.',
            'plan_id' => $enterprisePlan?->id,
            'status' => 'active',
            'features' => ['multi_domain', 'ai_rag', 'personalization'],]);

        Domain::updateOrCreate(['domain' => 'multilingual.fr'], ['tenant_id' => $multilingual->id,
            'is_primary' => true,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        Domain::updateOrCreate(['domain' => 'multilingual.de'], ['tenant_id' => $multilingual->id,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        Domain::updateOrCreate(['domain' => 'multilingual.bn'], ['tenant_id' => $multilingual->id,
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        // Wildcard domain
        Domain::updateOrCreate(['domain' => '*.multilingual.test'], ['tenant_id' => $multilingual->id,
            'is_wildcard' => true,
            'wildcard_parent' => 'multilingual.test',
            'ssl_status' => 'active',
            'dns_verification_status' => 'verified',
            'dns_verified_at' => now(),
            'status' => 'active',]);

        // ============================================
        // Foundation Theme (default for all tenants)
        // ============================================

        $foundation = Theme::updateOrCreate(['name' => 'Foundation'], ['slug' => 'foundation',
            'version' => '1.0.0',
            'description' => 'Clean, modern starter theme for CMS Platform V4',
            'author' => 'Platform Team',
            'type' => 'system',
            'path' => 'themes/foundation',
            'is_active' => true,
            'settings_schema' => [
                'branding' => [
                    'type' => 'section',
                    'title' => 'Branding',
                    'settings' => [
                        'brand_color' => ['type' => 'color', 'label' => 'Primary Color', 'default' => '#2563eb'],
                    ],
                ],
            ],
            'supported_features' => ['mega_menu', 'hero_slider', 'blog', 'contact_form'],
            'tags' => ['corporate', 'minimal', 'responsive'],
            'installed_count' => 5,]);

        // Assign foundation theme to all tenants
        Tenant::query()->update(['current_theme_id' => $foundation->id]);

        // ============================================
        // Platform Super Admin User
        // ============================================

        User::updateOrCreate(['email' => 'admin@platform.test'], ['name' => 'Platform Admin',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'is_platform_super_admin' => true,
            'is_active' => true,]);

        // Tenant admin users
        foreach ([$advmedi, $bitdream, $shopland, $enterprise, $multilingual] as $tenant) {
            $user = User::updateOrCreate(['email' => 'admin@' . $tenant->slug . '.test'], ['name' => $tenant->name . ' Admin',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'is_active' => true,]);

            \DB::table('tenant_users')->updateOrInsert(
                ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                ['id' => (string) Str::uuid(), 'role' => 'owner', 'joined_at' => now()]
            );
        }
    }
}
