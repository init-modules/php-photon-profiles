<?php

namespace Init\PhotonProfiles\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Init\PhotonProfiles\Data\WebsiteProfileWorkspace;
use Init\PhotonProfiles\Http\Support\InteractsWithWebsiteProfileHttp;
use Init\PhotonProfiles\Services\WebsiteProfileManager;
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
