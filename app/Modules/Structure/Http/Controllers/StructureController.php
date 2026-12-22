<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Controllers;

use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Support\StructureTree;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Standalone structure management (admin-only) for post-setup edits — same builder as Wizard
 * Step 2, without the wizard chrome.
 */
final class StructureController
{
    public function index(): InertiaResponse
    {
        Gate::authorize('viewAny', ManagementSystem::class);

        return Inertia::render('Settings/Structure/Index', StructureTree::build());
    }
}
