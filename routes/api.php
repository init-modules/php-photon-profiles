<?php

use Illuminate\Support\Facades\Route;
use Init\PhotonProfiles\Http\Controllers\ActivateWebsiteProfileController;
use Init\PhotonProfiles\Http\Controllers\ApplyWebsiteProfileMergeController;
use Init\PhotonProfiles\Http\Controllers\CreateWebsiteProfileBranchController;
use Init\PhotonProfiles\Http\Controllers\CreateWebsiteProfileController;
use Init\PhotonProfiles\Http\Controllers\PreviewWebsiteProfileMergeController;
use Init\PhotonProfiles\Http\Controllers\ResolveWebsiteProfileWorkspaceController;
use Init\PhotonProfiles\Http\Controllers\UpdateWebsiteProfileMainLockController;

Route::middleware((array) config('photon-profiles.manage_middleware', ['auth:sanctum']))
    ->group(function (): void {
        Route::get('/workspace', ResolveWebsiteProfileWorkspaceController::class);
        Route::post('/profiles', CreateWebsiteProfileController::class);
        Route::post('/profiles/{profile}/activate', ActivateWebsiteProfileController::class);
        Route::put('/profiles/{profile}/main-lock', UpdateWebsiteProfileMainLockController::class);
        Route::post('/profiles/{profile}/branches', CreateWebsiteProfileBranchController::class);
        Route::post('/profiles/{profile}/merge-preview', PreviewWebsiteProfileMergeController::class);
        Route::post('/profiles/{profile}/merge', ApplyWebsiteProfileMergeController::class);
    });
