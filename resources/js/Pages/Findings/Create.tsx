import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CircleCheckBig,
    ClipboardList,
    FileText,
    Route,
    ShieldCheck,
    TriangleAlert,
} from 'lucide-react';
import type { FormEvent } from 'react';

import {
    FINDING_FORM_DEFAULTS,
    FindingFormFields,
    type FindingFormData,
    type FindingFormOptions,
} from '@/Components/findings/FindingFormFields';
import { AppLayout } from '@/Layouts/AppLayout';

type CreateProps = FindingFormOptions;

/** The closed loop, in the order the engine actually enforces it. */
const LOOP = [
    {
        icon: TriangleAlert,
        tone: 'danger',
        title: 'Raised and assigned',
        text: 'The owner gets a task and an in-app notification the moment you save.',
    },
    {
        icon: Route,
        tone: 'warn',
        title: 'Corrective action added',
        text: 'Root cause and plan. Adding the first one moves the finding to in progress.',
    },
    {
        icon: FileText,
        tone: 'info',
        title: 'Evidence attached',
        text: 'A finding cannot close without at least one live evidence file.',
    },
    {
        icon: CircleCheckBig,
        tone: 'ok',
        title: 'Verified and closed',
        text: 'One manager or admin verifies the implemented action and closes it — no approval chain.',
    },
] as const;

/**
 * Raise a finding — the form from `designs/23_findings.html`'s raise modal, as a page.
 *
 * It posts the same payload `StoreFindingRequest` validates and nothing else: the SLA due date is
 * derived from the severity server-side, and evidence is attached from the finding itself once it
 * exists. The server re-checks `add` against the chosen department, so the department list here is
 * a convenience, not the control.
 */
export default function Create({ managementSystems, departments, users, severities }: CreateProps) {
    const form = useForm<FindingFormData>(FINDING_FORM_DEFAULTS);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/findings');
    }

    return (
        <AppLayout breadcrumbs={[{ label: 'Findings', href: '/findings' }, { label: 'Raise finding' }]}>
            <Head title="Raise finding" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Raise finding</div>
                    <div className="page-subtitle">
                        Record a non-conformity against a management system, and hand it to the person
                        who will close it.
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="toolbar-btn" href="/findings">
                        <ArrowLeft aria-hidden /> All findings
                    </Link>
                </div>
            </div>

            <div className="grid-2">
                <form onSubmit={submit} noValidate>
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ClipboardList />
                                    </span>
                                    The finding
                                </div>
                                <div className="subtitle">
                                    What was observed, against which requirement, and who owns closing it
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <FindingFormFields
                                form={form}
                                options={{ managementSystems, departments, users, severities }}
                                idPrefix="finding"
                            />
                        </div>
                    </div>

                    <div className="wizard-foot">
                        <Link className="btn-secondary" href="/findings">
                            Cancel
                        </Link>
                        <button type="submit" className="btn-add" disabled={form.processing}>
                            <TriangleAlert aria-hidden />
                            {form.processing ? 'Raising…' : 'Raise finding'}
                        </button>
                    </div>
                </form>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Route />
                                    </span>
                                    What happens after you save
                                </div>
                                <div className="subtitle">
                                    The loop the system enforces, in order
                                </div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            {LOOP.map((step) => (
                                <div className="list-row" key={step.title}>
                                    <div className={`sq-ic ${step.tone}`} aria-hidden>
                                        <step.icon />
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">{step.title}</div>
                                        <div className="lr-sub">{step.text}</div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="note">
                        <ShieldCheck aria-hidden />
                        <div>
                            A finding is part of the audit record. It is never deleted — a mistaken one
                            is closed or reopened, and every step is stamped with who did it and when.
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
