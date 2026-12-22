import type { InertiaFormProps } from '@inertiajs/react';
import { Info } from 'lucide-react';

import type { FindingSeverity, SeverityOption } from '@/types';

/** Exactly the fields `StoreFindingRequest` accepts — nothing more is sent, nothing less. */
export type FindingFormData = {
    title: string;
    severity: FindingSeverity | '';
    management_system_id: number | '';
    department_id: number | '';
    owner_id: number | '';
    clause_ref: string;
    description: string;
};

export const FINDING_FORM_DEFAULTS: FindingFormData = {
    title: '',
    severity: '',
    management_system_id: '',
    department_id: '',
    owner_id: '',
    clause_ref: '',
    description: '',
};

interface Option {
    id: number;
    name: string;
}

/** The option lists `FindingController::formOptions()` returns for the raise form. */
export interface FindingFormOptions {
    managementSystems: Option[];
    departments: Option[];
    users: Option[];
    severities: SeverityOption[];
}

interface FindingFormFieldsProps {
    form: InertiaFormProps<FindingFormData>;
    options: FindingFormOptions;
    /** Namespaces the control ids so the page form and a modal can coexist. */
    idPrefix: string;
}

/**
 * The raise-a-finding fields (`designs/23_findings.html`, the "raise" modal), shared by the
 * standalone `Findings/Create` page and any dialog that posts the same payload.
 *
 * Two fields the mockup shows are deliberately absent. **Due date** is not an input: the server
 * derives it from the severity (`CreateFindingAction` — Major 30 / Minor 60 / Info 90 days), and
 * offering a box the request would ignore is worse than explaining the rule. **Evidence** is
 * attached from the finding's own page after it exists, because `evidence_files` is parented to a
 * finding and the create request accepts no upload.
 */
export function FindingFormFields({ form, options, idPrefix }: FindingFormFieldsProps) {
    const id = (name: string) => `${idPrefix}_${name}`;

    return (
        <>
            <div className="form-field">
                <label htmlFor={id('title')}>
                    What was observed <span className="req">*</span>
                </label>
                <input
                    id={id('title')}
                    className={`form-input${form.errors.title ? ' error' : ''}`}
                    placeholder="e.g. Measuring instruments overdue for calibration"
                    value={form.data.title}
                    onChange={(event) => form.setData('title', event.target.value)}
                    aria-invalid={Boolean(form.errors.title)}
                />
                {form.errors.title ? (
                    <div className="field-error">{form.errors.title}</div>
                ) : (
                    <div className="field-hint">
                        State what was actually observed, in one sentence — not the judgement of it.
                    </div>
                )}
            </div>

            <div className="form-row">
                <div className="form-field">
                    <label htmlFor={id('severity')}>
                        Severity <span className="req">*</span>
                    </label>
                    <select
                        id={id('severity')}
                        className={`form-select${form.errors.severity ? ' error' : ''}`}
                        value={form.data.severity}
                        onChange={(event) =>
                            form.setData('severity', event.target.value as FindingSeverity | '')
                        }
                        aria-invalid={Boolean(form.errors.severity)}
                    >
                        <option value="">Select a severity…</option>
                        {options.severities.map((severity) => (
                            <option key={severity.value} value={severity.value}>
                                {severity.label}
                            </option>
                        ))}
                    </select>
                    {form.errors.severity ? (
                        <div className="field-error">{form.errors.severity}</div>
                    ) : (
                        <div className="field-hint">
                            Sets the due date: Major closes in 30 days, Minor in 60, Info in 90.
                        </div>
                    )}
                </div>

                <div className="form-field">
                    <label htmlFor={id('clause_ref')}>Clause reference</label>
                    <input
                        id={id('clause_ref')}
                        className={`form-input ltr${form.errors.clause_ref ? ' error' : ''}`}
                        placeholder="8.5"
                        value={form.data.clause_ref}
                        onChange={(event) => form.setData('clause_ref', event.target.value)}
                        aria-invalid={Boolean(form.errors.clause_ref)}
                    />
                    {form.errors.clause_ref ? (
                        <div className="field-error">{form.errors.clause_ref}</div>
                    ) : (
                        <div className="field-hint">The requirement this finding is raised against.</div>
                    )}
                </div>
            </div>

            <div className="form-row">
                <div className="form-field">
                    <label htmlFor={id('management_system_id')}>
                        Management system <span className="req">*</span>
                    </label>
                    <select
                        id={id('management_system_id')}
                        className={`form-select${form.errors.management_system_id ? ' error' : ''}`}
                        value={form.data.management_system_id}
                        onChange={(event) =>
                            form.setData(
                                'management_system_id',
                                event.target.value === '' ? '' : Number(event.target.value),
                            )
                        }
                        aria-invalid={Boolean(form.errors.management_system_id)}
                    >
                        <option value="">Select a system…</option>
                        {options.managementSystems.map((system) => (
                            <option key={system.id} value={system.id}>
                                {system.name}
                            </option>
                        ))}
                    </select>
                    {form.errors.management_system_id && (
                        <div className="field-error">{form.errors.management_system_id}</div>
                    )}
                </div>

                <div className="form-field">
                    <label htmlFor={id('department_id')}>
                        Department <span className="req">*</span>
                    </label>
                    <select
                        id={id('department_id')}
                        className={`form-select${form.errors.department_id ? ' error' : ''}`}
                        value={form.data.department_id}
                        onChange={(event) =>
                            form.setData(
                                'department_id',
                                event.target.value === '' ? '' : Number(event.target.value),
                            )
                        }
                        aria-invalid={Boolean(form.errors.department_id)}
                    >
                        <option value="">Select a department…</option>
                        {options.departments.map((department) => (
                            <option key={department.id} value={department.id}>
                                {department.name}
                            </option>
                        ))}
                    </select>
                    {form.errors.department_id ? (
                        <div className="field-error">{form.errors.department_id}</div>
                    ) : (
                        <div className="field-hint">
                            You can only raise a finding in a department you may add to.
                        </div>
                    )}
                </div>
            </div>

            <div className="form-field">
                <label htmlFor={id('owner_id')}>
                    Owner responsible for closing it <span className="req">*</span>
                </label>
                <select
                    id={id('owner_id')}
                    className={`form-select${form.errors.owner_id ? ' error' : ''}`}
                    value={form.data.owner_id}
                    onChange={(event) =>
                        form.setData('owner_id', event.target.value === '' ? '' : Number(event.target.value))
                    }
                    aria-invalid={Boolean(form.errors.owner_id)}
                >
                    <option value="">Select an owner…</option>
                    {options.users.map((user) => (
                        <option key={user.id} value={user.id}>
                            {user.name}
                        </option>
                    ))}
                </select>
                {form.errors.owner_id && <div className="field-error">{form.errors.owner_id}</div>}
            </div>

            <div className="form-field">
                <label htmlFor={id('description')}>Description</label>
                <textarea
                    id={id('description')}
                    rows={3}
                    className={`form-textarea${form.errors.description ? ' error' : ''}`}
                    placeholder="What was observed, where, when, and against which requirement."
                    value={form.data.description}
                    onChange={(event) => form.setData('description', event.target.value)}
                    aria-invalid={Boolean(form.errors.description)}
                />
                {form.errors.description && <div className="field-error">{form.errors.description}</div>}
            </div>

            <div className="note info">
                <Info aria-hidden />
                <div>
                    Saving assigns the owner a <b>task</b> and notifies them in their workspace, so a
                    finding never sits without someone following it up.
                </div>
            </div>
        </>
    );
}
