import type { FieldType } from '@/types';

/** Type metadata for the editor's type picker (labels mirror the backend FieldType enum). */
export const FIELD_TYPES: { value: FieldType; label: string }[] = [
    { value: 'number', label: 'Number' },
    { value: 'percentage', label: 'Percentage' },
    { value: 'text', label: 'Text' },
    { value: 'date', label: 'Date' },
    { value: 'dropdown', label: 'Dropdown' },
    { value: 'boolean', label: 'Yes / No' },
    { value: 'file', label: 'File' },
];

const MIN_MAX: FieldType[] = ['number', 'percentage'];

/** Numeric range (min/max) applies — mirrors FieldType::supportsMinMax(). */
export function supportsMinMax(type: FieldType): boolean {
    return MIN_MAX.includes(type);
}

/** A fixed list of allowed values applies — mirrors FieldType::supportsAllowedValues(). */
export function supportsAllowedValues(type: FieldType): boolean {
    return type === 'dropdown';
}

/**
 * Prefills the technical-name input from a display name. The author can overwrite it, and the
 * server settles the final value (incl. `_2`/`_3` disambiguation) on save.
 *
 * Returns **an empty string** when the name yields no Latin characters — an Arabic or Chinese
 * name has no slug this function can honestly produce. It deliberately does not guess: the input
 * is left empty so the author types the identifier they actually want (`batch_no`), and a blank
 * submission falls back to the server's transliteration (`رقم الخلطة` → `rkm_alkhlt`), which is
 * valid but is nobody's first choice inside a formula.
 */
const DIACRITICS = new RegExp('[\\u0300-\\u036f]', 'g');

export function slugifyTechnicalName(name: string): string {
    const slug = name
        .normalize('NFKD')
        .replace(DIACRITICS, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');

    if (slug === '') {
        return '';
    }

    return (/^[0-9]/.test(slug) ? `f_${slug}` : slug).slice(0, 100);
}
