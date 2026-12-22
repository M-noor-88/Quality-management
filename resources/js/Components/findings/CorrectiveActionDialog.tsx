import { useForm } from '@inertiajs/react';
import { Info, Plus } from 'lucide-react';
import { useId, useState, type FormEvent } from 'react';

import { Modal } from '@/Components/ui/Modal';

interface Option {
    id: number;
    name: string;
}

/**
 * Add a corrective action (CAPA) to a finding — owner, target date, root cause and plan.
 *
 * Assigning it generates a task and an in-app notification for the owner, and raising the first
 * one moves an open or reopened finding to `in_progress`; both are done by the engine, not here.
 * Only rendered when `FindingData` says the user may add one — the controller re-checks.
 */
export function CorrectiveActionDialog({ findingId, users }: { findingId: number; users: Option[] }) {
    const [open, setOpen] = useState(false);
    const formId = useId();
    const form = useForm<{
        owner_id: number | '';
        root_cause: string;
        action_plan: string;
        target_date: string;
    }>({ owner_id: '', root_cause: '', action_plan: '', target_date: '' });

    function close() {
        setOpen(false);
        form.clearErrors();
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(`/findings/${findingId}/corrective-actions`, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    }

    return (
        <>
            <button type="button" className="toolbar-btn" onClick={() => setOpen(true)}>
                <Plus aria-hidden /> Add corrective action
            </button>

            <Modal
                open={open}
                onClose={close}
                title="Add corrective action"
                footer={
                    <>
                        <button type="button" className="btn-secondary" onClick={close}>
                            Cancel
                        </button>
                        <button type="submit" form={formId} className="btn-add" disabled={form.processing}>
                            {form.processing ? 'Adding…' : 'Add corrective action'}
                        </button>
                    </>
                }
            >
                <form id={formId} onSubmit={submit} noValidate>
                    <div className="form-row">
                        <div className="form-field">
                            <label htmlFor="capa_owner">
                                Owner <span className="req">*</span>
                            </label>
                            <select
                                id="capa_owner"
                                className={`form-select${form.errors.owner_id ? ' error' : ''}`}
                                value={form.data.owner_id}
                                onChange={(event) =>
                                    form.setData(
                                        'owner_id',
                                        event.target.value === '' ? '' : Number(event.target.value),
                                    )
                                }
                                aria-invalid={Boolean(form.errors.owner_id)}
                            >
                                <option value="">Select an owner…</option>
                                {users.map((user) => (
                                    <option key={user.id} value={user.id}>
                                        {user.name}
                                    </option>
                                ))}
                            </select>
                            {form.errors.owner_id && (
                                <div className="field-error">{form.errors.owner_id}</div>
                            )}
                        </div>

                        <div className="form-field">
                            <label htmlFor="capa_target_date">Target date</label>
                            <input
                                id="capa_target_date"
                                type="date"
                                className={`form-input ltr${form.errors.target_date ? ' error' : ''}`}
                                value={form.data.target_date}
                                onChange={(event) => form.setData('target_date', event.target.value)}
                                aria-invalid={Boolean(form.errors.target_date)}
                            />
                            {form.errors.target_date ? (
                                <div className="field-error">{form.errors.target_date}</div>
                            ) : (
                                <div className="field-hint">
                                    When the owner expects the action to be in place.
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="form-field">
                        <label htmlFor="capa_root_cause">Root cause</label>
                        <textarea
                            id="capa_root_cause"
                            rows={2}
                            className={`form-textarea${form.errors.root_cause ? ' error' : ''}`}
                            placeholder="Why it happened — not what happened."
                            value={form.data.root_cause}
                            onChange={(event) => form.setData('root_cause', event.target.value)}
                            aria-invalid={Boolean(form.errors.root_cause)}
                        />
                        {form.errors.root_cause && (
                            <div className="field-error">{form.errors.root_cause}</div>
                        )}
                    </div>

                    <div className="form-field">
                        <label htmlFor="capa_action_plan">Action plan</label>
                        <textarea
                            id="capa_action_plan"
                            rows={4}
                            className={`form-textarea${form.errors.action_plan ? ' error' : ''}`}
                            placeholder="The steps that remove the cause, in order."
                            value={form.data.action_plan}
                            onChange={(event) => form.setData('action_plan', event.target.value)}
                            aria-invalid={Boolean(form.errors.action_plan)}
                        />
                        {form.errors.action_plan && (
                            <div className="field-error">{form.errors.action_plan}</div>
                        )}
                    </div>

                    <div className="note info">
                        <Info aria-hidden />
                        <div>
                            The owner gets a <b>task</b> and a notification. The finding can only reach
                            verification once every corrective action on it is marked implemented.
                        </div>
                    </div>
                </form>
            </Modal>
        </>
    );
}
