<?php

namespace Init\WebsiteBuilderProfiles\Services;

use Illuminate\Support\Facades\DB;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileSource;
use Init\WebsiteBuilderProfiles\Data\WebsiteProfileWorkspace;
use Init\WebsiteBuilderProfiles\Exceptions\LockedProfileBranchException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileBranchAlreadyExistsException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileBranchHeadMismatchException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileRevisionReadonlyException;
use Init\WebsiteBuilderProfiles\Exceptions\ProfileWorkspaceNotFoundException;
use Init\WebsiteBuilderProfiles\Models\WebsiteProfile;
use Init\WebsiteBuilderProfiles\Models\WebsiteProfileActivation;
use Init\WebsiteBuilderProfiles\Models\WebsiteProfileBranch;
use Init\WebsiteBuilderProfiles\Models\WebsiteProfileRevision;
use Init\WebsiteBuilderProfiles\Support\WebsiteProfileTree;

class WebsiteProfileManager
{
    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $tree
     * @return array<string, mixed>
     */
    public function createProfile(
        string $name,
        WebsiteProfileSource $source,
        array $actor = [],
        array $tree = [],
        ?string $key = null,
        bool $activate = false,
    ): array {
        return DB::transaction(function () use ($name, $source, $actor, $tree, $key, $activate): array {
            $profile = WebsiteProfile::query()->create([
                'key' => $key,
                'name' => $name,
                'status' => $activate ? 'active' : 'draft',
                'active_branch' => 'main',
                'main_branch_locked' => false,
                'source' => $source->toArray(),
            ]);

            $revision = $this->createRevision(
                profileId: (string) $profile->getKey(),
                branchName: 'main',
                tree: $tree,
                actor: $actor,
                message: 'Initial profile revision',
                parents: [],
                changeSummary: ['created' => true],
            );

            $branch = WebsiteProfileBranch::query()->create([
                'profile_id' => (string) $profile->getKey(),
                'name' => 'main',
                'head_revision_id' => (string) $revision->getKey(),
                'created_from_revision_id' => (string) $revision->getKey(),
                'is_main' => true,
                'is_locked' => false,
                'direct_write_policy' => 'allow',
                'created_by' => $this->actor($actor),
            ]);

            if ($activate) {
                $this->activateProfile((string) $profile->getKey(), $actor);
                $profile->refresh();
            }

            return [
                'profile' => $this->profilePayload($profile),
                'branch' => $this->branchPayload($branch),
                'revision' => $this->revisionPayload($revision),
            ];
        });
    }

