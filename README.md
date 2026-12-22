<p align="center">
  <img src="docs/banner.png" alt="QMS Platform" width="100%">
</p>

<p align="center">
  <b>A multi-tenant quality management platform for ISO-certified organizations.</b><br>
  Each organization builds its own quality system without code: structure, forms, KPIs, dashboards, findings and evidence.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black" alt="React">
  <img src="https://img.shields.io/badge/TypeScript-strict-3178C6?logo=typescript&logoColor=white" alt="TypeScript">
  <img src="https://img.shields.io/badge/Inertia-2-9553E9?logo=inertia&logoColor=white" alt="Inertia">
  <img src="https://img.shields.io/badge/Tailwind-v4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind">
  <img src="https://img.shields.io/badge/PostgreSQL-schema_per_tenant-4169E1?logo=postgresql&logoColor=white" alt="PostgreSQL">
  <img src="https://img.shields.io/badge/Redis-cache_·_queue_·_sessions-DC382D?logo=redis&logoColor=white" alt="Redis">
  <img src="https://img.shields.io/badge/Built_with-Claude_Code-1B294B" alt="Built with Claude Code">
</p>

<p align="center">
  <img src="docs/screenshots/workspace-dashboards.png" alt="Company dashboard with KPI trends, a gauge and monthly charts" width="100%">
</p>

---

## 📊 By the numbers

<table>
<tr>
<td align="center"><h3>12</h3>domain modules</td>
<td align="center"><h3>31</h3>Eloquent models</td>
<td align="center"><h3>47</h3>migrations<br><sub>14 central + 33 per tenant</sub></td>
<td align="center"><h3>7</h3>ISO standards<br><sub>in the default catalog</sub></td>
</tr>
<tr>
<td align="center"><h3>320+</h3>PHP files</td>
<td align="center"><h3>260+</h3>TS / TSX files</td>
<td align="center"><h3>499</h3>backend tests<br><sub>Pest, on real PostgreSQL</sub></td>
<td align="center"><h3>342</h3>frontend tests<br><sub>Vitest</sub></td>
</tr>
</table>

## 🧩 The problem

An organization certified to ISO 9001, 14001 or 45001 has to prove, all year round, that its system works:

- Was every required activity done on time?
- What do the numbers say, and where is the evidence?
- What went wrong, who fixed it, and who verified the fix?

Those answers usually live in spreadsheets, and every organization measures different things. QMS lets an admin model the system in the browser, then runs the whole loop in one place:

<p align="center">
  <img src="docs/diagrams/compliance-loop.svg" alt="Compliance loop: structure, fields, records, formulas and dashboards measure the system; findings move from open to in progress, pending verification and closed, and can be reopened" width="100%">
</p>

## 🏢 Multi-tenancy

**One application, one database, one PostgreSQL schema per organization.** The subdomain decides which schema a request can see.

<p align="center">
  <img src="docs/diagrams/multi-tenancy.svg" alt="Multi-tenancy: the central domain uses the public schema; each tenant subdomain is identified, switched to its own schema, checked for active status and authorized" width="100%">
</p>

| Layer | How tenants are kept apart |
|---|---|
| **Data** | `search_path` points only at the tenant's schema. There is no `tenant_id` column to forget in a `WHERE` clause |
| **Routing** | Console routes are bound to the central domains, so a tenant subdomain can never match them |
| **Identity** | Two separate guards, `platform` and `web`, with different tables. An account in one organization does not exist in another |
| **Cache** | Redis, with every cache call tagged with the tenant |
| **Queue** | Jobs run on Redis. The tenant is stored in the job payload and restored before the job runs |
| **Files** | Evidence is stored under a per-tenant prefix and served only through temporary signed URLs |
| **Lifecycle** | Suspending an organization blocks its whole workspace with a `403`; its data stays intact |

**Onboarding is one action.** `ProvisionTenantJob` creates the schema, runs the tenant migrations and seeds the five roles. Every step is idempotent, so a failed run is simply retried.

**The Console never queries across schemas.** An hourly job visits each tenant and writes a rollup to the central `platform_metrics` table, so the portfolio page reads one table however many clients there are.

**Isolation is tested.** Dedicated suites cover structure, fields, records, formulas, widgets, dashboards, findings, reports and queued jobs.

> [!IMPORTANT]
> Behind PgBouncer, use `session` pooling. `transaction` mode can lose the `search_path` between statements, which breaks isolation.

## 📸 A look inside

### Platform Console: the consulting firm's side

<table>
<tr>
<td width="50%"><img src="docs/screenshots/console-dashboard.png" alt="Portfolio dashboard"><p align="center"><b>Portfolio</b> · what needs attention across all clients</p></td>
<td width="50%"><img src="docs/screenshots/console-organizations.png" alt="Organizations list"><p align="center"><b>Organizations</b> · systems, status and open work per client</p></td>
</tr>
</table>

### Organization workspace: the client's side

<table>
<tr>
<td width="50%"><img src="docs/screenshots/structure.png" alt="Structure editor"><p align="center"><b>Structure</b> · standards, departments, processes, activities</p></td>
<td width="50%"><img src="docs/screenshots/calculated-fields.png" alt="Calculated fields"><p align="center"><b>Calculated fields</b> · KPIs written as formulas</p></td>
</tr>
<tr>
<td width="50%"><img src="docs/screenshots/data-entry.png" alt="Data entry form"><p align="center"><b>Data entry</b> · a form generated from the admin's fields</p></td>
<td width="50%"><img src="docs/screenshots/finding.png" alt="Finding detail"><p align="center"><b>Finding</b> · root cause, corrective action, evidence, trail</p></td>
</tr>
</table>

