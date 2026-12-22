<?php

declare(strict_types=1);

namespace App\Modules\Access\Enums;

/**
 * The 5 fixed tenant roles (native `role_slug` enum, ERD §3/§11). Each carries its exact
 * default permission set (Anchor §8.4) — the single source of truth for role seeding.
 * `admin` lists every permission for completeness, but is bypassed in code (RbacGate).
 */
enum RoleSlug: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Auditor = 'auditor';
    case Contributor = 'contributor';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Manager => 'Manager',
            self::Auditor => 'Auditor',
            self::Contributor => 'Contributor',
            self::Viewer => 'Viewer',
        };
    }

    /**
     * The role's default permission slugs (ERD §11).
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::values(),
            self::Manager => ['view', 'add', 'edit', 'edit_own', 'upload_evidence', 'approve', 'close', 'view_dashboard'],
            self::Auditor => ['view', 'add', 'edit', 'edit_own', 'upload_evidence', 'view_dashboard'],
            self::Contributor => ['view', 'add', 'edit_own', 'upload_evidence'],
            self::Viewer => ['view', 'view_dashboard'],
        };
    }
}
