<?php

use Illuminate\Support\Facades\Route;
use Init\WebsiteBuilderProfiles\Http\Controllers\ActivateWebsiteProfileController;
use Init\WebsiteBuilderProfiles\Http\Controllers\ApplyWebsiteProfileMergeController;
use Init\WebsiteBuilderProfiles\Http\Controllers\CreateWebsiteProfileBranchController;
use Init\WebsiteBuilderProfiles\Http\Controllers\CreateWebsiteProfileController;
use Init\WebsiteBuilderProfiles\Http\Controllers\PreviewWebsiteProfileMergeController;
use Init\WebsiteBuilderProfiles\Http\Controllers\ResolveWebsiteProfileWorkspaceController;
use Init\WebsiteBuilderProfiles\Http\Controllers\UpdateWebsiteProfileMainLockController;

Route::middleware((array) config('website-builder-profiles.manage_middleware', ['auth:sanctum']))
    ->group(function (): void {
        Route::get('/workspace', ResolveWebsiteProfileWorkspaceController::class);
        Route::post('/profiles', CreateWebsiteProfileController::class);
        Route::post('/profiles/{profile}/activate', ActivateWebsiteProfileController::class);
        Route::put('/profiles/{profile}/main-lock', UpdateWebsiteProfileMainLockController::class);
        Route::post('/profiles/{profile}/branches', CreateWebsiteProfileBranchController::class);
        Route::post('/profiles/{profile}/merge-preview', PreviewWebsiteProfileMergeController::class);
        Route::post('/profiles/{profile}/merge', ApplyWebsiteProfileMergeController::class);
    });
