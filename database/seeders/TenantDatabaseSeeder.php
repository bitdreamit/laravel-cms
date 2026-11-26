<?php

namespace Database\Seeders;

use App\Models\Central\Tenant;
use Illuminate\Database\Seeder;
use Stancl\Tenancy\Tenancy;

class TenantDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            // Use initialize() + callback instead of non-existent run() method
            $tenancy = app(Tenancy::class);
            $tenancy->initialize($tenant);

            $this->command->info("Seeding tenant: {$tenant->name}");

            $this->call([
                \Database\Seeders\Tenant\RolePermissionSeeder::class,
                \Database\Seeders\Tenant\BlueprintSeeder::class,
                \Database\Seeders\Tenant\TaxonomySeeder::class,
                \Database\Seeders\Tenant\NavigationSeeder::class,
                \Database\Seeders\Tenant\FormSeeder::class,
                \Database\Seeders\Tenant\GlobalSeeder::class,
                \Database\Seeders\Tenant\AssetContainerSeeder::class,
            ]);

            // Create sites (locales) per tenant
            \App\Models\Tenant\Site::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'tenant_id' => tenant('id'),
                'name' => 'Default',
                'handle' => 'default',
                'locale' => 'en',
                'is_default' => true,
            ]);

            // For Multilingual Co., create additional locale sites
            if ($tenant->slug === 'multilingual') {
                \App\Models\Tenant\Site::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'tenant_id' => tenant('id'),
                    'name' => 'French',
                    'handle' => 'fr',
                    'locale' => 'fr-FR',
                    'is_default' => false,
                ]);

                \App\Models\Tenant\Site::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'tenant_id' => tenant('id'),
                    'name' => 'German',
                    'handle' => 'de',
                    'locale' => 'de-DE',
                    'is_default' => false,
                ]);

                \App\Models\Tenant\Site::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'tenant_id' => tenant('id'),
                    'name' => 'Bengali',
                    'handle' => 'bn',
                    'locale' => 'bn-BD',
                    'is_default' => false,
                ]);
            }

            // Create a sample collection
            $collectionHandle = match ($tenant->slug) {
                'shopland' => 'products',
                'advmedi' => 'services',
                'multilingual' => 'articles',
                'enterprisecorp' => 'pages',
                default => 'blog',
            };

            $collection = \App\Models\Tenant\Collection::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'tenant_id' => tenant('id'),
                'name' => ucfirst($collectionHandle),
                'handle' => $collectionHandle,
                'route_pattern' => '/{slug}',
                'template' => 'default',
                'structure_mode' => 'flat',
                'default_status' => 'draft',
                'is_searchable' => true,
            ]);

            // Create sample entries
            for ($i = 1; $i <= 5; $i++) {
                \App\Models\Tenant\Entry::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'tenant_id' => tenant('id'),
                    'collection_id' => $collection->id,
                    'title' => "Sample Entry {$i} for {$tenant->name}",
                    'slug' => "sample-{$i}-" . \Illuminate\Support\Str::slug($tenant->slug),
                    'status' => 'published',
                    'data' => [
                        'body' => "This is sample content for entry {$i} of {$tenant->name}. " .
                                  "It demonstrates the V4 multi-tenant CMS capabilities with full content management.",
                    ],
                    'published_at' => now()->subDays($i),
                ]);
            }

            // Create additional collections matching the tenant's domain
            // default_collection_handle values (V4 subdomain-to-collection routing)
            $extraHandles = match ($tenant->slug) {
                'advmedi' => ['products', 'blog'],  // shop.advmedi.test, blog.advmedi.test
                'bitdreamit' => ['news'],
                default => [],
            };

            foreach ($extraHandles as $handle) {
                $extraCollection = \App\Models\Tenant\Collection::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'tenant_id' => tenant('id'),
                    'name' => ucfirst($handle),
                    'handle' => $handle,
                    'route_pattern' => '/{slug}',
                    'template' => 'default',
                    'structure_mode' => 'flat',
                    'default_status' => 'draft',
                    'is_searchable' => true,
                ]);

                \App\Models\Tenant\Entry::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'tenant_id' => tenant('id'),
                    'collection_id' => $extraCollection->id,
                    'title' => "Welcome to " . ucfirst($handle) . " — {$tenant->name}",
                    'slug' => "welcome-" . $handle,
                    'status' => 'published',
                    'data' => [
                        'body' => "Sample {$handle} entry for {$tenant->name} (subdomain routing demo).",
                    ],
                    'published_at' => now(),
                ]);
            }

            // End tenancy for this tenant before moving to the next
            $tenancy->end();
        }
    }
}
