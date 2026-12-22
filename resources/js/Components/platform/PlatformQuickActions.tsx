import { Link, router } from '@inertiajs/react';
import {
    ListChecks,
    MessagesSquare,
    RefreshCw,
    Rocket,
    UserPlus,
    type LucideIcon,
} from 'lucide-react';

interface QuickAction {
    label: string;
    /** What it does, in a few words. Every entry starts a task, so every hint is a verb phrase. */
    hint: string;
    icon: LucideIcon;
    href?: string;
    onClick?: () => void;
    tone: 'primary' | 'info' | 'ok' | 'accent';
}

interface PlatformQuickActionsProps {
    isSuperAdmin: boolean;
    /** Clients still onboarding — the shortcut names the number so it is worth pressing. */
    onboardingCount: number;
}

/**
 * Quick actions — the things a staff member *starts*, not the places they go.
 *
 * The distinction is the whole point, and it is why the previous version of this strip did not
 * earn its space: it listed Organizations, Consultants, Standards and Leads — the four items
 * directly beside it in the rail. Navigation belongs to the sidebar. This carries verbs instead:
 * add a consultant, add a standard, chase the onboarding board, pull fresh metrics. Each is two
 * clicks deep behind an index page and has no other shortcut anywhere in the Console.
 *
 * The create-actions are super-admin only, matching the server-side gates on those routes; a
 * consultant gets the three things they can actually do.
 */
export function PlatformQuickActions({ isSuperAdmin, onboardingCount }: PlatformQuickActionsProps) {
    const refresh = () => router.post('/dashboard/refresh-metrics', {}, { preserveScroll: true });

    // Onboarding a client is deliberately absent: it is the page's primary CTA in the header and
    // the rail's standing CTA. A third copy would be noise, not convenience.
    const actions: QuickAction[] = isSuperAdmin
        ? [
              {
                  label: 'Add a consultant',
                  hint: 'Create an account and assign clients',
                  icon: UserPlus,
                  href: '/consultants',
                  tone: 'primary',
              },
              {
                  label: 'Add a standard',
                  hint: 'Extend the catalog clients pick from',
                  icon: ListChecks,
                  href: '/standards',
                  tone: 'accent',
              },
              {
                  label: onboardingCount === 0 ? 'Onboarding board' : `Chase ${onboardingCount} onboarding`,
                  hint: 'See who is stuck and for how long',
                  icon: Rocket,
                  href: '/onboarding',
                  tone: 'info',
              },
              {
                  label: 'Refresh metrics',
                  hint: 'Recompute the rollup now, not on the hour',
                  icon: RefreshCw,
                  onClick: refresh,
                  tone: 'info',
              },
          ]
        : [
              {
                  label: 'Open a consultation',
                  hint: 'Enter a client workspace, read-only',
                  icon: MessagesSquare,
                  href: '/consultation',
                  tone: 'primary',
              },
              {
                  label: onboardingCount === 0 ? 'Onboarding board' : `Chase ${onboardingCount} onboarding`,
                  hint: 'See who is stuck and for how long',
                  icon: Rocket,
                  href: '/onboarding',
                  tone: 'info',
              },
              {
                  label: 'Refresh metrics',
                  hint: 'Recompute the rollup now, not on the hour',
                  icon: RefreshCw,
                  onClick: refresh,
                  tone: 'info',
              },
          ];

    return (
        <div className="action-strip">
            {actions.map(({ label, hint, icon: Icon, href, onClick, tone }) =>
                href === undefined ? (
                    <button type="button" className="action-card" key={label} onClick={onClick}>
                        <ActionBody label={label} hint={hint} Icon={Icon} tone={tone} />
                    </button>
                ) : (
                    <Link className="action-card" href={href} key={label}>
                        <ActionBody label={label} hint={hint} Icon={Icon} tone={tone} />
                    </Link>
                ),
            )}
        </div>
    );
}

function ActionBody({
    label,
    hint,
    Icon,
    tone,
}: {
    label: string;
    hint: string;
    Icon: LucideIcon;
    tone: string;
}) {
    return (
        <>
            <span className={`sq-ic ${tone}`} aria-hidden>
                <Icon />
            </span>
            <span className="ac-body">
                <span className="ac-label">{label}</span>
                <span className="ac-hint">{hint}</span>
            </span>
        </>
    );
}
