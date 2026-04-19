<?php

namespace Init\WebsiteBuilderProfiles;

use Illuminate\Support\Facades\Route;
use Init\WebsiteBuilderProfiles\Services\WebsiteProfileManager;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class RootServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('website-builder-profiles')
            ->hasConfigFile()
            ->hasMigration('create_website_builder_profiles_table')
            ->hasMigration('create_website_builder_profile_branches_table')
            ->hasMigration('create_website_builder_profile_revisions_table')
            ->hasMigration('create_website_builder_profile_activations_table')
            ->hasMigration('create_website_builder_profile_audits_table');
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(WebsiteProfileManager::class);
    }

    public function packageBooted(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        Route::prefix((string) config('website-builder-profiles.route_prefix', 'api/website-builder-profiles/v1'))
            ->middleware((array) config('website-builder-profiles.middleware', ['api']))
            ->group(__DIR__ . '/../routes/api.php');
    }
}
