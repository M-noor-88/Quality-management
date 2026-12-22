<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Enums;

use App\Modules\Access\Models\Department;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;
use Illuminate\Database\Eloquent\Model;

/**
 * The level a dashboard belongs to (native `scope_type` enum, ERD §3, IMS — D8). `scope_id`
 * points at the matching entity (activity/process/department/management_system), or is null for
 * the single company-wide dashboard. Sprint 10 resolves a dashboard per scope and builds the
 * drag-and-drop layout on it.
 */
enum ScopeType: string
{
    case Activity = 'activity';
    case Process = 'process';
    case Department = 'department';
    case ManagementSystem = 'management_system';
    case Company = 'company';
    case Home = 'home';

    /**
     * Entity-backed scopes point at a concrete `scope_id`; the singletons (`company`, `home`) carry a
     * null id, each enforced by a partial-unique index (Sprint 14 adds `home`).
     */
    public function requiresScopeId(): bool
    {
        return $this !== self::Company && $this !== self::Home;
    }

    /** Human label for page titles / the scope switcher. */
    public function label(): string
    {
        return match ($this) {
            self::Activity => 'Activity',
            self::Process => 'Process',
            self::Department => 'Department',
            self::ManagementSystem => 'Management System',
            self::Company => 'Company',
            self::Home => 'Home',
        };
    }

    /**
     * The Eloquent model the `scope_id` references (null for the company scope). Used to resolve
     * the dashboard's name and to 404 on a missing/invalid scope entity.
     *
     * @return class-string<Model>|null
     */
    public function modelClass(): ?string
    {
        return match ($this) {
            self::Activity => Activity::class,
            self::Process => Process::class,
            self::Department => Department::class,
            self::ManagementSystem => ManagementSystem::class,
            self::Company => null,
            self::Home => null,
        };
    }
}
