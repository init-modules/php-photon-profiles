<?php

namespace Init\WebsiteBuilderProfiles\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Init\WebsiteBuilderProfiles\Http\Support\InteractsWithWebsiteProfileHttp;
use Init\WebsiteBuilderProfiles\Services\WebsiteProfileManager;
use Throwable;

class PreviewWebsiteProfileMergeController extends Controller
{
    use InteractsWithWebsiteProfileHttp;

    public function __invoke(
        Request $request,
        string $profile,
        WebsiteProfileManager $profiles,
    ): JsonResponse {
        $validated = $request->validate([
            'sourceBranch' => ['required', 'string'],
            'targetBranch' => ['required', 'string'],
            'strategy' => ['nullable', 'in:take_source_branch,take_newest_change,manual'],
            'manualResolutions' => ['nullable', 'array'],
        ]);

        try {
            return response()->json([
                'preview' => $profiles->previewMerge(
                    profileId: $profile,
                    sourceBranch: $validated['sourceBranch'],
                    targetBranch: $validated['targetBranch'],
                    strategy: (string) ($validated['strategy'] ?? 'manual'),
                    manualResolutions: is_array($validated['manualResolutions'] ?? null)
                        ? $validated['manualResolutions']
                        : [],
                ),
            ]);
        } catch (Throwable $exception) {
            $this->handleProfileHttpException($exception);
        }
    }
}
