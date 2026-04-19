<?php

namespace Init\WebsiteBuilderProfiles\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileWorkspace;
use Init\WebsiteBuilderProfiles\Http\Support\InteractsWithWebsiteProfileHttp;
use Init\WebsiteBuilderProfiles\Services\WebsiteProfileManager;
use Throwable;

class CreateWebsiteProfileBranchController extends Controller
{
    use InteractsWithWebsiteProfileHttp;

    public function __invoke(
        Request $request,
        string $profile,
        WebsiteProfileManager $profiles,
    ): JsonResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fromRevisionId' => ['nullable', 'string'],
        ]);

        try {
            $branch = $profiles->createBranch(
                $profile,
                $validated['name'],
                is_string($validated['fromRevisionId'] ?? null)
                    ? $validated['fromRevisionId']
                    : null,
                $this->resolveActor($request),
            );

            return response()->json([
                'branch' => $branch,
                'workspace' => $profiles->workspaceDashboard(
                    new WebsiteProfileWorkspace($profile, $branch['name']),
                ),
            ], 201);
        } catch (Throwable $exception) {
            $this->handleProfileHttpException($exception);
        }
    }
}
