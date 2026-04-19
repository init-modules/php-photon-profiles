<?php

namespace Init\WebsiteBuilderProfiles\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileWorkspace;
use Init\WebsiteBuilderProfiles\Http\Support\InteractsWithWebsiteProfileHttp;
use Init\WebsiteBuilderProfiles\Services\WebsiteProfileManager;
use Throwable;

class UpdateWebsiteProfileMainLockController extends Controller
{
    use InteractsWithWebsiteProfileHttp;

    public function __invoke(
        Request $request,
        string $profile,
        WebsiteProfileManager $profiles,
    ): JsonResponse {
        $validated = $request->validate([
            'locked' => ['required', 'boolean'],
        ]);

        try {
            $branch = $profiles->lockMainBranch(
                $profile,
                (bool) $validated['locked'],
                $this->resolveActor($request),
            );

            return response()->json([
                'branch' => $branch,
                'workspace' => $profiles->workspaceDashboard(
                    new WebsiteProfileWorkspace($profile, 'main'),
                ),
            ]);
        } catch (Throwable $exception) {
            $this->handleProfileHttpException($exception);
        }
    }
}
