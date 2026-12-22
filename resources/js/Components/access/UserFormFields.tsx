interface Option {
    id: number;
    name: string;
}

/**
 * The role picker — a `.form-select` from the design system.
 *
 * The role is the *what*: it carries a fixed permission set (Anchor §8.4), so there is nothing
 * per-person to configure beyond picking one.
 */
export function RoleSelect({
    roles,
    value,
    error,
    onChange,
}: {
    roles: Option[];
    value: number | '';
    error?: string;
    onChange: (value: number) => void;
}) {
    return (
        <div className="form-field">
            <label htmlFor="role_id">
                Role <span className="req">*</span>
            </label>
            <select
                id="role_id"
                className={`form-select${error ? ' error' : ''}`}
                value={value}
                onChange={(e) => onChange(Number(e.target.value))}
                aria-invalid={Boolean(error)}
            >
                <option value="" disabled>
                    Select a role
                </option>
                {roles.map((role) => (
                    <option key={role.id} value={role.id}>
                        {role.name}
                    </option>
                ))}
            </select>
            {error ? (
                <div className="field-error">{error}</div>
            ) : (
                <div className="field-hint">
                    The role decides what this person may do — raise findings, approve them, close
                    them, or only read.
                </div>
            )}
        </div>
    );
}

/**
 * Department scope as accessible checkboxes (the M:N RBAC scope) — the *where*.
 *
 * Kept as real checkboxes rather than the mockup's single-department `<select>`: the schema is
 * many-to-many and a manager covering two departments is a normal case.
 */
export function DepartmentPicker({
    departments,
    selected,
    onToggle,
}: {
    departments: Option[];
    selected: number[];
    onToggle: (id: number, checked: boolean) => void;
}) {
    return (
        <div className="form-field">
            <label htmlFor="department-scope">Departments</label>
            {departments.length === 0 ? (
                <div className="field-hint">
                    No departments exist yet. Add one under Settings → Departments first — a non-admin
                    with no department can see nothing.
                </div>
            ) : (
                <>
                    <div
                        id="department-scope"
                        className="grid gap-2 sm:grid-cols-2"
                        style={{
                            border: '1px solid var(--line-soft)',
                            borderRadius: 12,
                            padding: 12,
                            background: 'var(--bg-2)',
                        }}
                    >
                        {departments.map((department) => (
                            <label
                                key={department.id}
                                style={{
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: 8,
                                    fontSize: 13,
                                    color: 'var(--ink)',
                                    cursor: 'pointer',
                                }}
                            >
                                <input
                                    type="checkbox"
                                    checked={selected.includes(department.id)}
                                    onChange={(e) => onToggle(department.id, e.target.checked)}
                                />
                                {department.name}
                            </label>
                        ))}
                    </div>
                    <div className="field-hint">
                        Leave every box unticked only for an administrator — they are not
                        department-scoped.
                    </div>
                </>
            )}
        </div>
    );
}
