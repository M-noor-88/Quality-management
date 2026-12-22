<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Actions;

use App\Modules\Access\Models\User;
use App\Modules\SetupWizard\Models\Settings;
use App\Modules\SetupWizard\Notifications\OrgUserInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * "Activate System" (Step 6) — the declaration that setup is done (NOT a "Generate" job, D5/R33).
 * Flips `setup_completed` + stamps `activated_at`, invites the rest of the team (R-9 — the single
 * allowed email touch-point), and audits the event (R14). Idempotent: re-activating is a no-op so
 * invites never fire twice.
 */
final class ActivateSystemAction
{
    public function execute(User $actor): Settings
    {
        $settings = Settings::singleton();

        // Already live — don't re-invite or re-stamp.
        if ($settings->activated_at !== null) {
            return $settings;
        }

        DB::transaction(static function () use ($settings): void {
            $settings->update([
                'setup_completed' => true,
                'activated_at' => now(),
            ]);
        });

        // Everyone but the admin running the wizard gets invited.
        $invitees = User::query()->whereKeyNot($actor->getKey())->get();
        $organizationName = (string) (tenant('name') ?? 'your organization');

        Notification::send($invitees, new OrgUserInvitation($organizationName));

        activity()
            ->performedOn($settings)
            ->causedBy($actor)
            ->withProperties(['invited' => $invitees->count()])
            ->log('System activated');

        return $settings->refresh();
    }
}
