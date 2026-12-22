import { Head, Link } from '@inertiajs/react';
import { Building2, LogIn } from 'lucide-react';

import { QmsWordmark } from '@/Components/brand/Logo';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';

interface WelcomeProps {
    tenant: {
        name: string;
        slug: string;
    };
}

/**
 * Per-organization welcome at the tenant subdomain root. A guest sees their workspace and a
 * single clear path to sign in; authenticated users are redirected to the dashboard
 * (routes/tenant.php).
 */
export default function Welcome({ tenant }: WelcomeProps) {
    return (
        <div className="flex min-h-screen flex-col items-center justify-center gap-6 bg-background p-6">
            <Head title={tenant.name} />

            <QmsWordmark markClassName="size-9" />

            <Card className="w-full max-w-md">
                <CardContent className="flex flex-col items-center gap-5 px-8 py-10 text-center">
                    <div className="flex size-12 items-center justify-center rounded-lg bg-accent text-accent-foreground">
                        <Building2 className="size-6" aria-hidden />
                    </div>
                    <div>
                        <h1 className="text-xl font-semibold tracking-tight text-foreground">
                            {tenant.name}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Your QMS workspace ·{' '}
                            <span className="font-mono text-xs">{tenant.slug}</span>
                        </p>
                    </div>
                    <Button className="w-full" asChild>
                        <Link href="/login">
                            <LogIn />
                            Sign in to {tenant.name}
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <p className="text-xs text-muted-foreground">Powered by QMS Platform</p>
        </div>
    );
}
