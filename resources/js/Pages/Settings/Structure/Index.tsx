import { Head } from '@inertiajs/react';

import { PageHeader } from '@/Components/app-shell/PageHeader';
import { ManagementSystemsPanel } from '@/Components/structure/ManagementSystemsPanel';
import { StructureBuilder } from '@/Components/structure/StructureBuilder';
import { AppLayout } from '@/Layouts/AppLayout';
import type { StructureTree } from '@/types';

/**
 * Standalone structure editor for post-setup changes — the same controls as Wizard Steps 1a
 * and 2, without the wizard chrome (admin-only via StructurePolicy).
 */
export default function Index({ managementSystems, departments, processes, activities, standards }: StructureTree) {
    return (
        <AppLayout breadcrumbs={[{ label: 'Settings' }, { label: 'Structure' }]}>
            <Head title="Structure" />

            <PageHeader
                title="Structure"
                description="Your compliance tree — management systems, processes and activities."
            />

            <div className="space-y-6">
                <ManagementSystemsPanel managementSystems={managementSystems} standards={standards} />
                <StructureBuilder
                    managementSystems={managementSystems}
                    departments={departments}
                    processes={processes}
                    activities={activities}
                />
            </div>
        </AppLayout>
    );
}
