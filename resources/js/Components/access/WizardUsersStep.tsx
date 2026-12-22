import { useForm } from '@inertiajs/react';
import { UserPlus, Users as UsersIcon } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { DepartmentPicker, RoleSelect } from '@/Components/access/UserFormFields';
import { EmptyState } from '@/Components/app-shell/EmptyState';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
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
import type { DepartmentNode, WizardOption, WizardUserRow } from '@/types';

interface WizardUsersStepProps {
    users: WizardUserRow[];
    roles: WizardOption[];
    departments: DepartmentNode[];
}

interface UserForm {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    role_id: number | '';
    department_ids: number[];
}

/**
 * Step 5 — Users & Access. One role + the departments a person works in (D1); the system derives
 * what they can do. Adds via the wizard endpoint (reuses the Access action, stays in the flow);
 * everyone added here is invited to set their password when the admin activates the system.
 */
export function WizardUsersStep({ users, roles, departments }: WizardUsersStepProps) {
    const [open, setOpen] = useState(false);

    const form = useForm<UserForm>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role_id: '',
        department_ids: [],
    });

    const departmentOptions = departments.map((department) => ({ id: department.id, name: department.name }));

    function openCreate() {
        form.reset();
        form.clearErrors();
        setOpen(true);
    }

    function toggleDepartment(id: number, checked: boolean) {
        form.setData(
            'department_ids',
            checked
                ? [...form.data.department_ids, id]
                : form.data.department_ids.filter((deptId) => deptId !== id),
        );
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/setup/users', { preserveScroll: true, preserveState: true, onSuccess: () => setOpen(false) });
    }

    return (
        <Card>
            <CardHeader className="flex-row items-center justify-between">
                <div>
                    <CardTitle>Users &amp; access</CardTitle>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Each person gets one role plus the departments they work in. The role decides what
                        they can do; the departments decide where.
                    </p>
                </div>
                <Button onClick={openCreate}>
                    <UserPlus />
                    Add team member
                </Button>
            </CardHeader>
            <CardContent>
                {users.length === 0 ? (
                    <EmptyState
                        icon={UsersIcon}
                        title="No team members yet"
                        description="Add the people who will use this system. They are invited once you activate."
                        action={<Button onClick={openCreate}>Add team member</Button>}
                    />
                ) : (
                    <ul className="divide-y divide-border">
                        {users.map((user) => (
                            <li key={user.id} className="flex items-center justify-between gap-4 py-3">
                                <div className="min-w-0">
                                    <p className="truncate font-medium text-foreground">{user.name}</p>
                                    <p className="truncate text-xs text-muted-foreground">{user.email}</p>
                                </div>
                                <div className="flex shrink-0 flex-wrap items-center justify-end gap-1.5">
                                    {user.role && <Badge variant="primary">{user.role}</Badge>}
                                    {user.departments.map((department) => (
                                        <Badge key={department} variant="neutral">
                                            {department}
                                        </Badge>
                                    ))}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>

            <Sheet open={open} onOpenChange={setOpen}>
                <SheetContent>
                    <SheetHeader>
                        <SheetTitle>Add team member</SheetTitle>
                        <SheetDescription>
                            They will be invited to set their password when you activate the system.
                        </SheetDescription>
                    </SheetHeader>

                    <form onSubmit={submit} className="space-y-4 px-4" noValidate>
                        <div className="space-y-1.5">
                            <Label htmlFor="user-name">Name</Label>
                            <Input
                                id="user-name"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                aria-invalid={Boolean(form.errors.name)}
                            />
                            {form.errors.name && <p className="text-xs text-destructive">{form.errors.name}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="user-email">Email</Label>
                            <Input
                                id="user-email"
                                type="email"
                                value={form.data.email}
                                onChange={(e) => form.setData('email', e.target.value)}
                                aria-invalid={Boolean(form.errors.email)}
                            />
                            {form.errors.email && <p className="text-xs text-destructive">{form.errors.email}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="user-password">Temporary password</Label>
                            <Input
                                id="user-password"
                                type="password"
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                aria-invalid={Boolean(form.errors.password)}
                            />
                            {form.errors.password && (
                                <p className="text-xs text-destructive">{form.errors.password}</p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="user-password-confirmation">Confirm password</Label>
                            <Input
                                id="user-password-confirmation"
                                type="password"
                                value={form.data.password_confirmation}
                                onChange={(e) => form.setData('password_confirmation', e.target.value)}
                            />
                        </div>

                        <RoleSelect
                            roles={roles}
                            value={form.data.role_id}
                            error={form.errors.role_id}
                            onChange={(value) => form.setData('role_id', value)}
                        />

                        <DepartmentPicker
                            departments={departmentOptions}
                            selected={form.data.department_ids}
                            onToggle={toggleDepartment}
                        />

                        <SheetFooter>
                            <Button type="submit" disabled={form.processing}>
                                Add team member
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>
        </Card>
    );
}