    /**
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function activateProfile(string $profileId, array $actor = []): array
    {
        return DB::transaction(function () use ($profileId, $actor): array {
            $profile = $this->profile($profileId);
            $branch = $this->branch((string) $profile->getKey(), (string) $profile->active_branch);

            WebsiteProfile::query()
                ->whereKeyNot((string) $profile->getKey())
                ->where('status', 'active')
                ->update(['status' => 'draft']);

            $profile->forceFill([
                'status' => 'active',
                'active_branch' => $branch->name,
            ])->save();

            WebsiteProfileActivation::query()->updateOrCreate(
                ['key' => $this->activationKey()],
                [
                    'profile_id' => (string) $profile->getKey(),
                    'branch_name' => $branch->name,
                    'revision_id' => $branch->head_revision_id,
                    'actor' => $this->actor($actor),
                ],
            );

            return $this->resolveWorkspace(new WebsiteProfileWorkspace((string) $profile->getKey(), $branch->name));
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function activeWorkspace(?string $profileId = null): ?array
    {
        $activation = WebsiteProfileActivation::query()->find($this->activationKey());

        if ($activation instanceof WebsiteProfileActivation) {
            return [
                'profileId' => (string) $activation->profile_id,
                'branch' => (string) $activation->branch_name,
                'revisionId' => null,
                'readonly' => false,
            ];
        }

        $profile = $profileId !== null
            ? WebsiteProfile::query()->find($profileId)
            : WebsiteProfile::query()->where('status', 'active')->latest('updated_at')->first();

        if (! $profile instanceof WebsiteProfile) {
            return null;
        }

        return [
            'profileId' => (string) $profile->getKey(),
            'branch' => (string) $profile->active_branch,
            'revisionId' => null,
            'readonly' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function workspaceDashboard(?WebsiteProfileWorkspace $workspace = null): array
    {
        if ($workspace === null) {
            $active = $this->activeWorkspace();

            if (! is_array($active)) {
                return [
                    'workspace' => null,
                    'profile' => null,
                    'branch' => null,
                    'revision' => null,
                    'snapshot' => [],
                    'history' => [],
                    'capabilities' => [
                        'canEdit' => false,
                        'canCommit' => false,
                        'canBranch' => false,
                        'canMerge' => false,
                        'canEditMain' => false,
                        'isReadonlyRevision' => true,
                        'isMainLocked' => false,
                    ],
                ];
            }

            $workspace = WebsiteProfileWorkspace::fromArray($active);
        }

        return $this->resolveWorkspace($workspace);
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveWorkspace(WebsiteProfileWorkspace $workspace): array
    {
        $profile = $this->profile($workspace->profileId);
        $branch = $this->branch((string) $profile->getKey(), $workspace->branch);
        $revisionId = $workspace->revisionId ?: (string) $branch->head_revision_id;
        $revision = $this->revision((string) $profile->getKey(), $revisionId);
        $readonly = $workspace->readonly || $workspace->revisionId !== null;
        $isLocked = (bool) $branch->is_locked;

        return [
            'workspace' => [
                ...$workspace->toArray(),
                'revisionId' => $revisionId,
                'readonly' => $readonly,
            ],
            'profile' => $this->profilePayload($profile),
            'branch' => $this->branchPayload($branch),
            'revision' => $this->revisionPayload($revision),
            'snapshot' => WebsiteProfileTree::normalize(is_array($revision->tree) ? $revision->tree : []),
            'history' => WebsiteProfileRevision::query()
                ->where('profile_id', (string) $profile->getKey())
                ->where('branch_name', $branch->name)
                ->latest('created_at')
                ->latest('id')
                ->limit(50)
                ->get()
                ->map(fn (WebsiteProfileRevision $item): array => $this->revisionPayload($item))
                ->values()
                ->all(),
            'capabilities' => [
                'canEdit' => ! $readonly && ! $isLocked,
                'canCommit' => ! $readonly && ! $isLocked,
                'canBranch' => true,
                'canMerge' => ! $readonly,
                'canEditMain' => ! $readonly && ! $isLocked && $branch->name === 'main',
                'isReadonlyRevision' => $readonly,
                'isMainLocked' => (bool) $profile->main_branch_locked,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function createBranch(
        string $profileId,
        string $name,
        ?string $fromRevisionId = null,
        array $actor = [],
    ): array {
        $branchName = trim($name);

        if ($branchName === '') {
            throw new \InvalidArgumentException('Branch name is required.');
        }

        return DB::transaction(function () use ($profileId, $branchName, $fromRevisionId, $actor): array {
            $profile = $this->profile($profileId);

            if (WebsiteProfileBranch::query()
                ->where('profile_id', (string) $profile->getKey())
                ->where('name', $branchName)
                ->exists()) {
                throw new ProfileBranchAlreadyExistsException("Branch [{$branchName}] already exists.");
            }

            $sourceBranch = $this->branch((string) $profile->getKey(), (string) $profile->active_branch);
            $sourceRevisionId = $fromRevisionId ?: (string) $sourceBranch->head_revision_id;
            $sourceRevision = $this->revision((string) $profile->getKey(), $sourceRevisionId);

            $branch = WebsiteProfileBranch::query()->create([
                'profile_id' => (string) $profile->getKey(),
                'name' => $branchName,
                'head_revision_id' => (string) $sourceRevision->getKey(),
                'created_from_revision_id' => (string) $sourceRevision->getKey(),
                'is_main' => false,
                'is_locked' => false,
                'direct_write_policy' => 'allow',
                'created_by' => $this->actor($actor),
            ]);

            return $this->branchPayload($branch);
        });
    }

    /**
     * @param array<string, mixed> $tree
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $changeSummary
     * @return array<string, mixed>
     */
    public function commitWorkspace(
        WebsiteProfileWorkspace $workspace,
        array $tree,
        array $actor = [],
        string $message = 'Profile update',
        array $changeSummary = [],
        ?string $expectedHeadRevisionId = null,
    ): array {
        return DB::transaction(function () use ($workspace, $tree, $actor, $message, $changeSummary, $expectedHeadRevisionId): array {
            if ($workspace->revisionId !== null || $workspace->readonly) {
                throw new ProfileRevisionReadonlyException('Historical revisions are readonly.');
            }

            $profile = $this->profile($workspace->profileId);
            $branch = $this->branch((string) $profile->getKey(), $workspace->branch, true);

            if ((bool) $branch->is_locked) {
                throw new LockedProfileBranchException("Branch [{$branch->name}] is locked.");
            }

            if ($expectedHeadRevisionId !== null && $expectedHeadRevisionId !== (string) $branch->head_revision_id) {
                throw new ProfileBranchHeadMismatchException($expectedHeadRevisionId, (string) $branch->head_revision_id);
            }

            $revision = $this->createRevision(
                profileId: (string) $profile->getKey(),
                branchName: $branch->name,
                tree: $tree,
                actor: $actor,
                message: $message,
                parents: array_values(array_filter([(string) $branch->head_revision_id])),
                changeSummary: $changeSummary,
            );

            $branch->forceFill([
                'head_revision_id' => (string) $revision->getKey(),
            ])->save();

            return $this->resolveWorkspace(new WebsiteProfileWorkspace((string) $profile->getKey(), $branch->name));
        });
    }

