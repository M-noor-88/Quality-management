import { useForm } from '@inertiajs/react';
import { Lock, Plus, X } from 'lucide-react';
import { type FormEvent, useState } from 'react';

import { FieldInput } from '@/Components/forms/FieldInput';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/Components/ui/sheet';
import { Switch } from '@/Components/ui/switch';
import { FIELD_TYPES, slugifyTechnicalName, supportsAllowedValues, supportsMinMax } from '@/lib/fields';
import type { FieldNode, FieldType, FieldValidationRules, FieldValue } from '@/types';

interface FieldEditorProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    activityId: number;
    /** The field being edited, or null to create a new one. */
    field: FieldNode | null;
}

interface FieldForm {
    name: string;
    technical_name: string;
    type: FieldType;
    is_required: boolean;
    requires_evidence: boolean;
    show_in_dashboard: boolean;
    show_in_report: boolean;
    min: number | '';
    max: number | '';
    allowed_values: string[];
    [key: string]: FieldValue | string[];
}

const TOGGLES: { key: 'is_required' | 'requires_evidence' | 'show_in_dashboard' | 'show_in_report'; label: string; hint: string }[] = [
    { key: 'is_required', label: 'Required', hint: 'Users must fill this in.' },
    { key: 'requires_evidence', label: 'Requires evidence', hint: 'A file must back the value.' },
    { key: 'show_in_dashboard', label: 'Show in dashboards', hint: 'Available as a chart source.' },
    { key: 'show_in_report', label: 'Show in reports', hint: 'Included in exports.' },
];

/**
 * The field editor (Sheet). Mounted fresh per open (keyed by the parent), so it seeds from
 * the field once. Renders a LIVE PREVIEW using the real FieldInput, and locks the type when
 * the field already has saved data (R19).
 *
 * The **technical name** is an editable input, not a read-only preview: it is the identifier
 * formulas type after `@`, and slugging it from the display name only produces something usable
 * for a Latin name — an Arabic one transliterates (`رقم الخلطة` → `rkm_alkhlt`). It auto-fills
 * from the name until the author edits it, then stops following. It is settable at **creation
 * only**; on an existing field it is locked, because formulas reference it by name.
 */
