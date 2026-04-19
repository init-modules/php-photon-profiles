<?php

namespace Init\WebsiteBuilderProfiles\Http\Support;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Init\WebsiteBuilderProfiles\Exceptions\LockedProfileBranchException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileBranchAlreadyExistsException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileBranchDirectWritesForbiddenException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileBranchHeadMismatchException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileRevisionReadonlyException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileWorkspaceNotFoundException;
use InvalidArgumentException;
use Throwable;

trait InteractsWithWebsiteProfileHttp
{
    /**
     * @return array<string, mixed>
     */
    protected function resolveActor(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [
                'id' => 'website-builder-system',
                'type' => 'system',
                'label' => 'Website Builder',
            ];
        }

        $identifier = method_exists($user, 'getAuthIdentifier')
            ? $user->getAuthIdentifier()
            : null;
        $label = method_exists($user, 'getAttribute')
            ? ($user->getAttribute('name') ?? $user->getAttribute('email'))
            : null;
        $email = method_exists($user, 'getAttribute')
            ? $user->getAttribute('email')
            : null;

        return [
            'id' => is_scalar($identifier) ? (string) $identifier : 'user',
            'type' => 'user',
            'label' => is_string($label) && trim($label) !== '' ? trim($label) : 'User',
            'email' => is_string($email) && trim($email) !== '' ? trim($email) : null,
        ];
    }

    protected function handleProfileHttpException(Throwable $exception): never
    {
        if (
            $exception instanceof ProfileWorkspaceNotFoundException
            || $exception instanceof ModelNotFoundException
        ) {
            abort(404, $exception->getMessage());
        }

        if (
            $exception instanceof ProfileBranchAlreadyExistsException
            || $exception instanceof ProfileBranchHeadMismatchException
            || $exception instanceof LockedProfileBranchException
            || $exception instanceof ProfileBranchDirectWritesForbiddenException
            || $exception instanceof ProfileRevisionReadonlyException
        ) {
            abort(409, $exception->getMessage());
        }

        if ($exception instanceof InvalidArgumentException) {
            abort(422, $exception->getMessage());
        }

        throw $exception;
    }
}
