<?php

declare(strict_types=1);

namespace App\Modules\Findings\Enums;

/**
 * Who authored a finding comment (native `comment_author_kind` enum, ERD §3). An `org_user` is a
 * tenant employee (`users.id`); a `consultant` is a central platform user (`platform_users.id`)
 * acting from the Console. The UI badges the two distinctly so the client↔consultant dialogue
 * reads clearly.
 */
enum FindingCommentAuthorKind: string
{
    case OrgUser = 'org_user';
    case Consultant = 'consultant';
}
