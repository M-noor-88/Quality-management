/** Human labels for `platform_audit_logs.action` values (ERD §4.6). */
export const ACTION_LABEL: Record<string, string> = {
    created_tenant: 'Organization onboarded',
    created_admin: 'Org admin created',
    visited_dashboard: 'Visited dashboard',
    suspended_tenant: 'Account suspended',
    activated_tenant: 'Account reactivated',
    archived_tenant: 'Account archived',
    reset_password: 'Admin password reset',
    assigned_consultant: 'Consultant assigned',
    unassigned_consultant: 'Consultant unassigned',
    opened_consultation: 'Opened consultation',
    changed_password: 'Console password changed',
    updated_profile: 'Account details updated',
};

/**
 * The same events as a **verb phrase**, for the dashboard feed, where each line reads
 * "<actor> <verb> <organization>". The table on the Activity page wants a noun in its column;
 * a stream wants a sentence. Same data, different grammar — hence two maps rather than one
 * that reads awkwardly in both places.
 */
export const ACTION_VERB: Record<string, string> = {
    created_tenant: 'onboarded',
    created_admin: 'created an admin for',
    visited_dashboard: 'visited',
    suspended_tenant: 'suspended',
    activated_tenant: 'reactivated',
    archived_tenant: 'archived',
    reset_password: 'reset the admin password for',
    assigned_consultant: 'assigned a consultant to',
    unassigned_consultant: 'unassigned a consultant from',
    opened_consultation: 'opened a consultation on',
    // Account-scoped: the phrase is complete on its own, because no organization follows it.
    changed_password: 'changed their Console password',
    updated_profile: 'updated their account details',
};

/**
 * Actions that are about a staff member's own account and reference no client.
 *
 * The feed renders "<actor> <verb> <organization>" and falls back to the literal words
 * "an organization" when `tenant` is null — which is right for a client action whose tenant row was
 * since removed, and wrong here: "Sara changed their Console password an organization". Mirrors
 * `PlatformAuditAction::tenantless()`; keep the two in step.
 */
export const TENANTLESS_ACTIONS: ReadonlySet<string> = new Set([
    'changed_password',
    'updated_profile',
]);

/**
 * The status dot each event carries in the feed. Only real state changes get a colour —
 * a visit is information, not an event worth tinting.
 */
export const ACTION_TONE: Record<string, 'ok' | 'warn' | 'danger' | 'info' | 'neutral'> = {
    created_tenant: 'ok',
    created_admin: 'ok',
    activated_tenant: 'ok',
    suspended_tenant: 'danger',
    archived_tenant: 'warn',
    reset_password: 'warn',
    assigned_consultant: 'info',
    unassigned_consultant: 'warn',
    visited_dashboard: 'neutral',
    opened_consultation: 'neutral',
    // A password change is a real state change on a credential, not a page view.
    changed_password: 'info',
    updated_profile: 'neutral',
};
