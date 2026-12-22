import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Building2,
    CircleDashed,
    Globe,
    ListChecks,
    Rocket,
    ShieldCheck,
    TriangleAlert,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { initials } from '@/lib/initials';

interface CreateProps {
    standards: string[];
}

/** The value the "no system yet" card carries — the request treats an empty string as null. */
const NO_STANDARD = '';

/** Slugify a name into a DNS/schema-safe subdomain label. */
function slugify(value: string): string {
    return value
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

/**
 * The domain client workspaces live under, read from the Console's own host so the preview is
 * right in every environment (`admin.qms.example` → `qms.example`, `localhost:8000` → `localhost:8000`).
 * Mirrors what `OrganizationController::tenantUrl()` builds server-side; this copy is display-only.
 */
function workspaceDomain(): string {
    if (typeof window === 'undefined') {
        return 'qms.example';
    }
    const host = window.location.host;

    return host.startsWith('admin.') ? host.slice(6) : host;
}

/**
 * Onboard a client organization — `designs/04_console_org_new.html`.
 *
 * The form on the left, a live preview of the resulting account and what provisioning actually
 * does on the right, so the operator can check the subdomain against the client before pressing
 * a button that cannot be undone from this screen.
 *
 * Deliberately **only** the three fields the endpoint accepts. The mockup also draws an industry
 * select, first-admin credentials and two email toggles; none of those exist behind the form
 * (there is no industry column, admin creation is its own audited step on the profile once the
 * schema is provisioned, and nothing here sends mail). Drawing them would be drawing a promise.
 */
export default function Create({ standards }: CreateProps) {
    // The Leads inbox links here with `?name=` so onboarding a prospect starts from what they
    // already told us. Read once, at mount — after that the field belongs to the operator.
    const { url } = usePage();
    const [seed] = useState(
        () => new URLSearchParams(url.split('?')[1] ?? '').get('name')?.trim() ?? '',
    );

    const form = useForm({ name: seed, slug: slugify(seed), primary_standard: NO_STANDARD });
    const domain = workspaceDomain();

    function onName(value: string) {
        // Keep the slug in lockstep until the user edits it directly.
        form.setData((data) => ({
            ...data,
            name: value,
            slug: data.slug === slugify(data.name) ? slugify(value) : data.slug,
        }));
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/organizations');
    }

    const previewName = form.data.name.trim() === '' ? 'Organization name' : form.data.name.trim();
    const previewSlug = form.data.slug.trim() === '' ? 'subdomain' : form.data.slug.trim();

    return (
        <PlatformLayout
            breadcrumbs={[
                { label: 'Organizations', href: '/organizations' },
                { label: 'New organization' },
            ]}
        >
            <Head title="Onboard organization" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Onboard organization</div>
                    <div className="page-subtitle">
                        Provisions an isolated workspace on its own subdomain. You create the
                        client’s first admin from the profile once the schema is ready.
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="toolbar-btn" href="/organizations">
                        <ArrowLeft aria-hidden /> All organizations
                    </Link>
                </div>
            </div>

            <form onSubmit={submit} noValidate>
                <div className="grid-2">
                    <div className="stack">
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <Building2 />
                                        </span>
                                        Organization details
                                    </div>
                                    <div className="subtitle">
                                        The name is what its users see; the subdomain cannot be
                                        changed after creation
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="form-field">
                                    <label htmlFor="name">
                                        Organization name <span className="req">*</span>
                                    </label>
                                    <input
                                        id="name"
                                        className={`form-input${form.errors.name ? ' error' : ''}`}
                                        placeholder="e.g. Emdad Medical Supplies"
                                        value={form.data.name}
                                        onChange={(e) => onName(e.target.value)}
                                        aria-invalid={Boolean(form.errors.name)}
                                        aria-describedby={
                                            form.errors.name ? 'name-error' : undefined
                                        }
                                    />
                                    {form.errors.name && (
                                        <div className="field-error" id="name-error">
                                            {form.errors.name}
                                        </div>
                                    )}
                                </div>

                                <div className="form-field" style={{ marginTop: 14 }}>
                                    <label htmlFor="slug">
                                        Subdomain <span className="req">*</span>
                                    </label>
                                    <div className="copy-field">
                                        <input
                                            id="slug"
                                            className={form.errors.slug ? 'error' : undefined}
                                            placeholder="emdad"
                                            value={form.data.slug}
                                            onChange={(e) => form.setData('slug', e.target.value)}
                                            aria-invalid={Boolean(form.errors.slug)}
                                            aria-describedby={
                                                form.errors.slug ? 'slug-error' : 'slug-hint'
                                            }
                                        />
                                        <span className="type-tag">.{domain}</span>
                                    </div>
                                    {form.errors.slug ? (
                                        <div className="field-error" id="slug-error">
                                            {form.errors.slug}
                                        </div>
                                    ) : (
                                        <div className="field-hint" id="slug-hint">
                                            Lowercase letters, numbers and hyphens only — no spaces.
                                            It becomes{' '}
                                            <span className="ltr">
                                                {previewSlug}.{domain}
                                            </span>
                                            .
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <ListChecks />
                                        </span>
                                        Primary management system
                                    </div>
                                    <div className="subtitle">
                                        A starting point only — the client activates more from
                                        inside its own workspace
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="radio-group">
                                    {standards.map((standard) => (
                                        <StandardCard
                                            key={standard}
                                            value={standard}
                                            title={standard}
                                            selected={form.data.primary_standard === standard}
                                            onSelect={() =>
                                                form.setData('primary_standard', standard)
                                            }
                                        />
                                    ))}
                                    <StandardCard
                                        value={NO_STANDARD}
                                        title="No system yet"
                                        description="The client picks one during its setup wizard"
                                        icon={CircleDashed}
                                        selected={form.data.primary_standard === NO_STANDARD}
                                        onSelect={() =>
                                            form.setData('primary_standard', NO_STANDARD)
                                        }
                                    />
                                </div>
                                {form.errors.primary_standard && (
                                    <div className="field-error" style={{ marginTop: 10 }}>
                                        {form.errors.primary_standard}
                                    </div>
                                )}
                                <div className="field-hint" style={{ marginTop: 12 }}>
                                    The list comes from the <Link href="/standards">Standards</Link>{' '}
                                    catalog. Only active entries appear.
                                </div>
                            </div>
                        </div>

                        <div className="wizard-foot">
                            <Link className="btn-secondary" href="/organizations">
                                Cancel
                            </Link>
                            <button type="submit" className="btn-add" disabled={form.processing}>
                                <Rocket aria-hidden />
                                {form.processing ? 'Creating workspace…' : 'Create workspace'}
                            </button>
                        </div>
                    </div>

                    <div className="stack">
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <Globe />
                                        </span>
                                        Live preview
                                    </div>
                                    <div className="subtitle">
                                        How the account will read in Organizations
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="list-row" style={{ border: 'none', paddingTop: 0 }}>
                                    <div
                                        className="cell-avatar"
                                        style={{ background: 'var(--primary)' }}
                                        aria-hidden
                                    >
                                        {form.data.name.trim() === ''
                                            ? '?'
                                            : initials(form.data.name)}
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">{previewName}</div>
                                        <div className="lr-sub ltr">
                                            {previewSlug}.{domain}
                                        </div>
                                    </div>
                                    <span className="status-pill st-pending">
                                        <span className="dot" aria-hidden />
                                        In setup
                                    </span>
                                </div>

                                <div className="divider" />

                                <div
                                    className="info-grid"
                                    style={{ gridTemplateColumns: '1fr 1fr' }}
                                >
                                    <div className="info-item">
                                        <div className="il">SYSTEM</div>
                                        <div className="iv">
                                            {form.data.primary_standard === NO_STANDARD
                                                ? 'Chosen later'
                                                : form.data.primary_standard}
                                        </div>
                                    </div>
                                    <div className="info-item">
                                        <div className="il">USERS</div>
                                        <div className="iv mono">0</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <ShieldCheck />
                                        </span>
                                        What happens on create
                                    </div>
                                    <div className="subtitle">
                                        Four steps, the first two automatic
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="timeline">
                                    <div className="tl-item ok">
                                        <div className="tl-t">
                                            An isolated database schema is provisioned
                                        </div>
                                        <div className="tl-d">
                                            No client’s data ever shares a schema with another’s.
                                            Queued, so it finishes a moment after you land on the
                                            profile.
                                        </div>
                                    </div>
                                    <div className="tl-item ok">
                                        <div className="tl-t">The subdomain starts resolving</div>
                                        <div className="tl-d">
                                            Its users sign in only at{' '}
                                            <span className="ltr">
                                                {previewSlug}.{domain}
                                            </span>
                                            , never on this console.
                                        </div>
                                    </div>
                                    <div className="tl-item">
                                        <div className="tl-t">You create the first admin</div>
                                        <div className="tl-d">
                                            From the organization’s profile. A temporary password is
                                            shown once — copy it before you leave the page.
                                        </div>
                                    </div>
                                    <div className="tl-item warn">
                                        <div className="tl-t">That admin runs the setup wizard</div>
                                        <div className="tl-d">
                                            Seven steps, from management system to widgets, before
                                            the quality system goes live.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="note warn">
                            <TriangleAlert aria-hidden />
                            <div>
                                The subdomain is part of the account’s identity and there is no
                                route to change it afterwards. Confirm it with the client before
                                creating.
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </PlatformLayout>
    );
}

interface StandardCardProps {
    value: string;
    title: string;
    description?: string;
    icon?: typeof ShieldCheck;
    selected: boolean;
    onSelect: () => void;
}

/** One `.radio-card.rc-rich` — a real radio input under the design system's card chrome. */
function StandardCard({
    value,
    title,
    description,
    icon: Icon = ShieldCheck,
    selected,
    onSelect,
}: StandardCardProps) {
    return (
        <label className={`radio-card rc-rich${selected ? ' selected' : ''}`}>
            <input
                type="radio"
                name="primary_standard"
                value={value}
                checked={selected}
                onChange={onSelect}
            />
            {/* The visual card is hidden from assistive tech and the label's accessible name
                comes from one plain string, so the radio announces itself once and cleanly. */}
            <span className="sr-only">
                {description === undefined ? title : `${title}. ${description}`}
            </span>
            <span className="rc-body" aria-hidden>
                <span className="rc-ic">
                    <Icon />
                </span>
                <span className="min-w-0">
                    <span className="rc-title">{title}</span>
                    {description !== undefined && <span className="rc-desc">{description}</span>}
                </span>
            </span>
        </label>
    );
}
