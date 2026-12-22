import { describe, expect, it } from 'vitest';

import { initials } from '@/lib/initials';

describe('initials', () => {
    it('takes the first and last name parts, not the first two', () => {
        expect(initials('Mohammed Al Otaibi')).toBe('MO');
        expect(initials('Sara Khan')).toBe('SK');
    });

    it('handles a single name', () => {
        expect(initials('Cher')).toBe('C');
    });

    it('tolerates padding and repeated whitespace', () => {
        expect(initials('  ada   lovelace  ')).toBe('AL');
    });

    it('returns nothing for an empty name rather than throwing', () => {
        expect(initials('   ')).toBe('');
    });

    it('keeps a whole astral character instead of half a surrogate pair', () => {
        expect(initials('𝒜lice 𝒲onder')).toBe('𝒜𝒲');
    });
});
