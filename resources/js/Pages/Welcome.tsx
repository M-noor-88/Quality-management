import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    CheckCircle2,
    ClipboardCheck,
    FileText,
    LayoutDashboard,
    LogIn,
    Mail,
    MessagesSquare,
    Phone,
    ShieldCheck,
    SlidersHorizontal,
    TriangleAlert,
    Workflow,
    type LucideIcon,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { cn } from '@/lib/utils';

const LOGO_SRC = '/images/qms-logo.svg';

/** The brand lockup used in the landing chrome — the official logo artwork + the QMS wordmark. */
function BrandLockup({ imgClass = 'h-9' }: { imgClass?: string }) {
    return (
        <div className="flex items-center gap-2.5">
            <img
                src={LOGO_SRC}
                alt="QMS — Quality Management Platform"
                className={cn('w-auto object-contain', imgClass)}
            />
            <div className="leading-none">
                <p className="text-lg font-semibold tracking-tight text-foreground">QMS</p>
                <p className="mt-1 text-[10px] font-medium uppercase tracking-[0.16em] text-muted-foreground">
                    Quality Standards
                </p>
            </div>
        </div>
    );
}

const NAV = [
    { label: 'Platform', href: '#features' },
    { label: 'How it works', href: '#how' },
    { label: 'About', href: '#about' },
    { label: 'Contact', href: '#contact' },
];

const STANDARDS = ['ISO 9001', 'ISO 14001', 'ISO 45001', 'ISO 27001', 'ISO 22000', 'ISO 50001'];

const FEATURES: { icon: LucideIcon; title: string; body: string }[] = [
    {
        icon: Workflow,
        title: 'No-code QMS builder',
        body: 'Model your management systems, processes, activities and data-entry fields through a guided setup — no development per client.',
    },
    {
        icon: SlidersHorizontal,
        title: 'Dynamic forms & KPIs',
        body: 'Define the fields your teams fill in, then build calculated KPIs (closure rate, compliance %) with a live formula editor.',
    },
    {
        icon: LayoutDashboard,
        title: 'Live dashboards',
        body: 'Drag-and-drop dashboards at every level — company, department, process — that refresh themselves without a reload.',
    },
    {
        icon: TriangleAlert,
        title: 'Findings & corrective actions',
        body: 'Run the full ISO loop: raise a non-conformity, plan the fix, verify with a single approver, and close — with SLA due dates.',
    },
    {
        icon: ShieldCheck,
        title: 'Evidence & audit trail',
        body: 'Attach evidence to records and findings; every sensitive change is written to an append-only audit log you can trust.',
    },
    {
        icon: MessagesSquare,
        title: 'Expert consultation',
        body: 'Your assigned QMS consultant reviews findings and leaves recommendations your team sees and replies to — inside the platform.',
    },
    {
        icon: FileText,
        title: 'Branded reports & exports',
        body: 'Findings registers, CAPA logs and compliance summaries — exported to branded PDF or Excel/CSV in a click.',
    },
    {
        icon: BarChart3,
        title: 'Isolated by design',
        body: 'Every organization runs in its own database schema. Your data is never mixed with another client’s — isolation is structural.',
    },
];

const STEPS: { title: string; body: string }[] = [
    {
        title: 'We onboard your organization',
        body: 'We set up your workspace on its own subdomain and create your admin account. You sign in to your private environment.',
    },
    {
        title: 'Build your system — no code',
        body: 'A guided wizard walks you through standards, departments, processes, fields and KPIs. Save as you go; activate when ready.',
    },
    {
        title: 'Your team works daily',
        body: 'Teams enter data, raise findings and track corrective actions. Dashboards and KPIs stay live as the work happens.',
    },
    {
        title: 'We advise, you report',
        body: 'Your consultant reviews and recommends; you export auditor-ready registers and compliance reports whenever you need them.',
    },
];

/**
 * Public marketing landing for the central domain — QMS's front door for prospective clients. A
 * single-page site (hero → platform → how it works → about → contact) describing what the platform
 * actually does (every claim maps to a shipped capability — we don't oversell). Guests sign in to the
 * Platform Console; the Contact form posts to the public `/leads` endpoint (super-admin inbox).
 */
