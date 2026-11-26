<?php

namespace App\Providers;

use App\Domain\Billing\Gateways\BkashGateway;
use App\Domain\Billing\Gateways\GatewayInterface;
use App\Domain\Billing\Gateways\SslcommerzGateway;
use App\Domain\Billing\Gateways\StripeGateway;
use App\Domain\Billing\Services\BillingService;
use App\Domain\Billing\Services\GatewayManager;
use App\Domain\Content\Repositories\Eloquent\CollectionRepository;
use App\Domain\Content\Repositories\Eloquent\EntryRepository;
use App\Domain\Content\Repositories\Interfaces\CollectionRepositoryInterface;
use App\Domain\Content\Repositories\Interfaces\EntryRepositoryInterface;
use App\Domain\Content\Services\FieldTypeRegistry;
use App\Domain\Content\Services\FieldTypeRenderer;
use Illuminate\Support\ServiceProvider;

class CmsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     * Helpers MUST be loaded in register() not boot() so they are
     * available before other providers' boot() methods run.
     */
    public function register(): void
    {
        // Register helper functions (tenant_has_feature, current_domain, etc.)
        // Must be loaded BEFORE V4ServiceProvider::boot() which calls tenant_has_feature()
        require_once app_path('Support/Helpers/helpers.php');

        // --- Content repositories ---
        $this->app->bind(EntryRepositoryInterface::class, EntryRepository::class);
        $this->app->bind(CollectionRepositoryInterface::class, CollectionRepository::class);

        // --- Content services ---
        $this->app->singleton(FieldTypeRegistry::class);
        $this->app->singleton(FieldTypeRenderer::class);

        // --- Billing gateways ---
        $this->app->singleton(GatewayManager::class);
        $this->app->bind(GatewayInterface::class, StripeGateway::class);
        $this->app->bind(StripeGateway::class);
        $this->app->bind(SslcommerzGateway::class);
        $this->app->bind(BkashGateway::class);
        $this->app->singleton(BillingService::class);
    }

    public function boot(): void
    {
        //
    }
}
