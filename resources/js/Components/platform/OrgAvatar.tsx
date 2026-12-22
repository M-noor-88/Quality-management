import { usePage } from '@inertiajs/react';
import { useState } from 'react';

import { initials } from '@/lib/initials';
import type { OrgStatus, SharedProps } from '@/types';

/** The account-state dot in the corner mirrors the status pill wherever this appears. */
const AVATAR_STATE: Record<OrgStatus, string> = {
    active: '',
    suspended: ' suspended',
    archived: ' offline',
};

interface OrgAvatarProps {
    name: string;
    status: OrgStatus;
    /** The organization's subdomain. This alone is enough to find its logo. */
    slug: string;
    /** `md` suits a card; `lg` the profile header. The default suits a table row. */
    size?: 'sm' | 'md' | 'lg';
}

/**
 * An organization's mark: its uploaded logo, or its monogram when it has none.
 *
 * **The logo is not a prop.** It is looked up by slug from `orgLogos`, a scoped map shared with
 * every Console response (see `OrgLogoMap`). That is what makes the mark appear *everywhere* an
 * organization is drawn — the index, the cards, the profile, the dashboard health table, the
 * onboarding pipeline, coverage, the consultant's client list — without a dozen payloads and a
 * dozen interfaces each having to carry a `logoUrl` that somebody would forget on the next page.
 * A new surface renders the logo correctly by using this component, and nothing else.
 *
 * Two failure modes it handles that a bare `<img>` does not:
 *
 * 1. **A stored logo whose file is gone** — a restored database with an unrestored `storage/`
 *    directory. The server checks the disk before publishing a URL, but a file deleted between
 *    render and paint still 404s, so `onError` falls back to the monogram rather than leaving the
 *    browser's broken-image glyph.
 * 2. **The presence dot defaults to green** (§5 rule 18). A suspended client must not carry the
 *    "everything is fine" dot just because it happens to have a logo.
 *
 * The image is `contain`, never `cover`: a client's logo is usually a wordmark on a transparent
 * background, and cropping it to fill a circle cuts the name in half.
 */
export function OrgAvatar({ name, status, slug, size = 'sm' }: OrgAvatarProps) {
    const { props } = usePage<SharedProps>();
    const [failed, setFailed] = useState(false);

    const logoUrl = props.orgLogos?.[slug] ?? null;
    const showLogo = logoUrl !== null && !failed;

    return (
        <span
            className={`cell-avatar org-avatar${size === 'sm' ? '' : ` ${size}`}${
                AVATAR_STATE[status]
            }${showLogo ? ' has-logo' : ''}`}
            aria-hidden
        >
            {showLogo ? (
                <img src={logoUrl} alt="" onError={() => setFailed(true)} />
            ) : (
                initials(name)
            )}
        </span>
    );
}