    /**
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function lockMainBranch(string $profileId, bool $locked, array $actor = []): array
    {
        return DB::transaction(function () use ($profileId, $locked): array {
            $profile = $this->profile($profileId);
            $branch = $this->branch((string) $profile->getKey(), 'main', true);

            $profile->forceFill(['main_branch_locked' => $locked])->save();
            $branch->forceFill(['is_locked' => $locked])->save();

            return $this->branchPayload($branch);
        });
    }

    /**
     * @param array<string, mixed> $manualResolutions
     * @return array<string, mixed>
     */
    public function previewMerge(
        string $profileId,
        string $sourceBranch,
        string $targetBranch,
        string $strategy = 'manual',
        array $manualResolutions = [],
    ): array {
        $profile = $this->profile($profileId);
        $source = $this->branch((string) $profile->getKey(), $sourceBranch);
        $target = $this->branch((string) $profile->getKey(), $targetBranch);
        $sourceRevision = $this->revision((string) $profile->getKey(), (string) $source->head_revision_id);
        $targetRevision = $this->revision((string) $profile->getKey(), (string) $target->head_revision_id);
        $resultTree = $this->mergeTree(
            is_array($sourceRevision->tree) ? $sourceRevision->tree : [],
            is_array($targetRevision->tree) ? $targetRevision->tree : [],
            $strategy,
            $manualResolutions,
        );

        return [
            'profileId' => (string) $profile->getKey(),
            'sourceBranch' => $this->branchPayload($source),
            'targetBranch' => $this->branchPayload($target),
            'strategy' => $strategy,
            'hasChanges' => WebsiteProfileTree::hash($resultTree) !== (string) $targetRevision->tree_hash,
            'resultTree' => $resultTree,
            'changeSummary' => [
                'sourceRevisionId' => (string) $sourceRevision->getKey(),
                'targetRevisionId' => (string) $targetRevision->getKey(),
                'strategy' => $strategy,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $manualResolutions
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function mergeBranches(
        string $profileId,
        string $sourceBranch,
        string $targetBranch,
        string $strategy,
        array $manualResolutions = [],
        array $actor = [],
        string $message = 'Merge branches',
        ?string $expectedSourceHeadRevisionId = null,
        ?string $expectedTargetHeadRevisionId = null,
    ): array {
        return DB::transaction(function () use (
            $profileId,
            $sourceBranch,
            $targetBranch,
            $strategy,
            $manualResolutions,
            $actor,
            $message,
            $expectedSourceHeadRevisionId,
            $expectedTargetHeadRevisionId,
        ): array {
            $profile = $this->profile($profileId);
            [$source, $target] = $this->lockedBranchesForMerge((string) $profile->getKey(), $sourceBranch, $targetBranch);

            if ((bool) $target->is_locked) {
                throw new LockedProfileBranchException("Branch [{$target->name}] is locked.");
            }

            if ($expectedSourceHeadRevisionId !== null && $expectedSourceHeadRevisionId !== (string) $source->head_revision_id) {
                throw new ProfileBranchHeadMismatchException($expectedSourceHeadRevisionId, (string) $source->head_revision_id);
            }

            if ($expectedTargetHeadRevisionId !== null && $expectedTargetHeadRevisionId !== (string) $target->head_revision_id) {
                throw new ProfileBranchHeadMismatchException($expectedTargetHeadRevisionId, (string) $target->head_revision_id);
            }

            $preview = $this->previewMerge(
                profileId: (string) $profile->getKey(),
                sourceBranch: $source->name,
                targetBranch: $target->name,
                strategy: $strategy,
                manualResolutions: $manualResolutions,
            );

            $revision = $this->createRevision(
                profileId: (string) $profile->getKey(),
                branchName: $target->name,
                tree: is_array($preview['resultTree'] ?? null) ? $preview['resultTree'] : [],
                actor: $actor,
                message: $message,
                parents: [(string) $target->head_revision_id, (string) $source->head_revision_id],
                changeSummary: is_array($preview['changeSummary'] ?? null) ? $preview['changeSummary'] : [],
            );

            $target->forceFill([
                'head_revision_id' => (string) $revision->getKey(),
            ])->save();

            return [
                'preview' => $preview,
                'workspace' => $this->resolveWorkspace(new WebsiteProfileWorkspace((string) $profile->getKey(), $target->name)),
            ];
        });
    }

    protected function profile(string $profileId): WebsiteProfile
    {
        $profile = WebsiteProfile::query()->find($profileId);

        if (! $profile instanceof WebsiteProfile) {
            throw new ProfileWorkspaceNotFoundException('Website profile not found.');
        }

        return $profile;
    }

    protected function branch(string $profileId, string $branchName, bool $lockForUpdate = false): WebsiteProfileBranch
    {
        $query = WebsiteProfileBranch::query()
            ->where('profile_id', $profileId)
            ->where('name', $branchName);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $branch = $query->first();

        if (! $branch instanceof WebsiteProfileBranch) {
            throw new ProfileWorkspaceNotFoundException('Website profile branch not found.');
        }

        return $branch;
    }

    /**
     * @return array{0: WebsiteProfileBranch, 1: WebsiteProfileBranch}
     */
    protected function lockedBranchesForMerge(string $profileId, string $sourceBranch, string $targetBranch): array
    {
        $branches = WebsiteProfileBranch::query()
            ->where('profile_id', $profileId)
            ->whereIn('name', array_values(array_unique([$sourceBranch, $targetBranch])))
            ->orderBy('name')
            ->lockForUpdate()
            ->get()
            ->keyBy('name');

        $source = $branches->get($sourceBranch);
        $target = $branches->get($targetBranch);

        if (! $source instanceof WebsiteProfileBranch || ! $target instanceof WebsiteProfileBranch) {
            throw new ProfileWorkspaceNotFoundException('Website profile branch not found.');
        }

        return [$source, $target];
    }

    protected function revision(string $profileId, string $revisionId): WebsiteProfileRevision
    {
        $revision = WebsiteProfileRevision::query()
            ->where('profile_id', $profileId)
            ->find($revisionId);

        if (! $revision instanceof WebsiteProfileRevision) {
            throw new ProfileWorkspaceNotFoundException('Website profile revision not found.');
        }

        return $revision;
    }

    /**
     * @param array<string, mixed> $tree
     * @param array<string, mixed> $actor
     * @param list<string> $parents
     * @param array<string, mixed> $changeSummary
     */
    protected function createRevision(
        string $profileId,
        string $branchName,
        array $tree,
        array $actor,
        string $message,
        array $parents,
        array $changeSummary,
    ): WebsiteProfileRevision {
        $normalizedTree = WebsiteProfileTree::normalize($tree);

        return WebsiteProfileRevision::query()->create([
            'profile_id' => $profileId,
            'branch_name' => $branchName,
            'parents' => array_values(array_filter($parents)),
            'message' => $message,
            'actor' => $this->actor($actor),
            'change_summary' => $changeSummary,
            'tree_hash' => WebsiteProfileTree::hash($normalizedTree),
            'tree' => $normalizedTree,
        ]);
    }

    /**
     * @param array<string, mixed> $sourceTree
     * @param array<string, mixed> $targetTree
     * @param array<string, mixed> $manualResolutions
     * @return array<string, mixed>
     */
    protected function mergeTree(array $sourceTree, array $targetTree, string $strategy, array $manualResolutions): array
    {
        if ($strategy === 'take_newest_change') {
            return WebsiteProfileTree::normalize(array_replace_recursive($sourceTree, $targetTree));
        }

        if ($strategy === 'manual') {
            return WebsiteProfileTree::normalize(array_replace_recursive($targetTree, $manualResolutions));
        }

        return WebsiteProfileTree::normalize($sourceTree);
    }

    /**
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    protected function actor(array $actor): array
    {
        return [
            'id' => is_scalar($actor['id'] ?? null) ? (string) $actor['id'] : 'system',
            'type' => is_scalar($actor['type'] ?? null) ? (string) $actor['type'] : 'system',
            'label' => is_scalar($actor['label'] ?? null) ? (string) $actor['label'] : 'System',
            ...array_filter($actor, static fn (mixed $value): bool => $value !== null),
        ];
    }

    protected function activationKey(): string
    {
        return (string) config('website-builder-profiles.activation_key', 'public-site');
    }

    /**
     * @return array<string, mixed>
     */
    protected function profilePayload(WebsiteProfile $profile): array
    {
        return [
            'id' => (string) $profile->getKey(),
            'key' => $profile->key,
            'name' => $profile->name,
            'status' => $profile->status,
            'activeBranch' => $profile->active_branch,
            'active_branch' => $profile->active_branch,
            'source' => is_array($profile->source) ? $profile->source : [],
            'branchPolicies' => [
                'mainLocked' => (bool) $profile->main_branch_locked,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function branchPayload(WebsiteProfileBranch $branch): array
    {
        return [
            'id' => (string) $branch->getKey(),
            'profileId' => (string) $branch->profile_id,
            'name' => $branch->name,
            'head_revision_id' => $branch->head_revision_id,
            'headRevisionId' => $branch->head_revision_id,
            'created_from_revision_id' => $branch->created_from_revision_id,
            'createdFromRevisionId' => $branch->created_from_revision_id,
            'is_main' => (bool) $branch->is_main,
            'isMain' => (bool) $branch->is_main,
            'is_locked' => (bool) $branch->is_locked,
            'isLocked' => (bool) $branch->is_locked,
            'direct_write_policy' => $branch->direct_write_policy,
            'directWritePolicy' => $branch->direct_write_policy,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function revisionPayload(WebsiteProfileRevision $revision): array
    {
        return [
            'id' => (string) $revision->getKey(),
            'profileId' => (string) $revision->profile_id,
            'branch' => $revision->branch_name,
            'branchName' => $revision->branch_name,
            'parents' => is_array($revision->parents) ? $revision->parents : [],
            'message' => $revision->message,
            'actor' => is_array($revision->actor) ? $revision->actor : [],
            'changeSummary' => is_array($revision->change_summary) ? $revision->change_summary : [],
            'treeHash' => $revision->tree_hash,
            'createdAt' => $revision->created_at?->toISOString(),
        ];
    }
}
