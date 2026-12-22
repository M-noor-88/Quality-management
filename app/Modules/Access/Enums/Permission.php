<?php

declare(strict_types=1);

namespace App\Modules\Access\Enums;

/**
 * The 9 tenant permissions (ERD §11 / Anchor §8.4). Stored as a string array in
 * `roles.permissions`; checked by RbacGate. `admin` bypasses these in code.
 */
enum Permission: string
{
    case View = 'view';
    case Add = 'add';
    case Edit = 'edit';
    case EditOwn = 'edit_own';
    case Delete = 'delete';
    case UploadEvidence = 'upload_evidence';
    case Approve = 'approve';
    case Close = 'close';
    case ViewDashboard = 'view_dashboard';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $p): string => $p->value, self::cases());
    }
}