<p align="center">
  <img src="docs/screenshots/audit-log.png" alt="Audit log" width="75%"><br>
  <b>Audit log</b> · who changed what, and when
</p>

## 🏗️ Architecture

A modular monolith: each module in `app/Modules` owns its models, actions, policies, controllers and events. PostgreSQL holds the data; Redis backs the cache, the queue and user sessions.

<p align="center">
  <img src="docs/diagrams/architecture.svg" alt="Architecture: React pages call a Laravel modular monolith where tenancy and access run first, then eight domain modules, shared notifications and audit, over PostgreSQL, Redis and evidence storage" width="100%">
</p>

| | Module | What it does |
|---|---|---|
| 🏢 | **Tenancy** | Provisioning, organizations, consultants, coverage, platform health |
| 🔐 | **Access** | Five roles, department scope, users |
| 🌳 | **Structure** | Management system → process → activity, with recurring schedules |
| 📝 | **Forms** | Seven dynamic field types and the records entered against them |
| 🧮 | **Formula** | Parser, evaluator and cycle detection for calculated KPIs |
| 📈 | **Analytics** | Widgets and drag-and-drop dashboards at every level |
| ⚠️ | **Findings** | Non-conformities, corrective actions, consultant notes |
| 📎 | **Evidence** | Uploads on a private disk or a remote file service |
| 📄 | **Reports** | Four registers, exported as branded PDF or CSV |
| 🔔 | **Notifications** | Tasks, deadline reminders, in-app alerts |
| 🛡️ | **Audit** | The append-only activity trail |
| 🧭 | **SetupWizard** | Guides an admin from an empty workspace to a live system |

### Design decisions that matter

| Decision | Why it matters |
|---|---|
| **Schema per tenant** rather than a shared table with `tenant_id` | A forgotten filter cannot leak another organization's data |
| **A purpose-built formula engine.** Text is parsed to a syntax tree and evaluated; nothing is ever passed to `eval` | Admins write `IF(actual >= target, 1, 0)` safely, and circular references are rejected on save |
| **An append-only audit log, enforced by a database trigger** | Even application code cannot rewrite history |
| **Permission × department.** One class, `RbacGate`, makes every decision | A manager's rights stop at their own departments |
| **No evidence, no closure.** The finding lifecycle is a strict state machine | A finding cannot be marked closed without proof |
| **Consultants never log in to a client's workspace.** They work from the Console, and access is checked against their assignments | Advice reaches the client without shared accounts, and opening a client is audited |
| **Generation-based widget cache.** New data bumps a counter instead of flushing | Only the affected widgets are recalculated |

## 📁 Repository layout

```
.
├── app/
│   ├── Modules/            # The 12 domain modules
│   ├── Providers/          # Central vs tenant routing, tenancy events
│   └── Shared/             # Cross-cutting concerns
├── database/
│   ├── migrations/         # Central schema
│   │   └── tenant/         # Runs inside every tenant schema
│   └── seeders/Demo/       # Five fictional organizations
├── resources/js/           # Pages, Components, Layouts, lib
├── routes/                 # platform.php (Console) · tenant.php (workspaces)
├── tests/                  # Unit, Feature, Tenancy, Platform, Tenant
└── docs/                   # Images used in this README
```

## 🔍 For reviewers: start here

| Look at | Why |
|---|---|
| [`RouteServiceProvider`](app/Providers/RouteServiceProvider.php) | How central and tenant traffic are separated |
| [`ProvisionTenantJob`](app/Modules/Tenancy/Jobs/ProvisionTenantJob.php) | Idempotent provisioning of a new organization |
| [`Formula/Services`](app/Modules/Formula/Services) | Parser, evaluator and cycle detector |
| [`ApproveAndCloseAction`](app/Modules/Findings/Actions/ApproveAndCloseAction.php) | The rules a finding must meet to close |
| [`WidgetCache`](app/Modules/Analytics/Services/WidgetCache.php) | Tenant-safe cache invalidation |
| [`tests/Tenancy`](tests/Tenancy) | Isolation, provisioning and queue context |

## 🚀 Run it locally

You need PHP 8.2+ with the `pgsql` and `redis` extensions, Node, PostgreSQL and Redis.

```bash
createdb qms
cp .env.example .env                              # then set DB_PASSWORD
composer install && npm install
php artisan key:generate
php artisan migrate
php artisan db:seed --class=DemoClientsSeeder     # five demo organizations
npm run build
php artisan serve
```

| Open | Sign in with (password: `password`) |
|---|---|
| `http://localhost:8000/login` | `admin@qms.test`: Platform Console |
| `http://rawafid.localhost:8000/login` | `fahad@rawafid.test`: organization admin |

```bash
# Tests
createdb qms_testing
php artisan test        # backend
npm run test            # frontend
./gate.sh               # everything: style, lint, types, tests, build (gate.ps1 on Windows)
```

---

<sub>Based on a real commercial system. All organizations, people and data shown are fictional demo data.</sub>
