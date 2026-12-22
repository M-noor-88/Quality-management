import { useId } from 'react';

interface ToggleRowProps {
    label: string;
    /** The one-line explanation under the label. */
    description?: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    disabled?: boolean;
    name?: string;
}

/**
 * The design system's labelled switch (design-system.css §11) — a label/description block
 * on one side, the track on the other.
 *
 * The whole row is one `<label>`, so the text *and* the track are hit targets — the mockup
 * labels only the track, which leaves the text inert and the control unnamed. The input
 * then takes its accessible name from the label line alone and the explanation through
 * `aria-describedby`, so a screen reader announces "Keep me signed in, checkbox" and the
 * detail after it, rather than reading the whole paragraph as the control's name.
 *
 * `qms-bridge.css` restores keyboard focus to the input, which the design hides outright
 * with `display: none`.
 */
export function ToggleRow({
    label,
    description,
    checked,
    onChange,
    disabled = false,
    name,
}: ToggleRowProps) {
    const id = useId();
    const labelId = `${id}-label`;
    const descriptionId = `${id}-description`;

    return (
        <label className="toggle-row" htmlFor={id}>
            <span className="toggle-row-text">
                <span className="lbl" id={labelId}>
                    {label}
                </span>
                {description && (
                    <span className="desc" id={descriptionId}>
                        {description}
                    </span>
                )}
            </span>

            <span className="toggle-switch">
                <input
                    id={id}
                    name={name}
                    type="checkbox"
                    checked={checked}
                    disabled={disabled}
                    aria-labelledby={labelId}
                    aria-describedby={description ? descriptionId : undefined}
                    onChange={(event) => onChange(event.target.checked)}
                />
                <span className="ts-track" />
            </span>
        </label>
    );
}
