import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { OrgAvatar } from '@/Components/platform/OrgAvatar';

const orgLogos: Record<string, string> = {};

vi.mock('@inertiajs/react', () => ({
    usePage: () => ({ props: { orgLogos } }),
}));

describe('OrgAvatar', () => {
    it('draws the monogram when the client has no logo', () => {
        delete orgLogos.acme;

        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="active" slug="acme" />,
        );

        expect(screen.getByText('AM')).toBeInTheDocument();
        expect(container.querySelector('img')).toBeNull();
    });

    it('resolves the logo from the shared map by slug', () => {
        // The mark is not carried on any page's payload — every surface looks it up here, which is
        // what makes it appear everywhere without a dozen shapers each remembering to send it.
        orgLogos.acme = '/organizations/acme/logo?v=7';

        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="active" slug="acme" />,
        );

        expect(container.querySelector('img')).toHaveAttribute(
            'src',
            '/organizations/acme/logo?v=7',
        );
        delete orgLogos.acme;
    });

    it('marks the tile as carrying a logo so the plate and padding apply', () => {
        // `.has-logo` is what switches the tile to the white plate and the percentage padding that
        // makes a wide wordmark fit. Without it a logo renders on the brand fill at full bleed.
        orgLogos.acme = '/organizations/acme/logo?v=7';

        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="active" slug="acme" />,
        );

        expect(container.querySelector('.org-avatar')).toHaveClass('has-logo');
        delete orgLogos.acme;
    });

    it('falls back to the monogram when the image fails to load', () => {
        // A restored database with an unrestored storage/ directory, or a file deleted between
        // render and paint. The browser's broken-image glyph reads as a bug in the page.
        orgLogos.acme = '/organizations/acme/logo?v=7';

        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="active" slug="acme" />,
        );

        const img = container.querySelector('img');
        expect(img).not.toBeNull();

        // `fireEvent` rather than `dispatchEvent`: React's synthetic onError needs the
        // testing-library dispatch, and the state update it causes has to run inside `act`.
        fireEvent.error(img as HTMLImageElement);

        expect(screen.getByText('AM')).toBeInTheDocument();
        delete orgLogos.acme;
    });

    it('carries the state modifier so a suspended client does not get the healthy dot', () => {
        // §5 rule 18: `.cell-avatar`'s presence dot defaults to green, so the modifier is not
        // optional — a suspended client with a logo would otherwise read as fine.
        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="suspended" slug="acme" />,
        );

        expect(container.querySelector('.org-avatar')).toHaveClass('suspended');
    });

    it('marks an archived client as offline rather than active', () => {
        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="archived" slug="acme" />,
        );

        expect(container.querySelector('.org-avatar')).toHaveClass('offline');
    });

    it('applies the size variant a card or a profile asks for', () => {
        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="active" slug="acme" size="lg" />,
        );

        expect(container.querySelector('.org-avatar')).toHaveClass('lg');
    });

    it('adds no size class for the default table-row size', () => {
        // `sm` is the base `.org-avatar`; emitting a redundant class would mean two selectors to
        // keep in agreement for the commonest case.
        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="active" slug="acme" />,
        );

        const el = container.querySelector('.org-avatar');

        expect(el).not.toHaveClass('sm');
        expect(el).not.toHaveClass('md');
        expect(el).not.toHaveClass('lg');
    });

    it('renders an empty alt so the mark is decorative, not read out twice', () => {
        // The client's name is always beside it in real text. An alt here would make a screen
        // reader announce the same name twice for every row.
        orgLogos.acme = '/organizations/acme/logo?v=7';

        const { container } = render(
            <OrgAvatar name="Acme Manufacturing" status="active" slug="acme" />,
        );

        expect(container.querySelector('img')).toHaveAttribute('alt', '');
        delete orgLogos.acme;
    });
});
