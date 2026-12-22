<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\Access\Enums\Permission;
use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\ConsoleNavCounts;
use App\Modules\Tenancy\Support\OrgLogoMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * The current asset version (busts the client cache on deploy).
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props shared with every Inertia response.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var PlatformUser|null $platformUser */
        $platformUser = Auth::guard('platform')->user();

        /** @var User|null $user */
        $user = Auth::guard('web')->user();
        $user?->loadMissing('role', 'departments');

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'platformUser' => $platformUser === null ? null : [
                    'id' => $platformUser->id,
                    'name' => $platformUser->name,
                    'email' => $platformUser->email,
                    'role' => $platformUser->role->value,
                    'roleLabel' => $platformUser->role->label(),
                ],
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->slug->value,
                    'roleLabel' => $user->role?->slug->label(),
                    'isAdmin' => $user->isAdmin(),
                    'permissions' => $user->isAdmin() ? Permission::values() : ($user->role?->permissions ?? []),
                    'departmentIds' => $user->departmentIds(),
                ],
            ],
            // Queue depth beside each Console destination. Computed only for signed-in platform
            // staff — four central COUNT(*)s that must not run on a tenant page request.
            'nav' => $platformUser === null ? null : ConsoleNavCounts::forUser($platformUser),
            // Organization logos, keyed by slug, so every surface that draws a client renders its
            // mark without that page's payload carrying it. See OrgLogoMap for why this is shared
            // rather than threaded through a dozen shapers. Scoped like every other Console read.
            'orgLogos' => $platformUser === null ? null : OrgLogoMap::forUser($platformUser),
            // The current organization, for the rail's brand block and the header's home crumb.
            // Null on the central domain (the Console is not inside a tenant).
            'tenant' => tenant() === null ? null : [
                'name' => (string) (tenant('name') ?? 'Organization'),
                'slug' => (string) (tenant('slug') ?? ''),
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'temporaryPassword' => $request->session()->get('temporaryPassword'),
            ],
            // In-app notifications for the bell — unread count + the latest few (tenant users only).
            'notifications' => $user === null ? null : [
                'unread' => $user->unreadNotifications()->count(),
                'items' => $user->notifications()->take(10)->get()->map(static fn ($n): array => [
                    'id' => (string) $n->id,
                    'data' => $n->data,
                    'readAt' => $n->read_at?->toIso8601String(),
                    'createdAt' => $n->created_at?->toIso8601String(),
                ])->all(),
            ],
        ];
    }
}
