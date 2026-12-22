import { Head } from '@inertiajs/react';
import { Inbox, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';

import { EmptyState } from '@/Components/app-shell/EmptyState';
import { PageHeader } from '@/Components/app-shell/PageHeader';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/Components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/Components/ui/sheet';
import { Skeleton } from '@/Components/ui/skeleton';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/Components/ui/tooltip';
import { AppLayout } from '@/Layouts/AppLayout';

interface Swatch {
    name: string;
    className: string;
    border?: boolean;
}

const SURFACES: Swatch[] = [
    { name: 'background', className: 'bg-background', border: true },
    { name: 'card', className: 'bg-card', border: true },
    { name: 'muted', className: 'bg-muted' },
    { name: 'secondary', className: 'bg-secondary' },
    { name: 'accent', className: 'bg-accent' },
    { name: 'sidebar', className: 'bg-sidebar', border: true },
];

const BRAND: Swatch[] = [
    { name: 'primary', className: 'bg-primary' },
    { name: 'accent-foreground', className: 'bg-accent-foreground' },
    { name: 'foreground', className: 'bg-foreground' },
    { name: 'muted-foreground', className: 'bg-muted-foreground' },
    { name: 'border', className: 'bg-border' },
    { name: 'ring', className: 'bg-ring' },
];

const STATUS: Swatch[] = [
    { name: 'destructive', className: 'bg-destructive' },
    { name: 'success', className: 'bg-success' },
    { name: 'warning', className: 'bg-warning' },
    { name: 'info', className: 'bg-info' },
];

const CHART: Swatch[] = Array.from({ length: 6 }, (_, index) => ({
    name: `chart-${index + 1}`,
    className: `bg-chart-${index + 1}`,
}));

const RADII = [
    { name: 'sm', className: 'rounded-sm' },
    { name: 'md', className: 'rounded-md' },
    { name: 'lg', className: 'rounded-lg' },
    { name: 'xl', className: 'rounded-xl' },
    { name: 'full', className: 'rounded-full' },
];

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="space-y-4">
            <div>
                <h2 className="text-xl font-semibold tracking-tight text-foreground">{title}</h2>
                {description && <p className="mt-1 text-sm text-muted-foreground">{description}</p>}
            </div>
            {children}
        </section>
    );
}

function SwatchGrid({ swatches }: { swatches: Swatch[] }) {
    return (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            {swatches.map((swatch) => (
                <div key={swatch.name} className="space-y-1.5">
                    <div
                        className={`h-14 w-full rounded-md ${swatch.className} ${
                            swatch.border ? 'border border-border' : ''
                        }`}
                    />
                    <p className="font-mono text-xs text-muted-foreground">{swatch.name}</p>
                </div>
            ))}
        </div>
    );
}

