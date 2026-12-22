import { Head } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { CenteredLayout } from '@/Layouts/CenteredLayout';

interface SuspendedProps {
    tenant: {
        name: string;
    };
    status: string;
}

export default function Suspended({ tenant, status }: SuspendedProps) {
    return (
        <CenteredLayout>
            <Head title="Workspace unavailable" />

            <Card>
                <CardHeader>
                    <div className="mb-2 flex size-10 items-center justify-center rounded-md bg-warning/12 text-warning-foreground">
                        <TriangleAlert className="size-5" aria-hidden />
                    </div>
                    <CardTitle>Workspace unavailable</CardTitle>
                    <CardDescription>
                        {tenant.name} is currently {status}.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <p className="text-sm text-muted-foreground">
                        Access has been paused. Contact your QMS administrator to restore the
                        workspace.
                    </p>
                </CardContent>
            </Card>
        </CenteredLayout>
    );
}
