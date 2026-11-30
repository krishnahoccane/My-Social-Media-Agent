<?php

namespace App\Providers;

use App\Models\AiConversation;
use App\Models\AiTask;
use App\Models\Brand;
use App\Models\ContentStudioProject;
use App\Models\GoogleDriveConnection;
use App\Models\Organization;
use App\Models\SocialAccount;
use App\Policies\AiConversationPolicy;
use App\Policies\AiTaskPolicy;
use App\Policies\BrandPolicy;
use App\Policies\ContentStudioProjectPolicy;
use App\Policies\GoogleDriveConnectionPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\SocialAccountPolicy;
use App\Services\AI\Contracts\AIProviderInterface;
use App\Services\AI\Gemini\GeminiProvider;
use App\Services\Context\TenantContext;
use App\Services\GoogleDrive\GoogleApiDriveGateway;
use App\Services\GoogleDrive\GoogleDriveGatewayInterface;
use App\Services\Research\Contracts\ResearchProviderInterface;
use App\Services\Research\Contracts\SearchProviderInterface;
use App\Services\Research\Providers\GeminiResearchProvider;
use App\Services\Research\Providers\GroundedSearchProvider;
use App\Services\Studio\Contracts\ImageGenerationProviderInterface;
use App\Services\Studio\Providers\GeminiImageGenerationProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! $this->app->runningUnitTests()) {
            $installed = file_exists(storage_path('app/installed.lock'));
            $redisUnavailable = config('database.redis.client', 'phpredis') === 'phpredis' && ! extension_loaded('redis');

            if (! $installed) {
                config([
                    'session.driver' => 'file',
                    'cache.default' => 'file',
                ]);
            } elseif ($redisUnavailable) {
                if (config('session.driver') === 'redis') {
                    config(['session.driver' => 'database']);
                }
                if (config('cache.default') === 'redis') {
                    config(['cache.default' => 'database']);
                }
                if (config('queue.default') === 'redis') {
                    config(['queue.default' => 'database']);
                }
            }
        }

        $this->app->bind(GoogleDriveGatewayInterface::class, GoogleApiDriveGateway::class);
        $this->app->bind(AIProviderInterface::class, GeminiProvider::class);
        $this->app->bind(SearchProviderInterface::class, GroundedSearchProvider::class);
        $this->app->bind(ResearchProviderInterface::class, GeminiResearchProvider::class);
        $this->app->bind(ImageGenerationProviderInterface::class, GeminiImageGenerationProvider::class);
        $this->app->bind(\App\Services\Approval\Contracts\WhatsAppChannelInterface::class, \App\Services\Approval\NullWhatsAppChannel::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(Brand::class, BrandPolicy::class);
        Gate::policy(GoogleDriveConnection::class, GoogleDriveConnectionPolicy::class);
        Gate::policy(SocialAccount::class, SocialAccountPolicy::class);
        Gate::policy(AiConversation::class, AiConversationPolicy::class);
        Gate::policy(AiTask::class, AiTaskPolicy::class);
        Gate::policy(ContentStudioProject::class, ContentStudioProjectPolicy::class);
        Gate::policy(\App\Models\ApprovalSubmission::class, \App\Policies\ApprovalSubmissionPolicy::class);
        Gate::policy(\App\Models\ApprovalWorkflow::class, \App\Policies\ApprovalWorkflowPolicy::class);
        Gate::policy(\App\Models\SocialPublishingJob::class, \App\Policies\SocialPublishingJobPolicy::class);
        Gate::policy(\App\Models\SocialAnalyticsReport::class, \App\Policies\SocialAnalyticsReportPolicy::class);

        // Explicit Livewire aliases so Linux case-sensitive filesystems resolve ai.* -> App\Livewire\AI\*
        \Livewire\Livewire::component('ai.marketing-chat', \App\Livewire\AI\MarketingChat::class);
        \Livewire\Livewire::component('ai.brand-memories-manager', \App\Livewire\AI\BrandMemoriesManager::class);
        \Livewire\Livewire::component('ai.ai-tasks-manager', \App\Livewire\AI\AiTasksManager::class);

        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            if (! $user) {
                return;
            }

            $tenantContext = app(TenantContext::class);
            $currentOrg = $tenantContext->currentOrganization($user);
            $currentBrand = $tenantContext->currentBrand($user);

            $view->with([
                'navOrganizations' => $user->organizations()->wherePivot('is_active', true)->orderBy('name')->get(),
                'navCurrentOrganization' => $currentOrg,
                'navBrands' => $currentOrg ? $currentOrg->brands()->orderBy('name')->get() : collect(),
                'navCurrentBrand' => $currentBrand,
            ]);
        });
    }
}
