<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Enums\FindingCommentAuthorKind;
use App\Modules\Findings\Models\Finding;
use App\Modules\Findings\Models\FindingComment;
use App\Modules\Notifications\Actions\NotifyUserAction;

/**
 * Appends one message to a finding's thread (ERD §5.F). The single entry point for both sides of
 * the dialogue: an org user replying (`org_user`) and a consultant commenting from the Console
 * (`consultant`) — the consultant case runs inside `$tenant->run(...)`, so this always executes in
 * the finding's own tenant schema. When `notifyOwner` is set (the consultant case), the finding's
 * owner + raiser get an in-app notification (R-9, in-app only) — never the author themselves.
 */
final class PostFindingCommentAction
{
    public function __construct(private readonly NotifyUserAction $notify) {}

    public function execute(
        Finding $finding,
        FindingCommentAuthorKind $kind,
        int $authorId,
        string $authorName,
        string $body,
        bool $notifyOwner = false,
    ): FindingComment {
        $comment = FindingComment::query()->create([
            'finding_id' => $finding->id,
            'author_kind' => $kind,
            'author_id' => $authorId,
            'author_name' => $authorName,
            'body' => $body,
        ]);

        if ($notifyOwner) {
            $this->notifyOwners($finding, $kind, $authorId, $authorName);
        }

        return $comment;
    }

    /** Notify the finding's owner + raiser (deduped, never the author) that a comment landed. */
    private function notifyOwners(Finding $finding, FindingCommentAuthorKind $kind, int $authorId, string $authorName): void
    {
        $finding->loadMissing('owner', 'raisedBy');

        /** @var array<int, User> $recipients */
        $recipients = collect([$finding->owner, $finding->raisedBy])
            ->filter()
            ->reject(fn (User $u): bool => $kind === FindingCommentAuthorKind::OrgUser && $u->id === $authorId)
            ->unique('id')
            ->all();

        foreach ($recipients as $user) {
            $this->notify->execute($user, [
                'type' => 'finding_comment',
                'title' => $finding->title,
                'message' => "{$authorName} commented on “{$finding->title}”",
                'findingId' => $finding->id,
                'url' => "/findings/{$finding->id}",
            ]);
        }
    }
}
