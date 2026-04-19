<?php

namespace Init\WebsiteBuilderProfiles\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileWorkspace;
use Init\WebsiteBuilderProfiles\Http\Support\InteractsWithWebsiteProfileHttp;
use Init\WebsiteBuilderProfiles\Services\WebsiteProfileManager;
use Throwable;

class ActivateWebsiteProfileController extends Controller
{
    use InteractsWithWebsiteProfileHttp;

    public function __invoke(
        Request $request,
        string $profile,
        WebsiteProfileManager $profiles,
    ): JsonResponse {
        try {
            $projection = $profiles->activateProfile($profile, $this->resolveActor($request));
            $activeWorkspace = $profiles->activeWorkspace($profile);

            return response()->json([
                'projection' => $projection,
                'workspace' => $profiles->workspaceDashboard(
                    WebsiteProfileWorkspace::fromArray($activeWorkspace),
                ),
            ]);
        } catch (Throwable $exception) {
            $this->handleProfileHttpException($exception);
        }
    }
}
