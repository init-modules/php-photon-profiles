<?php

namespace Init\WebsiteBuilderProfiles\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileWorkspace;
use Init\WebsiteBuilderProfiles\Http\Support\InteractsWithWebsiteProfileHttp;
use Init\WebsiteBuilderProfiles\Services\WebsiteProfileManager;
use Throwable;

class ResolveWebsiteProfileWorkspaceController extends Controller
{
    use InteractsWithWebsiteProfileHttp;

    public function __invoke(
        Request $request,
        WebsiteProfileManager $profiles,
    ): JsonResponse {
        $validated = $request->validate([
            'profileId' => ['nullable', 'string'],
            'branch' => ['nullable', 'string'],
            'revisionId' => ['nullable', 'string'],
            'readonly' => ['nullable', 'boolean'],
        ]);

        $workspace = is_string($validated['profileId'] ?? null)
            ? WebsiteProfileWorkspace::fromArray($validated)
            : null;

        try {
            return response()->json(
                $profiles->workspaceDashboard($workspace),
            );
        } catch (Throwable $exception) {
            $this->handleProfileHttpException($exception);
        }
    }
}
