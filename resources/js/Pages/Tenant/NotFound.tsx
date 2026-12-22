import { Head } from '@inertiajs/react';
import { SearchX } from 'lucide-react';

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { CenteredLayout } from '@/Layouts/CenteredLayout';

export default function NotFound() {
    return (
        <CenteredLayout>
            <Head title="Tenant not found" />

            <Card>
                <CardHeader>
                    <div className="mb-2 flex size-10 items-center justify-center rounded-md bg-muted text-muted-foreground">
                        <SearchX className="size-5" aria-hidden />
                    </div>
                    <CardTitle>Tenant not found</CardTitle>
                    <CardDescription>No workspace matches this address.</CardDescription>
                </CardHeader>
                <CardContent>
                    <p className="text-sm text-muted-foreground">
                        Check the subdomain and try again, or contact QMS if you believe this is an
                        error.
                    </p>
                </CardContent>
            </Card>
        </CenteredLayout>
    );
}