export function FieldEditor({ open, onOpenChange, activityId, field }: FieldEditorProps) {
    const locked = field?.hasValues ?? false;
    const nameLocked = field !== null;

    const form = useForm<FieldForm>({
        name: field?.name ?? '',
        technical_name: field?.technicalName ?? '',
        type: field?.type ?? 'text',
        is_required: field?.isRequired ?? false,
        requires_evidence: field?.requiresEvidence ?? false,
        show_in_dashboard: field?.showInDashboard ?? false,
        show_in_report: field?.showInReport ?? false,
        min: field?.validationRules.min ?? '',
        max: field?.validationRules.max ?? '',
        allowed_values: field?.validationRules.allowed_values ?? [],
    });

    const [previewValue, setPreviewValue] = useState<FieldValue>(null);
    const [chip, setChip] = useState('');
    // Once the author types a technical name of their own, the display name stops driving it.
    const [technicalNameDirty, setTechnicalNameDirty] = useState(nameLocked);

    const { type } = form.data;

    function setName(next: string) {
        if (technicalNameDirty) {
            form.setData('name', next);

            return;
        }
        form.setData((data) => ({ ...data, name: next, technical_name: slugifyTechnicalName(next) }));
    }

    function setTechnicalName(next: string) {
        setTechnicalNameDirty(true);
        form.setData('technical_name', next);
    }

    const previewRules: FieldValidationRules = {
        ...(supportsMinMax(type)
            ? { min: form.data.min === '' ? undefined : Number(form.data.min), max: form.data.max === '' ? undefined : Number(form.data.max) }
            : {}),
        ...(supportsAllowedValues(type) ? { allowed_values: form.data.allowed_values } : {}),
    };

    function setType(next: FieldType) {
        if (locked) return;
        form.setData('type', next);
        setPreviewValue(null);
    }

    function addChip() {
        const value = chip.trim();
        if (value !== '' && !form.data.allowed_values.includes(value)) {
            form.setData('allowed_values', [...form.data.allowed_values, value]);
        }
        setChip('');
    }

    function removeChip(value: string) {
        form.setData(
            'allowed_values',
            form.data.allowed_values.filter((v) => v !== value),
        );
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        form.transform((data) => ({
            name: data.name,
            // Blank means "slug one for me" — the server owns that fallback. On update this is
            // dropped by UpdateFieldRequest, which does not list the key: an existing field's
            // technical name is immutable because formulas and reports reference it.
            technical_name: data.technical_name.trim() === '' ? null : data.technical_name.trim(),
            type: data.type,
            is_required: data.is_required,
            requires_evidence: data.requires_evidence,
            show_in_dashboard: data.show_in_dashboard,
            show_in_report: data.show_in_report,
            min: supportsMinMax(data.type) && data.min !== '' ? Number(data.min) : null,
            max: supportsMinMax(data.type) && data.max !== '' ? Number(data.max) : null,
            allowed_values: supportsAllowedValues(data.type) ? data.allowed_values : [],
        }));

        const options = { preserveScroll: true, preserveState: true, onSuccess: () => onOpenChange(false) };
        if (field) {
            form.put(`/structure/fields/${field.id}`, options);
        } else {
            form.post(`/structure/activities/${activityId}/fields`, options);
        }
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
                <SheetHeader>
                    <SheetTitle>{field ? 'Edit field' : 'New field'}</SheetTitle>
                    <SheetDescription>Define how this value is entered and validated.</SheetDescription>
                </SheetHeader>

                <form onSubmit={submit} className="space-y-5 px-4 pb-6" noValidate>
                    <div className="space-y-1.5">
                        <Label htmlFor="field-name">Name</Label>
                        <Input
                            id="field-name"
                            value={form.data.name}
                            onChange={(e) => setName(e.target.value)}
                            placeholder="Number of audits"
                            aria-invalid={Boolean(form.errors.name)}
                        />
                        {form.errors.name && <p className="text-xs text-destructive">{form.errors.name}</p>}
                        <p className="text-xs text-muted-foreground">
                            What people see on the entry form. It can be in any language.
                        </p>
                    </div>

                    <div className="space-y-1.5">
                        <div className="flex items-center justify-between">
                            <Label htmlFor="field-technical-name">Technical name</Label>
                            {nameLocked && (
                                <Badge variant="warning">
                                    <Lock className="mr-1 size-3" aria-hidden />
                                    Fixed
                                </Badge>
                            )}
                        </div>
                        <Input
                            id="field-technical-name"
                            className="font-mono"
                            value={form.data.technical_name}
                            disabled={nameLocked}
                            onChange={(e) => setTechnicalName(e.target.value)}
                            placeholder="batch_no"
                            aria-invalid={Boolean(form.errors.technical_name)}
                        />
                        {form.errors.technical_name ? (
                            <p className="text-xs text-destructive">{form.errors.technical_name}</p>
                        ) : (
                            <p className="text-xs text-muted-foreground">
                                {nameLocked
                                    ? 'Fixed after creation — formulas and reports reference this field by it.'
                                    : 'The identifier formulas use after @. Lowercase letters, digits and underscores. Leave it empty and one is generated from the name.'}
                            </p>
                        )}
                    </div>

                    <div className="space-y-1.5">
                        <div className="flex items-center justify-between">
                            <Label htmlFor="field-type">Type</Label>
                            {locked && (
                                <Badge variant="warning">
                                    <Lock className="mr-1 size-3" aria-hidden />
                                    Type locked
                                </Badge>
                            )}
                        </div>
                        <select
                            id="field-type"
                            value={type}
                            disabled={locked}
                            onChange={(e) => setType(e.target.value as FieldType)}
                            className="flex h-9 w-full rounded-md border border-input bg-card px-3 py-1 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {FIELD_TYPES.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                        {form.errors.type && <p className="text-xs text-destructive">{form.errors.type}</p>}
                        {locked && (
                            <p className="text-xs text-muted-foreground">
                                This field already has saved data, so its type cannot change.
                            </p>
                        )}
                    </div>

                    <div className="space-y-3 rounded-md border border-border p-3">
                        {TOGGLES.map((toggle) => (
                            <div key={toggle.key} className="flex items-center justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="text-sm font-medium text-foreground">{toggle.label}</p>
                                    <p className="text-xs text-muted-foreground">{toggle.hint}</p>
                                </div>
                                <Switch
                                    checked={Boolean(form.data[toggle.key])}
                                    onCheckedChange={(checked) => form.setData(toggle.key, checked)}
                                    aria-label={toggle.label}
                                />
                            </div>
                        ))}
                    </div>

                    {supportsMinMax(type) && (
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="field-min">Min</Label>
                                <Input
                                    id="field-min"
                                    type="number"
                                    value={form.data.min === '' ? '' : String(form.data.min)}
                                    onChange={(e) => form.setData('min', e.target.value === '' ? '' : Number(e.target.value))}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="field-max">Max</Label>
                                <Input
                                    id="field-max"
                                    type="number"
                                    value={form.data.max === '' ? '' : String(form.data.max)}
                                    onChange={(e) => form.setData('max', e.target.value === '' ? '' : Number(e.target.value))}
                                />
                            </div>
                        </div>
                    )}

                    {supportsAllowedValues(type) && (
                        <div className="space-y-1.5">
                            <Label htmlFor="field-allowed">Allowed values</Label>
                            <div className="flex gap-2">
                                <Input
                                    id="field-allowed"
                                    value={chip}
                                    onChange={(e) => setChip(e.target.value)}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            e.preventDefault();
                                            addChip();
                                        }
                                    }}
                                    placeholder="Add an option and press Enter"
                                />
                                <Button type="button" variant="outline" onClick={addChip}>
                                    <Plus />
                                    Add
                                </Button>
                            </div>
                            <div className="flex flex-wrap gap-1.5 pt-1">
                                {form.data.allowed_values.map((option) => (
                                    <span
                                        key={option}
                                        className="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 text-xs"
                                    >
                                        {option}
                                        <button
                                            type="button"
                                            aria-label={`Remove ${option}`}
                                            onClick={() => removeChip(option)}
                                            className="text-muted-foreground hover:text-destructive"
                                        >
                                            <X className="size-3" />
                                        </button>
                                    </span>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="space-y-1.5 rounded-md border border-dashed border-border bg-muted/30 p-3">
                        <Label htmlFor="field-preview" className="text-xs uppercase tracking-wide text-muted-foreground">
                            Live preview
                        </Label>
                        <p className="text-sm font-medium text-foreground">
                            {form.data.name || 'Untitled field'}
                            {form.data.is_required && <span className="ml-0.5 text-destructive">*</span>}
                        </p>
                        <FieldInput
                            id="field-preview"
                            type={type}
                            value={previewValue}
                            onChange={setPreviewValue}
                            rules={previewRules}
                        />
                    </div>

                    <SheetFooter>
                        <Button type="submit" disabled={form.processing}>
                            {field ? 'Save changes' : 'Add field'}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    );
}