export default function Welcome() {
    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Head title="QMS — Build your ISO quality management system, without code" />

            <SiteHeader />

            <main className="flex-1">
                <Hero />
                <StandardsStrip />
                <Features />
                <HowItWorks />
                <About />
                <Contact />
            </main>

            <SiteFooter />
        </div>
    );
}

function SiteHeader() {
    return (
        <header className="sticky top-0 z-30 border-b border-border/70 bg-background/80 backdrop-blur">
            <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-6">
                <a href="#top" aria-label="QMS home">
                    <BrandLockup imgClass="h-10" />
                </a>
                <nav className="hidden items-center gap-7 md:flex">
                    {NAV.map((item) => (
                        <a
                            key={item.href}
                            href={item.href}
                            className="text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
                        >
                            {item.label}
                        </a>
                    ))}
                </nav>
                <div className="flex items-center gap-2">
                    <Button variant="ghost" size="sm" asChild className="hidden sm:inline-flex">
                        <a href="#contact">Talk to us</a>
                    </Button>
                    <Button size="sm" asChild>
                        <Link href="/login">
                            <LogIn />
                            Platform Login
                        </Link>
                    </Button>
                </div>
            </div>
        </header>
    );
}

function Hero() {
    return (
        <section id="top" className="relative overflow-hidden">
            {/* Soft brand wash — navy tint fading to the page, with a faint orange glow. */}
            <div
                className="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-b from-primary/8 via-background to-background"
                aria-hidden
            />
            <div
                className="pointer-events-none absolute -right-24 -top-24 -z-10 size-96 rounded-full bg-brand/10 blur-3xl"
                aria-hidden
            />

            <div className="mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 lg:grid-cols-2 lg:py-24">
                <div className="animate-enter">
                    <img
                        src={LOGO_SRC}
                        alt="QMS — Quality Management Platform"
                        className="mb-6 h-16 w-auto object-contain"
                    />
                    <span className="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3 py-1 text-xs font-medium text-muted-foreground">
                        <span className="size-1.5 rounded-full bg-success" aria-hidden />
                        Quality Standards, digitized
                    </span>
                    <h1 className="mt-4 text-balance text-4xl font-semibold tracking-tight text-foreground sm:text-5xl">
                        Build your ISO quality management system —{' '}
                        <span className="text-primary">without code</span>.
                    </h1>
                    <p className="mt-4 max-w-xl text-pretty text-base text-muted-foreground sm:text-lg">
                        QMS turns your organization’s standards into a living platform: structure,
                        dynamic forms, calculated KPIs, dashboards, findings and evidence — backed
                        by expert consultants.
                    </p>
                    <div className="mt-7 flex flex-wrap items-center gap-3">
                        <Button size="lg" asChild>
                            <a href="#contact">
                                Request a walkthrough
                                <ArrowRight />
                            </a>
                        </Button>
                        <Button size="lg" variant="outline" asChild>
                            <a href="#features">Explore the platform</a>
                        </Button>
                    </div>
                    <ul className="mt-7 flex flex-wrap gap-x-6 gap-y-2">
                        {[
                            'No per-client development',
                            'Auditor-ready reports',
                            'Data isolated by design',
                        ].map((point) => (
                            <li
                                key={point}
                                className="inline-flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <CheckCircle2 className="size-4 text-success" aria-hidden />
                                {point}
                            </li>
                        ))}
                    </ul>
                </div>

                <ProductPreview />
            </div>
        </section>
    );
}

