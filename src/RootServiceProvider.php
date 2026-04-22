<?php

namespace Init\PhotonProfiles;

use Illuminate\Support\Facades\Route;
use Init\PhotonProfiles\Services\WebsiteProfileManager;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class RootServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('photon-profiles')
            ->hasConfigFile()
            ->hasMigration('create_photon_profiles_table')
            ->hasMigration('create_photon_profile_branches_table')
            ->hasMigration('create_photon_profile_revisions_table')
            ->hasMigration('create_photon_profile_activations_table')
            ->hasMigration('create_photon_profile_audits_table');
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(WebsiteProfileManager::class);
    }

    public function packageBooted(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        Route::prefix((string) config('photon-profiles.route_prefix', 'api/photon-profiles/v1'))
            ->middleware((array) config('photon-profiles.middleware', ['api']))
            ->group(__DIR__ . '/../routes/api.php');
    }
}