export default function Styleguide() {
    return (
        <AppLayout breadcrumbs={[{ label: 'Home', href: '/' }, { label: 'Style Guide' }]}>
            <Head title="Style Guide" />

            <PageHeader
                title="Style Guide"
                description="QMS design tokens and the UI primitive library — visual proof of the system."
                actions={
                    <Button
                        onClick={() =>
                            toast.success('System works', { description: 'Toasts are wired.' })
                        }
                    >
                        Trigger toast
                    </Button>
                }
            />

            <div className="max-w-5xl space-y-12 pb-12">
                <Section
                    title="Colour tokens"
                    description="Semantic tokens only — never literal colours (R-7)."
                >
                    <div className="space-y-6">
                        <SwatchGrid swatches={SURFACES} />
                        <SwatchGrid swatches={BRAND} />
                        <SwatchGrid swatches={STATUS} />
                        <SwatchGrid swatches={CHART} />
                    </div>
                </Section>

                <Section
                    title="Typography"
                    description="Inter for UI, JetBrains Mono for technical names and codes."
                >
                    <Card>
                        <CardContent className="space-y-3 pt-6">
                            <p className="text-3xl font-semibold tracking-tight">Display · 30</p>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Heading 1 · 24
                            </h1>
                            <h2 className="text-xl font-semibold tracking-tight">Heading 2 · 20</h2>
                            <h3 className="text-base font-semibold">Heading 3 · 16</h3>
                            <p className="text-sm">
                                Body · 14 — the default for this data-dense app.
                            </p>
                            <p className="text-[13px] text-muted-foreground">
                                Body-sm · 13 — dense tables.
                            </p>
                            <p className="text-xs font-medium text-muted-foreground">
                                Caption · 12
                            </p>
                            <p className="font-mono text-[13px]">
                                mono · audit_date · closure_rate
                            </p>
                        </CardContent>
                    </Card>
                </Section>

                <Section title="Radius">
                    <div className="flex flex-wrap items-end gap-4">
                        {RADII.map((radius) => (
                            <div key={radius.name} className="space-y-1.5 text-center">
                                <div
                                    className={`size-16 border border-border bg-secondary ${radius.className}`}
                                />
                                <p className="font-mono text-xs text-muted-foreground">
                                    {radius.name}
                                </p>
                            </div>
                        ))}
                    </div>
                </Section>

                <Section title="Buttons">
                    <Card>
                        <CardContent className="space-y-4 pt-6">
                            <div className="flex flex-wrap items-center gap-3">
                                <Button>Primary</Button>
                                <Button variant="secondary">Secondary</Button>
                                <Button variant="outline">Outline</Button>
                                <Button variant="ghost">Ghost</Button>
                                <Button variant="destructive">Destructive</Button>
                                <Button variant="link">Link</Button>
                            </div>
                            <div className="flex flex-wrap items-center gap-3">
                                <Button size="sm">Small</Button>
                                <Button>Default</Button>
                                <Button size="lg">Large</Button>
                                <Button disabled>Disabled</Button>
                            </div>
                        </CardContent>
                    </Card>
                </Section>

                <Section title="Inputs">
                    <Card>
                        <CardContent className="grid max-w-md gap-5 pt-6">
                            <div className="space-y-2">
                                <Label htmlFor="sg-name">Department name</Label>
                                <Input id="sg-name" placeholder="e.g. Quality Management" />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="sg-error">With error</Label>
                                <Input id="sg-error" aria-invalid defaultValue="Invalid value" />
                                <p className="text-xs text-destructive">
                                    This code is already used.
                                </p>
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="sg-standard">Standard</Label>
                                <Select>
                                    <SelectTrigger id="sg-standard">
                                        <SelectValue placeholder="Select a standard" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="9001">ISO 9001:2015</SelectItem>
                                        <SelectItem value="27001">ISO 27001:2022</SelectItem>
                                        <SelectItem value="45001">ISO 45001:2018</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </CardContent>
                    </Card>
                </Section>

                <Section title="Badges" description="Fixed status colour mapping (Design §3.2).">
                    <Card>
                        <CardContent className="flex flex-wrap items-center gap-2 pt-6">
                            <Badge variant="info">Open</Badge>
                            <Badge variant="warning">In Progress</Badge>
                            <Badge variant="violet">Pending Verification</Badge>
                            <Badge variant="success">Closed</Badge>
                            <Badge variant="destructive">Reopened</Badge>
                            <Badge variant="neutral">Info</Badge>
                            <Badge variant="primary">Primary</Badge>
                            <Badge variant="outline">Outline</Badge>
                        </CardContent>
                    </Card>
                </Section>

                <Section title="Overlays & navigation">
                    <Card>
                        <CardContent className="flex flex-wrap items-center gap-3 pt-6">
                            <Tooltip>
                                <TooltipTrigger asChild>
                                    <Button variant="outline">Hover for tooltip</Button>
                                </TooltipTrigger>
                                <TooltipContent>Tooltips delay ~300ms</TooltipContent>
                            </Tooltip>

                            <Dialog>
                                <DialogTrigger asChild>
                                    <Button variant="outline">Open dialog</Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader>
                                        <DialogTitle>Delete field?</DialogTitle>
                                        <DialogDescription>
                                            This field has data. Deleting it removes 47 records and
                                            breaks one formula.
                                        </DialogDescription>
                                    </DialogHeader>
                                    <DialogFooter>
                                        <DialogClose asChild>
                                            <Button variant="ghost">Cancel</Button>
                                        </DialogClose>
                                        <DialogClose asChild>
                                            <Button variant="destructive">Delete</Button>
                                        </DialogClose>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>

                            <Sheet>
                                <SheetTrigger asChild>
                                    <Button variant="outline">Open sheet</Button>
                                </SheetTrigger>
                                <SheetContent>
                                    <SheetHeader>
                                        <SheetTitle>Field editor</SheetTitle>
                                        <SheetDescription>
                                            Side sheets host longer forms (field, formula, chart
                                            wizard).
                                        </SheetDescription>
                                    </SheetHeader>
                                </SheetContent>
                            </Sheet>

                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button variant="outline">Row actions</Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="start">
                                    <DropdownMenuLabel>Actions</DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem>Edit</DropdownMenuItem>
                                    <DropdownMenuItem>Duplicate</DropdownMenuItem>
                                    <DropdownMenuItem>Delete</DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </CardContent>
                    </Card>
                </Section>

                <Section title="Tabs">
                    <Tabs defaultValue="overview">
                        <TabsList>
                            <TabsTrigger value="overview">Overview</TabsTrigger>
                            <TabsTrigger value="fields">Fields</TabsTrigger>
                            <TabsTrigger value="formulas">Formulas</TabsTrigger>
                        </TabsList>
                        <TabsContent value="overview">
                            <p className="text-sm text-muted-foreground">Overview tab content.</p>
                        </TabsContent>
                        <TabsContent value="fields">
                            <p className="text-sm text-muted-foreground">Fields tab content.</p>
                        </TabsContent>
                        <TabsContent value="formulas">
                            <p className="text-sm text-muted-foreground">Formulas tab content.</p>
                        </TabsContent>
                    </Tabs>
                </Section>

                <Section
                    title="The four data states"
                    description="Every data view handles all four explicitly (Design §12)."
                >
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Loading</CardTitle>
                                <CardDescription>
                                    Skeletons mimic the content shape.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <Skeleton className="h-4 w-3/4" />
                                <Skeleton className="h-4 w-1/2" />
                                <Skeleton className="h-24 w-full" />
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Empty</CardTitle>
                                <CardDescription>Guides toward the first action.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <EmptyState
                                    icon={Inbox}
                                    title="No findings yet"
                                    description="Create one to start tracking non-conformities."
                                    action={<Button size="sm">Add finding</Button>}
                                />
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Error</CardTitle>
                                <CardDescription>Clear message, a way to retry.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="flex flex-col items-center gap-3 rounded-lg border border-dashed border-destructive/40 px-6 py-10 text-center">
                                    <TriangleAlert
                                        className="size-6 text-destructive"
                                        aria-hidden
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        Could not load findings.
                                    </p>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => toast('Retrying…')}
                                    >
                                        Retry
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Data</CardTitle>
                                <CardDescription>The populated content.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                <div className="flex items-center justify-between text-sm">
                                    <span>Closure rate</span>
                                    <span className="font-mono tabular-nums font-semibold">
                                        87.5%
                                    </span>
                                </div>
                                <div className="flex items-center justify-between text-sm">
                                    <span>Open findings</span>
                                    <Badge variant="info">12</Badge>
                                </div>
                                <div className="flex items-center justify-between text-sm">
                                    <span>Overdue actions</span>
                                    <Badge variant="destructive">3</Badge>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </Section>
            </div>
        </AppLayout>
    );
}
