/**
 * Up to two initials for an avatar. Splits on whitespace and takes the first character
 * of the first and last name parts — so "Mohammed Al Otaibi" reads MA, not MO.
 *
 * Uses spread rather than `[0]` so a name whose first character is outside the Basic
 * Multilingual Plane yields a whole character instead of half a surrogate pair.
 */
export function initials(name: string): string {
    const parts = name
        .trim()
        .split(/\s+/)
        .filter((part) => part !== '');

    if (parts.length === 0) {
        return '';
    }

    const picked = parts.length === 1 ? [parts[0]] : [parts[0], parts[parts.length - 1]];

    return picked.map((part) => [...part][0]).join('').toUpperCase();
}
