<?php

namespace Init\WebsiteBuilderProfiles\Versioning;

use DateTimeImmutable;
use Init\VersionedState\Domain\Actor;
use Init\VersionedState\Domain\BranchRef;
use Init\VersionedState\Domain\Revision;
use Init\VersionedState\Domain\VersionedRepository;
use Init\WebsiteBuilderProfiles\Models\WebsiteProfileBranch;
use Init\WebsiteBuilderProfiles\Models\WebsiteProfileRevision;
use Init\WebsiteBuilderProfiles\Support\WebsiteProfileTree;

class WebsiteProfileVersionedRepositoryHydrator
{
    public function hydrate(string $profileId): VersionedRepository
    {
        $branches = WebsiteProfileBranch::query()
            ->where('profile_id', $profileId)
            ->get()
            ->mapWithKeys(fn (WebsiteProfileBranch $branch): array => [
                $branch->name => $this->hydrateBranch($branch),
            ])
            ->all();

        $revisions = WebsiteProfileRevision::query()
            ->where('profile_id', $profileId)
            ->get()
            ->mapWithKeys(fn (WebsiteProfileRevision $revision): array => [
                (string) $revision->getKey() => $this->hydrateRevision($revision),
            ])
            ->all();

        return new VersionedRepository(
            id: $profileId,
            branches: $branches,
            revisions: $revisions,
        );
    }

    protected function hydrateBranch(WebsiteProfileBranch $branch): BranchRef
    {
        return new BranchRef(
            repositoryId: $branch->profile_id,
            name: $branch->name,
            headRevisionId: (string) $branch->head_revision_id,
            createdFromRevisionId: (string) $branch->created_from_revision_id,
            createdBy: (string) ((is_array($branch->created_by) ? $branch->created_by['id'] ?? null : null) ?? 'system'),
            createdAt: new DateTimeImmutable($branch->created_at?->toISOString() ?? now()->toISOString()),
            isMain: (bool) $branch->is_main,
            isLocked: (bool) $branch->is_locked,
            directWritePolicy: (string) $branch->direct_write_policy,
        );
    }

    protected function hydrateRevision(WebsiteProfileRevision $revision): Revision
    {
        $actorPayload = is_array($revision->actor) ? $revision->actor : [];

        return new Revision(
            id: (string) $revision->getKey(),
            repositoryId: $revision->profile_id,
            branch: $revision->branch_name,
            parents: array_values(array_filter(is_array($revision->parents) ? $revision->parents : [])),
            message: $revision->message,
            actor: new Actor(
                id: (string) ($actorPayload['id'] ?? 'system'),
                type: (string) ($actorPayload['type'] ?? 'system'),
                label: (string) ($actorPayload['label'] ?? 'System'),
            ),
            createdAt: new DateTimeImmutable($revision->created_at?->toISOString() ?? now()->toISOString()),
            changeSummary: is_array($revision->change_summary) ? $revision->change_summary : [],
            treeHash: (string) $revision->tree_hash,
            tree: WebsiteProfileTree::toTreeSnapshot(is_array($revision->tree) ? $revision->tree : []),
        );
    }
}