/** An honest, CSS-built preview of the product (a stylized dashboard) — no stock photography. */
function ProductPreview() {
    const tiles = [
        { label: 'Open findings', value: '12', tone: 'text-primary' },
        { label: 'Overdue', value: '3', tone: 'text-destructive' },
        { label: 'Closure rate', value: '86%', tone: 'text-success' },
    ];
    const bars = [40, 64, 52, 78, 60, 88, 72];

    return (
        <div className="animate-enter [animation-delay:80ms]">
            <div className="rounded-2xl border border-border bg-card p-3 shadow-xl shadow-primary/5">
                <div className="flex items-center gap-1.5 px-2 py-1.5">
                    <span className="size-2.5 rounded-full bg-destructive/60" aria-hidden />
                    <span className="size-2.5 rounded-full bg-warning/60" aria-hidden />
                    <span className="size-2.5 rounded-full bg-success/60" aria-hidden />
                    <span className="ml-3 inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                        <img src={LOGO_SRC} alt="" className="size-4 object-contain" /> Executive
                        dashboard
                    </span>
                </div>
                <div className="rounded-xl bg-background p-4">
                    <div className="grid grid-cols-3 gap-3">
                        {tiles.map((t) => (
                            <div
                                key={t.label}
                                className="rounded-lg border border-border bg-card p-3"
                            >
                                <p className="truncate text-[10px] font-medium uppercase tracking-wide text-muted-foreground">
                                    {t.label}
                                </p>
                                <p
                                    className={cn(
                                        'mt-1 font-mono text-xl font-semibold tabular-nums',
                                        t.tone,
                                    )}
                                >
                                    {t.value}
                                </p>
                            </div>
                        ))}
                    </div>
                    <div className="mt-3 rounded-lg border border-border bg-card p-4">
                        <p className="text-xs font-medium text-foreground">
                            Findings opened vs. closed
                        </p>
                        <div className="mt-3 flex h-24 items-end gap-2">
                            {bars.map((h, i) => (
                                <div key={i} className="flex flex-1 flex-col justify-end gap-1">
                                    <div
                                        className="rounded-sm bg-primary/80"
                                        style={{ height: `${h}%` }}
                                    />
                                    <div
                                        className="rounded-sm bg-brand/70"
                                        style={{ height: `${Math.max(12, h - 28)}%` }}
                                    />
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

function StandardsStrip() {
    return (
        <section className="border-y border-border bg-muted/30">
            <div className="mx-auto flex max-w-6xl flex-col items-center gap-4 px-6 py-6 sm:flex-row sm:justify-between">
                <p className="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                    Built for the standards you run
                </p>
                <div className="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                    {STANDARDS.map((s) => (
                        <span
                            key={s}
                            className="text-sm font-semibold tracking-tight text-foreground/70"
                        >
                            {s}
                        </span>
                    ))}
                </div>
            </div>
        </section>
    );
}

function Features() {
    return (
        <section id="features" className="scroll-mt-20">
            <div className="mx-auto max-w-6xl px-6 py-16 lg:py-24">
                <SectionHeading
                    eyebrow="The platform"
                    title="Everything your quality system needs, in one place"
                    subtitle="Each capability below is live in the product today — built once, reused for every client."
                />
                <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {FEATURES.map(({ icon: Icon, title, body }) => (
                        <div
                            key={title}
                            className="group rounded-xl border border-border bg-card p-5 transition-all hover:border-primary/30 hover:shadow-sm"
                        >
                            <span className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary transition-colors group-hover:bg-primary group-hover:text-primary-foreground">
                                <Icon className="size-5" aria-hidden />
                            </span>
                            <h3 className="mt-4 text-sm font-semibold text-foreground">{title}</h3>
                            <p className="mt-1.5 text-sm text-muted-foreground">{body}</p>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}

function HowItWorks() {
    return (
        <section id="how" className="scroll-mt-20 border-y border-border bg-muted/30">
            <div className="mx-auto max-w-6xl px-6 py-16 lg:py-24">
                <SectionHeading
                    eyebrow="How it works"
                    title="From standards to a working system in four steps"
                    subtitle="We handle onboarding and advisory; you stay in control of your data and your daily work."
                />
                <div className="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                    {STEPS.map((step, i) => (
                        <div
                            key={step.title}
                            className="relative rounded-xl border border-border bg-card p-5"
                        >
                            <div className="flex size-9 items-center justify-center rounded-lg bg-brand text-brand-foreground">
                                <span className="font-mono text-sm font-bold">{i + 1}</span>
                            </div>
                            <h3 className="mt-4 text-sm font-semibold text-foreground">
                                {step.title}
                            </h3>
                            <p className="mt-1.5 text-sm text-muted-foreground">{step.body}</p>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}

function About() {
    return (
        <section id="about" className="scroll-mt-20">
            <div className="mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 lg:grid-cols-2 lg:py-24">
                <div>
                    <SectionHeading
                        eyebrow="About QMS"
                        title="A quality consultancy that ships software"
                        align="left"
                    />
                    <div className="mt-5 space-y-4 text-sm text-muted-foreground sm:text-base">
                        <p>
                            QMS helps organizations design, run and prove their ISO management
                            systems. We saw teams drowning in spreadsheets and disconnected
                            documents — so we built the platform we wished our clients had.
                        </p>
                        <p>
                            QMS pairs hands-on consulting with a multi-tenant platform: your
                            consultant works alongside your team inside the same system, so advice
                            turns into action and audits stop being a scramble.
                        </p>
                    </div>
                    <div className="mt-6 grid grid-cols-2 gap-4">
                        {[
                            { k: 'Consultant-led', v: 'Experts inside your workspace' },
                            { k: 'Phase 1, shipping', v: 'A real product, not a promise' },
                        ].map((item) => (
                            <div
                                key={item.k}
                                className="rounded-lg border border-border bg-card p-4"
                            >
                                <p className="text-sm font-semibold text-foreground">{item.k}</p>
                                <p className="mt-0.5 text-xs text-muted-foreground">{item.v}</p>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="rounded-2xl border border-border bg-gradient-to-br from-primary to-primary/80 p-8 text-primary-foreground">
                    <ClipboardCheck className="size-8 text-brand" aria-hidden />
                    <p className="mt-4 text-lg font-medium leading-relaxed">
                        “Our goal is simple: make compliance something your team does every day —
                        not something you panic about before an audit.”
                    </p>
                    <p className="mt-4 text-sm text-primary-foreground/70">— The QMS team</p>
                </div>
            </div>
        </section>
    );
}

function Contact() {
    const [sent, setSent] = useState(false);
    const form = useForm({ name: '', company: '', email: '', message: '', website: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/leads', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setSent(true);
            },
        });
    }

    return (
        <section id="contact" className="scroll-mt-20 border-t border-border bg-muted/30">
            <div className="mx-auto grid max-w-6xl gap-12 px-6 py-16 lg:grid-cols-2 lg:py-24">
                <div>
                    <SectionHeading
                        eyebrow="Contact us"
                        title="Let’s talk about your quality system"
                        align="left"
                    />
                    <p className="mt-4 max-w-md text-sm text-muted-foreground sm:text-base">
                        Tell us about your standards and where you are today. We’ll show you how QMS
                        fits — no pressure, no jargon.
                    </p>
                    <div className="mt-6 space-y-3">
                        <a
                            href="mailto:info@rs4it.com"
                            className="inline-flex items-center gap-3 text-sm text-foreground hover:text-primary"
                        >
                            <span className="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Mail className="size-4" aria-hidden />
                            </span>
                            info@rs4it.com
                        </a>
                        <div className="inline-flex items-center gap-3 text-sm text-muted-foreground">
                            <span className="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Phone className="size-4" aria-hidden />
                            </span>
                            Mon–Fri, 9:00–17:00
                        </div>
                    </div>
                </div>

                <div className="rounded-2xl border border-border bg-card p-6 sm:p-8">
                    {sent ? (
                        <div className="flex h-full flex-col items-center justify-center py-8 text-center">
                            <span className="flex size-12 items-center justify-center rounded-full bg-success/10 text-success">
                                <CheckCircle2 className="size-6" aria-hidden />
                            </span>
                            <h3 className="mt-4 text-base font-semibold text-foreground">
                                Message sent
                            </h3>
                            <p className="mt-1 max-w-xs text-sm text-muted-foreground">
                                Thanks for reaching out — we’ll get back to you shortly.
                            </p>
                            <Button
                                variant="outline"
                                size="sm"
                                className="mt-5"
                                onClick={() => setSent(false)}
                            >
                                Send another
                            </Button>
                        </div>
                    ) : (
                        <form onSubmit={submit} className="space-y-4" noValidate>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    id="lead_name"
                                    label="Name"
                                    value={form.data.name}
                                    error={form.errors.name}
                                    onChange={(v) => form.setData('name', v)}
                                />
                                <Field
                                    id="lead_company"
                                    label="Company"
                                    value={form.data.company}
                                    error={form.errors.company}
                                    onChange={(v) => form.setData('company', v)}
                                    optional
                                />
                            </div>
                            <Field
                                id="lead_email"
                                label="Work email"
                                type="email"
                                value={form.data.email}
                                error={form.errors.email}
                                onChange={(v) => form.setData('email', v)}
                            />
                            <div className="space-y-1.5">
                                <Label htmlFor="lead_message">How can we help?</Label>
                                <textarea
                                    id="lead_message"
                                    rows={4}
                                    value={form.data.message}
                                    onChange={(e) => form.setData('message', e.target.value)}
                                    aria-invalid={Boolean(form.errors.message)}
                                    className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                />
                                {form.errors.message && (
                                    <p className="text-xs text-destructive">
                                        {form.errors.message}
                                    </p>
                                )}
                            </div>

                            {/* Honeypot — hidden from humans; bots that fill it are rejected server-side. */}
                            <input
                                type="text"
                                tabIndex={-1}
                                autoComplete="off"
                                aria-hidden
                                value={form.data.website}
                                onChange={(e) => form.setData('website', e.target.value)}
                                className="hidden"
                            />

                            <Button type="submit" className="w-full" disabled={form.processing}>
                                Send message
                                <ArrowRight />
                            </Button>
                            <p className="text-center text-xs text-muted-foreground">
                                We’ll only use your details to reply. No spam, ever.
                            </p>
                        </form>
                    )}
                </div>
            </div>
        </section>
    );
}

function Field({
    id,
    label,
    value,
    error,
    onChange,
    type = 'text',
    optional,
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
    type?: string;
    optional?: boolean;
}) {
    return (
        <div className="space-y-1.5">
            <Label htmlFor={id}>
                {label}
                {optional && (
                    <span className="ml-1 text-xs font-normal text-muted-foreground">
                        (optional)
                    </span>
                )}
            </Label>
            <Input
                id={id}
                type={type}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                aria-invalid={Boolean(error)}
            />
            {error && <p className="text-xs text-destructive">{error}</p>}
        </div>
    );
}

function SectionHeading({
    eyebrow,
    title,
    subtitle,
    align = 'center',
}: {
    eyebrow: string;
    title: string;
    subtitle?: string;
    align?: 'center' | 'left';
}) {
    return (
        <div className={cn('max-w-2xl', align === 'center' && 'mx-auto text-center')}>
            <p className="text-xs font-semibold uppercase tracking-[0.14em] text-primary">
                {eyebrow}
            </p>
            <h2 className="mt-2 text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
                {title}
            </h2>
            {subtitle && (
                <p className="mt-3 text-sm text-muted-foreground sm:text-base">{subtitle}</p>
            )}
        </div>
    );
}

function SiteFooter() {
    return (
        <footer className="border-t border-border">
            <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-6 py-8 sm:flex-row">
                <BrandLockup imgClass="h-9" />
                <nav className="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                    {NAV.map((item) => (
                        <a
                            key={item.href}
                            href={item.href}
                            className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                        >
                            {item.label}
                        </a>
                    ))}
                    <Link
                        href="/login"
                        className="text-sm font-medium text-primary transition-colors hover:underline"
                    >
                        Platform Login
                    </Link>
                </nav>
            </div>
            <div className="border-t border-border px-6 py-4 text-center text-xs text-muted-foreground">
                © {new Date().getFullYear()} QMS Platform. All rights reserved.
            </div>
        </footer>
    );
}
