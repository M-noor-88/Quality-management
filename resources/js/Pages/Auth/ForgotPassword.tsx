import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import type { FormEvent } from 'react';

import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { CenteredLayout } from '@/Layouts/CenteredLayout';
import type { SharedProps } from '@/types';

export default function ForgotPassword() {
    const status = usePage<SharedProps>().props.flash.success;
    const form = useForm({ email: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/forgot-password');
    }

    return (
        <CenteredLayout>
            <Head title="Reset password" />

            <Card>
                <CardHeader>
                    <div className="mb-2 flex size-10 items-center justify-center rounded-md bg-primary/12 text-primary">
                        <KeyRound className="size-5" aria-hidden />
                    </div>
                    <CardTitle>Reset password</CardTitle>
                    <CardDescription>
                        Enter your email and we'll send you a reset link.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {status ? (
                        <p className="text-sm text-success">{status}</p>
                    ) : (
                        <form onSubmit={submit} className="space-y-4" noValidate>
                            <div className="space-y-1.5">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    autoComplete="username"
                                    value={form.data.email}
                                    onChange={(e) => form.setData('email', e.target.value)}
                                    aria-invalid={Boolean(form.errors.email)}
                                />
                                {form.errors.email && (
                                    <p className="text-xs text-destructive">{form.errors.email}</p>
                                )}
                            </div>

                            <Button type="submit" className="w-full" disabled={form.processing}>
                                Email reset link
                            </Button>
                        </form>
                    )}

                    <Link
                        href="/login"
                        className="mt-4 block text-center text-xs text-muted-foreground hover:underline"
                    >
                        Back to sign in
                    </Link>
                </CardContent>
            </Card>
        </CenteredLayout>
    );
}
