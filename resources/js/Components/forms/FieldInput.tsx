import { Paperclip } from 'lucide-react';

import type { FieldType, FieldValidationRules, FieldValue } from '@/types';

export interface FieldInputProps {
    type: FieldType;
    value: FieldValue;
    onChange: (value: FieldValue) => void;
    id?: string;
    rules?: FieldValidationRules;
    required?: boolean;
    disabled?: boolean;
    /** Set when the field failed validation — paints the design's danger border. */
    invalid?: boolean;
}

/**
 * The single source of truth for how every field type renders as an end-user input — the exact
 * control the data-entry form and the field editor's live preview both show, built from the
 * design system's `.form-input` / `.form-select` / `.toggle-switch` classes.
 *
 * Every control is labelled by its `id` from the caller's `<label htmlFor>`, so an activity's
 * own field name is the control's accessible name — there is no generic "Toggle value" here.
 */
export function FieldInput({
    type,
    value,
    onChange,
    id,
    rules,
    required,
    disabled,
    invalid = false,
}: FieldInputProps) {
    const inputClass = `form-input${invalid ? ' error' : ''}`;

    switch (type) {
        case 'number':
            return (
                <input
                    id={id}
                    type="number"
                    inputMode="decimal"
                    className={inputClass}
                    required={required}
                    disabled={disabled}
                    min={rules?.min}
                    max={rules?.max}
                    aria-invalid={invalid || undefined}
                    value={value === null || value === undefined ? '' : String(value)}
                    onChange={(e) =>
                        onChange(e.target.value === '' ? null : Number(e.target.value))
                    }
                />
            );

        case 'percentage':
            return (
                <div style={{ position: 'relative' }}>
                    <input
                        id={id}
                        type="number"
                        inputMode="decimal"
                        className={inputClass}
                        style={{ paddingInlineEnd: 34 }}
                        required={required}
                        disabled={disabled}
                        min={rules?.min ?? 0}
                        max={rules?.max ?? 100}
                        aria-invalid={invalid || undefined}
                        value={value === null || value === undefined ? '' : String(value)}
                        onChange={(e) =>
                            onChange(e.target.value === '' ? null : Number(e.target.value))
                        }
                    />
                    <span
                        aria-hidden
                        style={{
                            position: 'absolute',
                            insetInlineEnd: 14,
                            top: 0,
                            bottom: 0,
                            display: 'grid',
                            placeItems: 'center',
                            fontSize: 13,
                            color: 'var(--muted)',
                            pointerEvents: 'none',
                        }}
                    >
                        %
                    </span>
                </div>
            );

        case 'text':
            return (
                <input
                    id={id}
                    type="text"
                    className={inputClass}
                    required={required}
                    disabled={disabled}
                    aria-invalid={invalid || undefined}
                    value={typeof value === 'string' ? value : ''}
                    onChange={(e) => onChange(e.target.value)}
                />
            );

        case 'date':
            return (
                <input
                    id={id}
                    type="date"
                    className={inputClass}
                    required={required}
                    disabled={disabled}
                    aria-invalid={invalid || undefined}
                    value={typeof value === 'string' ? value : ''}
                    onChange={(e) => onChange(e.target.value === '' ? null : e.target.value)}
                />
            );

        case 'dropdown':
            return (
                <select
                    id={id}
                    className={`form-select${invalid ? ' error' : ''}`}
                    required={required}
                    disabled={disabled}
                    aria-invalid={invalid || undefined}
                    value={typeof value === 'string' ? value : ''}
                    onChange={(e) => onChange(e.target.value === '' ? null : e.target.value)}
                >
                    <option value="">Select…</option>
                    {(rules?.allowed_values ?? []).map((option) => (
                        <option key={option} value={option}>
                            {option}
                        </option>
                    ))}
                </select>
            );

        case 'boolean':
            // The wrapper is a <label>, as it is in all 14 switches across the mockups. It has to
            // be: `qms-bridge.css` hides the checkbox visually so the 40x22 track is the only
            // thing a user can aim at, and a <span> wrapper leaves that click nothing to activate.
            // Wrapping the caption too makes the whole control one hit target; `aria-hidden` keeps
            // it out of the accessible name, which the field's own <label htmlFor> already sets.
            return (
                <label style={{ display: 'inline-flex', alignItems: 'center', gap: 10 }}>
                    <span className="toggle-switch">
                        <input
                            id={id}
                            type="checkbox"
                            role="switch"
                            checked={value === true}
                            disabled={disabled}
                            onChange={(e) => onChange(e.target.checked)}
                        />
                        <span className="ts-track" />
                    </span>
                    <span
                        aria-hidden
                        style={{ fontSize: 12.5, fontWeight: 600, color: 'var(--ink-soft)' }}
                    >
                        {value === true ? 'Yes' : 'No'}
                    </span>
                </label>
            );

        case 'file':
            return (
                <div className="note">
                    <Paperclip aria-hidden />
                    <div>A file is attached during data entry, on the record itself.</div>
                </div>
            );
    }
}

/** Functional accessor mirroring the previous project's API. */
export function getFieldInput(props: FieldInputProps) {
    return <FieldInput {...props} />;
}
