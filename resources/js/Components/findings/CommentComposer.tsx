import { useForm } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { type FormEvent } from 'react';

/**
 * The shared comment box on a finding thread. Posts to the given URL — the tenant finding page
 * (`/findings/{id}/comments`) for an org reply, or the Console consultation route for a
 * consultant. Inertia partial-reloads on success, so the new comment appears without a full
 * navigation.
 */
export function CommentComposer({ postUrl, label = 'Post comment' }: { postUrl: string; label?: string }) {
    const form = useForm<{ body: string }>({ body: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post(postUrl, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <form onSubmit={submit} noValidate style={{ marginTop: 14 }}>
            <div className="form-field">
                <label htmlFor="comment_body" className="sr-only">
                    Add a comment
                </label>
                <textarea
                    id="comment_body"
                    rows={3}
                    className={`form-textarea${form.errors.body ? ' error' : ''}`}
                    placeholder="Add a comment…"
                    value={form.data.body}
                    onChange={(e) => form.setData('body', e.target.value)}
                    aria-invalid={Boolean(form.errors.body)}
                />
                {form.errors.body && <div className="field-error">{form.errors.body}</div>}
            </div>
            <div className="mt-3 flex justify-end">
                <button
                    type="submit"
                    className="btn-add"
                    disabled={form.processing || form.data.body.trim() === ''}
                >
                    <Send aria-hidden />
                    {label}
                </button>
            </div>
        </form>
    );
}
