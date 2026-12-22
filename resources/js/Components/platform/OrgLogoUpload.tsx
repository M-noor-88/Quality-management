import { router, useForm, usePage } from '@inertiajs/react';
import { ImageUp, Trash2 } from 'lucide-react';
import { useRef, type ChangeEvent } from 'react';

import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import type { OrgStatus, SharedProps } from '@/types';

interface OrgLogoUploadProps {
    slug: string;
    name: string;
    status: OrgStatus;
    /** Only a super admin may change it; everyone else sees the mark and no controls. */
    canEdit: boolean;
}

/** Kept in step with `UpdateOrganizationLogoRequest` so the browser rejects before the server does. */
const ACCEPT = 'image/png,image/jpeg,image/webp';

/**
 * The organization's mark on its profile, with the controls to change it.
 *
 * The controls sit **under** the mark in a fixed-width column, so the identity line beside it keeps
 * its own baseline: laying them out as a row made the whole card as tall as the tallest control and
 * pushed the client's name off-centre against it.
 *
 * Submitting on change, with no separate save step, is deliberate. There is one field and no
 * preview that would be more informative than just applying it — a "choose then save" flow here is
 * an extra click and one more state to get wrong.
 *
 * **SVG is not accepted**, matching the server: it is a script container, and this one would be
 * served same-origin behind the Console's own session.
 */
export function OrgLogoUpload({ slug, name, status, canEdit }: OrgLogoUploadProps) {
    const input = useRef<HTMLInputElement>(null);
    const { props } = usePage<SharedProps>();
    const form = useForm<{ logo: File | null }>({ logo: null });

    const hasLogo = (props.orgLogos?.[slug] ?? null) !== null;

    function upload(event: ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0];

        if (file === undefined) {
            return;
        }

        // `transform` rather than `setData`: the payload is read at submit time, so it sees the
        // file immediately. `setData` schedules a React state update that has not flushed by the
        // time `post` runs, and the request would carry the previous value — an empty one here.
        form.transform(() => ({ logo: file }));

        form.post(`/organizations/${slug}/logo`, {
            preserveScroll: true,
            forceFormData: true,
            // Cleared either way: leaving the filename in the input means picking the *same* file
            // again fires no change event, so a failed upload could not be retried.
            onFinish: () => {
                if (input.current !== null) {
                    input.current.value = '';
                }
            },
        });
    }

    return (
        <div className="org-logo-edit">
            <OrgAvatar name={name} status={status} slug={slug} size="lg" />

            {canEdit && (
                <>
                    <div className="ole-actions">
                        {/* A real <input type="file"> inside the label — visually hidden, not
                            removed, so it stays focusable and a keyboard user gets the same
                            control instead of a button that does nothing. */}
                        <label className="ole-btn" title="PNG, JPEG or WebP · 2 MB max">
                            <ImageUp aria-hidden />
                            {hasLogo ? 'Replace' : 'Add logo'}
                            <input
                                ref={input}
                                type="file"
                                className="sr-only"
                                accept={ACCEPT}
                                onChange={upload}
                                disabled={form.processing}
                            />
                        </label>

                        {hasLogo && (
                            <button
                                type="button"
                                className="ole-btn is-danger"
                                onClick={() =>
                                    router.delete(`/organizations/${slug}/logo`, {
                                        preserveScroll: true,
                                    })
                                }
                                disabled={form.processing}
                                aria-label="Remove logo"
                            >
                                <Trash2 aria-hidden />
                            </button>
                        )}
                    </div>

                    {/* Only the rejection gets a line of its own. The constraints live in the
                        control's tooltip instead: a permanent "PNG, JPEG or WebP · 2 MB max" under
                        every organization profile is a caption on something that explains itself
                        (§5 rule 15), and it was making the identity card a third taller. */}
                    {form.errors.logo !== undefined && (
                        <span className="ole-hint is-error">{form.errors.logo}</span>
                    )}
                </>
            )}
        </div>
    );
}
