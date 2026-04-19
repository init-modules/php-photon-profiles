<?php

namespace Init\WebsiteBuilderProfiles\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileWorkspace;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileSource;
use Init\WebsiteBuilderProfiles\Http\Support\InteractsWithWebsiteProfileHttp;
use Init\WebsiteBuilderProfiles\Services\WebsiteProfileManager;
use Throwable;

class CreateWebsiteProfileController extends Controller
{
    use InteractsWithWebsiteProfileHttp;

    public function __invoke(
        Request $request,
        WebsiteProfileManager $profiles,
    ): JsonResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'key' => ['nullable', 'string', 'max:255'],
            'activate' => ['nullable', 'boolean'],
            'tree' => ['nullable', 'array'],
            'source' => ['required', 'array'],
            'source.type' => ['required', 'in:blank,preset,template,clone-profile'],
            'source.sourceId' => ['nullable', 'string'],
            'source.sourceRevisionId' => ['nullable', 'string'],
        ]);

        try {
            $created = $profiles->createProfile(
                name: $validated['name'],
                source: WebsiteProfileSource::fromArray($validated['source']),
                actor: $this->resolveActor($request),
                tree: is_array($validated['tree'] ?? null) ? $validated['tree'] : [],
                key: is_string($validated['key'] ?? null) ? $validated['key'] : null,
                activate: (bool) ($validated['activate'] ?? false),
            );

            return response()->json([
                ...$created,
                'workspace' => $profiles->workspaceDashboard(
                    new WebsiteProfileWorkspace(
                        profileId: (string) $created['profile']['id'],
                        branch: (string) $created['branch']['name'],
                    ),
                ),
            ], 201);
        } catch (Throwable $exception) {
            $this->handleProfileHttpException($exception);
        }
    }
}
