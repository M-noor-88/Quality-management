<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Notifications;

use App\Modules\Access\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Password;

/**
 * The activation invite — the ONE allowed email touch-point in Phase 1 (R-9). Sent to every team
 * member (except the admin running the wizard) when the org admin clicks "Activate System". It
 * carries a set-your-password link minted from the per-tenant `users` broker, so an invitee can
 * choose their own password and sign in. Kept deliberately minimal.
 */
final class OrgUserInvitation extends Notification
{
    public function __construct(public readonly string $organizationName) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        /** @var User $notifiable */
        $token = Password::broker('users')->createToken($notifiable);
        $url = url('/reset-password?token='.$token.'&email='.urlencode($notifiable->getEmailForPasswordReset()));

        return (new MailMessage)
            ->subject("You're invited to {$this->organizationName} on QMS")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your team's quality system on QMS — {$this->organizationName} — is now live.")
            ->action('Set your password', $url)
            ->line('Use the button above to choose a password and sign in. This link expires for security.');
    }
}
