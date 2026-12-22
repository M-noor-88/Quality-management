import type { LucideIcon } from 'lucide-react';

export interface NavItem {
    label: string;
    href: string;
    icon: LucideIcon;
    /** Placeholder items for modules not yet built in this sprint. */
    disabled?: boolean;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface BreadcrumbItem {
    label: string;
    href?: string;
}

export interface PlatformUser {
    id: number;
    name: string;
    email: string;
    role: 'super_admin' | 'consultant';
    roleLabel: string;
}

export type RoleSlug = 'admin' | 'manager' | 'auditor' | 'contributor' | 'viewer';

/** The authenticated tenant user (web guard), shared on every Inertia response. */
export interface TenantUser {
    id: number;
    name: string;
    email: string;
    role: RoleSlug | null;
    roleLabel: string | null;
    isAdmin: boolean;
    permissions: string[];
    departmentIds: number[];
}

export interface FlashProps {
    success?: string | null;
    error?: string | null;
    temporaryPassword?: { email: string; password: string } | null;
}

/** The payload stored on each in-app notification (the bell renders + deep-links from this). */
export interface NotificationData {
    type: string;
    title?: string;
    message: string;
    url?: string;
    taskId?: number;
    findingId?: number | null;
    correctiveActionId?: number | null;
}

/** One in-app notification for the bell. */
export interface NotificationItem {
    id: string;
    data: NotificationData;
    readAt: string | null;
    createdAt: string | null;
}

/** The bell's shared state — unread count + the latest few notifications. */
export interface NotificationsShared {
    unread: number;
    items: NotificationItem[];
}

/** The current organization — drives the rail's brand block and the header's home crumb. */
export interface TenantBrand {
    name: string;
    slug: string;
}

/** Queue depth beside each Console destination (mirrors ConsoleNavCounts::forUser). */
export interface ConsoleNavCounts {
    organizations: number;
    onboarding: number;
    consultation: number;
    leads: number;
}

/** Props shared with every Inertia page via HandleInertiaRequests::share(). */
export interface SharedProps {
    appName: string;
    auth: { platformUser: PlatformUser | null; user: TenantUser | null };
    /** Null on the central domain — the Console does not run inside a tenant. */
    tenant: TenantBrand | null;
    flash: FlashProps;
    /** In-app notifications for the bell — null on the central/platform side. */
    notifications?: NotificationsShared | null;
    /** Console rail tallies — null for anyone who is not signed-in platform staff. */
    nav?: ConsoleNavCounts | null;
    /**
     * Organization logo URLs keyed by slug — see `OrgLogoMap`. Shared once rather than carried on
     * every payload, so `OrgAvatar` renders the mark on any surface that draws a client without
     * that page's controller knowing anything about logos. Scoped to what the viewer may see.
     */
    orgLogos?: Record<string, string> | null;
    [key: string]: unknown;
}

export type MsStatus = 'active' | 'archived';
export type ActivityStatus = 'open' | 'closed';

/** A management system / standard (IMS — D8). */
export interface ManagementSystemNode {
    id: number;
    name: string;
    standardCode: string;
    description: string | null;
    status: MsStatus;
    sortOrder: number;
}

export interface DepartmentNode {
    id: number;
    name: string;
    code: string;
}

/** A process — the (management system × department) intersection. */
export interface ProcessNode {
    id: number;
    managementSystemId: number;
    departmentId: number;
    name: string;
    code: string;
    sortOrder: number;
}

export interface ActivityNode {
    id: number;
    processId: number;
    name: string;
    code: string;
    status: ActivityStatus;
    sortOrder: number;
}

/** Flat structure tree, shared by Wizard Step 2 and the standalone Structure page. */
export interface StructureTree {
    managementSystems: ManagementSystemNode[];
    departments: DepartmentNode[];
    processes: ProcessNode[];
    activities: ActivityNode[];
    /** Active names from the central standards catalog — the source for the standard dropdown. */
    standards: string[];
}

export type FieldType = 'number' | 'percentage' | 'text' | 'date' | 'dropdown' | 'boolean' | 'file';

/** A single end-user value of any field type. */
export type FieldValue = string | number | boolean | null;

/** The whitelisted validation rules stored on a field. */
export interface FieldValidationRules {
    min?: number;
    max?: number;
    allowed_values?: string[];
}

export interface FieldNode {
    id: number;
    activityId: number;
    name: string;
    technicalName: string;
    type: FieldType;
    isRequired: boolean;
    requiresEvidence: boolean;
    showInDashboard: boolean;
    showInReport: boolean;
    validationRules: FieldValidationRules;
    hasValues: boolean;
    sortOrder: number;
}

export type RecordStatus = 'draft' | 'submitted';

/** An uploaded evidence file (served only via its temporary signed downloadUrl). */
export interface EvidenceNode {
    id: number;
    originalName: string;
    mimeType: string;
    sizeBytes: number;
    isImage: boolean;
    downloadUrl: string;
}

/** One stored field value on a record — envelope unwrapped, evidence resolved. */
export interface FieldValueNode {
    fieldId: number;
    technicalName?: string;
    value: FieldValue;
    numericValue: number | null;
    evidence: EvidenceNode[];
}

/** One activity record (a single form filling for a period), keyed values by technical_name. */
export interface ActivityRecordNode {
    id: number;
    activityId: number;
    periodDate: string | null;
    status: RecordStatus;
    createdBy: number;
    createdByName: string | null;
    createdAt: string | null;
    values: Record<string, FieldValueNode>;
}

/** What the current user may do with records on a given activity (server-side gated). */
export interface DataEntryCapabilities {
    create: boolean;
    editAny: boolean;
    editOwn: boolean;
    delete: boolean;
    uploadEvidence: boolean;
}

/** The active record-history filters (mirrors the server RecordFilters DTO, camelCase echo). */
export interface RecordFilterValues {
    from?: string | null;
    to?: string | null;
    createdById?: number | null;
    status?: string | null;
}

/** The inputs the record filter bar offers — real contributors + the record statuses. */
export interface RecordFilterOptions {
    users: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
}

/** The live compliance posture of an activity's schedule (mirrors the backend ScheduleState enum). */
export type ScheduleState = 'on_track' | 'due_soon' | 'overdue';

/** An activity row on the Data Entry index. */
export interface DataEntryActivityItem {
    id: number;
    name: string;
    code: string;
    status: ActivityStatus;
    processName: string | null;
    managementSystemName: string | null;
    departmentName: string | null;
    fieldCount: number;
    recordCount: number;
    /** The current cycle's deadline — null when the activity carries no active schedule. */
    dueOn: string | null;
    /** Derived live, never stored. Null when there is no active schedule (or the activity is closed). */
    scheduleState: ScheduleState | null;
}

/** How a calculated field's result is presented (mirrors the backend OutputType enum). */
export type OutputType = 'number' | 'percentage' | 'currency';

/** A calculated field (formula KPI) on an activity — the editable contract for the editor. */
export interface CalculatedFieldNode {
    id: number;
    activityId: number;
    name: string;
    technicalName: string;
    expression: string;
    outputType: OutputType;
}

/**
 * An autocomplete candidate in the formula editor — a field or another calculated field, by
 * its technical name, kind-badged so authors can tell inputs from KPIs apart.
 */
export interface FormulaIdentifier {
    technicalName: string;
    label: string;
    kind: 'field' | 'calculated_field';
}

/**
 * A structured formula error shared by the live preview (server JSON) and the submit path
 * (parsed from `withErrors`). The same panel renders all three shapes.
 */
export type FormulaError =
    | { type: 'syntax'; message: string }
    | { type: 'unknown_reference'; message: string; reference: string }
    | { type: 'cycle'; message: string; cyclePath: number[] };

// ── Analytics: widgets & charts (Sprint 9) ──────────────────────────────────────────────────

/** The chart kinds a widget can render (mirrors the backend ChartType enum). */
export type ChartType = 'kpi' | 'line' | 'bar' | 'pie' | 'table';

/** How a widget folds many values into one (mirrors AggregationType). */
export type AggregationType = 'sum' | 'count' | 'avg' | 'min' | 'max';

/** Time bucketing for a time-series widget (mirrors TimeFilter). */
export type TimeFilter = 'all_time' | 'monthly' | 'quarterly' | 'yearly';

/** A selectable chart source — a raw field or a calculated field (KPI). */
export interface ChartSource {
    id: number;
    kind: 'field' | 'calculated_field';
    label: string;
    technicalName: string;
    activityId: number;
    activityName: string | null;
    /** Numeric fields (and all calc fields) can be summed/averaged; others only counted. */
    isNumeric: boolean;
    outputType: OutputType | null;
    /** The raw field type (null for calculated fields) — drives the builder's breakdown/file hints. */
    fieldType: FieldType | null;
    /** Choice/Yes-No/text — a Pie, Bar or Table of it breaks down by value (Feature A). */
    isCategorical: boolean;
    /** A File field, or one that requires evidence — surfaces download links in a Table (Feature B). */
    hasFiles: boolean;
}

/** One of a widget's data inputs — a field or a calculated field. */
export interface WidgetSourceRef {
    kind: 'field' | 'calculated_field';
    id: number;
    label: string;
}

/** A widget definition — the editable contract for the chart wizard and the widget list. */
export interface WidgetNode {
    id: number;
    name: string;
    chartType: ChartType;
    /** One or more sources — a series/slice/column/tile each. */
    sources: WidgetSourceRef[];
    /** The sources joined for display (the card subtitle). */
    sourceLabel: string;
    aggregation: AggregationType | null;
    /** The default time grouping; the viewer overrides it at view time. */
    timeFilter: TimeFilter;
    config: Record<string, unknown>;
}

/** A KPI tile — one per source. */
export interface KpiTile {
    label: string;
    value: number | null;
    period: string | null;
}

/** A table cell that links out (a file/evidence download), rendered as an anchor by DataTable. */
export interface TableLink {
    href: string;
    label: string;
}

/** One table cell — a label, a number, empty, or a download link (Feature B). */
export type TableCell = string | number | null | TableLink;

/**
 * Resolved chart data from the ChartData endpoint, discriminated by `type` and matching the
 * backend ChartDataResolver output. `format` drives number formatting (number/percentage/currency).
 * Multi-source widgets yield one series (line/bar), slice (pie), column (table) or tile (KPI) each.
 * A single categorical field instead yields a value breakdown (`distribution: true`) — each value a
 * bar/slice/row with its share % (Feature A). A table may carry per-column `columnFormats` (so a
 * Share column reads "40%" while Count stays a plain number) and `TableLink` cells (Feature B).
 */
export type ChartData =
    | { type: 'kpi'; format: OutputType; tiles: KpiTile[] }
    | {
          type: 'line' | 'bar';
          format: OutputType;
          categories: string[];
          series: { name: string; data: (number | null)[] }[];
          distribution?: boolean;
      }
    | { type: 'pie'; format: OutputType; labels: string[]; values: number[]; distribution?: boolean }
    | {
          type: 'table';
          format: OutputType;
          columns: string[];
          rows: TableCell[][];
          columnFormats?: OutputType[];
      };

// ── Dashboards: multi-level + drag-and-drop builder (Sprint 10) ─────────────────────────────

/** The level a dashboard belongs to (mirrors the backend ScopeType enum). */
export type ScopeType =
    | 'activity'
    | 'process'
    | 'department'
    | 'management_system'
    | 'company'
    | 'home';

/** A widget's placement on the grid ({x,y,w,h} for react-grid-layout). */
export interface WidgetPlacement {
    widgetId: number;
    x: number;
    y: number;
    w: number;
    h: number;
}

/** A not-yet-placed widget — the drag-from-palette entry. */
export interface PaletteWidget {
    id: number;
    name: string;
    chartType: ChartType;
}

/** One scope's dashboard: placed widgets (rendered live), their positions, and the palette. */
export interface DashboardPayload {
    id: number;
    scopeType: ScopeType;
    scopeId: number | null;
    name: string;
    placements: WidgetPlacement[];
    widgets: WidgetNode[];
    availableWidgets: PaletteWidget[];
}

/** A scope the user can switch to in the dashboard switcher. */
export interface DashboardScopeLink {
    type: ScopeType;
    id: number | null;
    name: string;
    href: string;
}

/** Department + management-system options for the unified DashboardFilter. */
export interface DashboardFilterOptions {
    departments: { id: number; name: string }[];
    managementSystems: { id: number; name: string; standardCode: string }[];
}

/** The unified dashboard filter state — date range + department + management system. */
export interface DashboardFilters {
    from?: string;
    to?: string;
    departmentId?: number | null;
    managementSystemId?: number | null;
}

// ── Org executive home (Sprint 14) ──────────────────────────────────────────────────────────

/** Department-scoped operational KPIs on the org home (mirrors OverviewMetrics::kpis). */
export interface OverviewKpis {
    openFindings: number;
    overdueFindings: number;
    closedFindings: number;
    /** Closed ÷ total, as a percentage; null when there are no findings yet. */
    closureRate: number | null;
    activeActivities: number;
}

/** The viewing user's personal queue on the org home. */
export interface OverviewFocus {
    myOpenFindings: number;
    myPendingTasks: number;
    myOverdueTasks: number;
}

/** One overdue/due-soon scheduled activity listed on the compliance card. */
export interface OverviewScheduleItem {
    activityId: number;
    name: string;
    department: string | null;
    dueOn: string;
    state: 'overdue' | 'due_soon';
}

/** Compliance-schedule posture on the org home (mirrors OverviewMetrics::schedule), department-scoped. */
export interface OverviewSchedule {
    overdue: number;
    dueSoon: number;
    onTrack: number;
    items: OverviewScheduleItem[];
}

/** One audit event in the home activity feed (admin-only). */
export interface OverviewFeedItem {
    id: number;
    description: string;
    subject: string | null;
    causer: string | null;
    at: string | null;
}

/**
 * How much quality system exists in the viewer's scope (mirrors OverviewMetrics::structure) —
 * the activated standards and the size of each level beneath them. All zeros on an org that has
 * not run setup yet, which is a state the home says out loud rather than showing six noughts.
 */
export interface OverviewStructure {
    /** Activated standard codes, in display order (e.g. `["ISO 9001:2015"]`). */
    standards: string[];
    departments: number;
    processes: number;
    activities: number;
    fields: number;
    users: number;
}

/**
 * The curated org-home payload (mirrors OverviewMetrics::forUser). `severity` is null when the
 * viewer lacks `view_dashboard`, so the page never receives data it may not show. The findings
 * trend, the per-standard split and the audit feed live on Analytics / the user's own boards /
 * the Audit Log — the home neither renders nor requests them.
 */
export interface OverviewPayload {
    kpis: OverviewKpis;
    focus: OverviewFocus;
    schedule: OverviewSchedule;
    severity: ChartData | null;
    structure: OverviewStructure;
    canViewAnalytics: boolean;
}

// ── Findings & corrective actions (Sprint 11) ───────────────────────────────────────────────

export type FindingSeverity = 'major' | 'minor' | 'info';
export type FindingStatus = 'open' | 'in_progress' | 'pending_verification' | 'closed' | 'reopened';
export type ActionStatus = 'open' | 'in_progress' | 'implemented' | 'verified' | 'closed';

/** A finding row in the list (mirrors FindingData::row). */
export interface FindingRow {
    id: number;
    title: string;
    severity: FindingSeverity;
    status: FindingStatus;
    managementSystem: string | null;
    department: string | null;
    owner: string | null;
    dueDate: string | null;
    isOverdue: boolean;
}

/** Derived KPI counts on the findings index. */
export interface FindingKpis {
    total: number;
    open: number;
    overdue: number;
    closed: number;
}

/** A corrective action (CAPA) on a finding. */
export interface CorrectiveActionNode {
    id: number;
    rootCause: string | null;
    actionPlan: string | null;
    owner: string | null;
    status: ActionStatus;
    targetDate: string | null;
    implementedAt: string | null;
    verifiedBy: string | null;
    verifiedAt: string | null;
    evidence: EvidenceNode[];
}

/** Which workflow actions the current user may take (server-computed, role + status). */
export interface FindingCapabilities {
    addCorrectiveAction: boolean;
    implement: boolean;
    approveClose: boolean;
    reopen: boolean;
    attachEvidence: boolean;
    /** May reply on the discussion thread (`edit` in the finding's department). */
    comment: boolean;
}

/** Who authored a finding comment — an internal org user, or an assigned consultant. */
export type CommentAuthorKind = 'org_user' | 'consultant';

/** One message on a finding's discussion thread (mirrors FindingData::comments). */
export interface FindingComment {
    id: number;
    authorName: string;
    authorKind: CommentAuthorKind;
    body: string;
    createdAt: string | null;
}

/** A derived timeline event on a finding. */
export interface FindingTimelineEvent {
    label: string;
    at: string | null;
    by: string | null;
}

/** Full finding detail for the Show page. */
export interface FindingDetail extends FindingRow {
    clauseRef: string | null;
    description: string | null;
    raisedBy: string | null;
    closedBy: string | null;
    closedAt: string | null;
    createdAt: string | null;
    correctiveActions: CorrectiveActionNode[];
    evidence: EvidenceNode[];
    comments: FindingComment[];
    capabilities: FindingCapabilities;
    timeline: FindingTimelineEvent[];
}

/** A `{value,label}` option (e.g. severities) for the finding form. */
export interface SeverityOption {
    value: FindingSeverity;
    label: string;
}

// ── Tasks (Sprint 12) ───────────────────────────────────────────────────────────────────────

export type TaskStatus = 'pending' | 'in_progress' | 'done';
export type TaskPriority = 'low' | 'medium' | 'high';

/** A task row on "My Pending Tasks" (mirrors TaskData::row). */
export interface TaskRow {
    id: number;
    title: string;
    description: string | null;
    status: TaskStatus;
    priority: TaskPriority;
    dueDate: string | null;
    isOverdue: boolean;
    findingId: number | null;
    findingTitle: string | null;
    createdAt: string | null;
    completedAt: string | null;
}

/** Derived KPI counts on the tasks page. */
export interface TaskKpis {
    pending: number;
    overdue: number;
    done: number;
}

// ── Audit log (Sprint 12) ───────────────────────────────────────────────────────────────────

/** A single before/after field change in an audit entry (old → new). */
export interface AuditChange {
    field: string;
    old: string | null;
    new: string | null;
}

/** One audit-log entry — who/when/what (mirrors AuditData::row). */
export interface AuditEntry {
    id: number;
    description: string;
    event: string | null;
    logName: string | null;
    subjectType: string | null;
    subjectId: number | null;
    causer: string | null;
    at: string | null;
    changes: AuditChange[];
}

/** The audit viewer's active filters. */
export interface AuditFilters {
    causerId: number | null;
    subjectType: string | null;
}

// ── Setup Wizard orchestration (Sprint 13) ──────────────────────────────────────────────────

/** Roll-up counts for the Review step (mirrors SetupWizardService::summary). */
export interface WizardSummary {
    managementSystems: number;
    departments: number;
    processes: number;
    activities: number;
    fields: number;
    calculatedFields: number;
    widgets: number;
    users: number;
}

/** One advisory validation result on the Review step (warnings only — never blocks activation). */
export interface WizardWarning {
    code: string;
    message: string;
    scope: string | null;
}

/** A `{id,name}` option (roles in the wizard's user step). */
export interface WizardOption {
    id: number;
    name: string;
}

/** A team member row shown in the wizard's Users & Access step. */
export interface WizardUserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    departments: string[];
}

export type OrgStatus = 'active' | 'suspended' | 'archived';

export interface Organization {
    id: string;
    name: string;
    slug: string;
    status: OrgStatus;
    primaryStandard: string | null;
    usersCount: number;
    dashboardsCount: number;
    standardsInUse: string[];
    /** Has the client finished building its quality system? False until the rollup says so. */
    setupCompleted: boolean;
    createdAt: string | null;
    findingsOpen: number;
    findingsOverdue: number;
    closureRate: number | null;
    lastActivityAt: string | null;
    /**
     * Has the rollup ever reported on this client? Separates a measured zero from an unmeasured
     * one (§5 rule 5) — without it a brand-new organization looks like a spotless one.
     */
    measured: boolean;
    consultants: { id: number; name: string }[];
}

/** The richer per-org rollups surfaced on the org profile (mirrors OrganizationController::show). */
export interface OrganizationMetrics {
    findingsOpen: number;
    findingsClosed: number;
    findingsOverdue: number;
    closureRate: number | null;
    setupCompleted: boolean;
    lastActivityAt: string | null;
    refreshedAt: string | null;
    hasMetrics: boolean;
}

// ── Platform portfolio analytics (Sprint 15) ────────────────────────────────────────────────

/** Portfolio KPIs on the Platform Console home (mirrors PlatformAnalyticsData::kpis). */
export interface PlatformKpis {
    organizations: number;
    active: number;
    suspended: number;
    archived: number;
    users: number;
    /** % of orgs that completed setup; null when there are no orgs. */
    setupCompletionRate: number | null;
    setupCompleted: number;
    openFindings: number;
    overdueFindings: number;
    /** Average per-org closure rate (orgs with findings only); null when none. */
    avgClosureRate: number | null;
    standardsInUse: number;
    /** Denominators that make the portfolio totals readable — "247 open across 18 clients". */
    clientsWithOpenFindings: number;
    clientsWithOverdue: number;
}

/**
 * Which direction of change is the good one. Colour follows meaning, not sign: findings going up
 * is bad, setup completion going up is good, and a delta chip that gets this backwards is worse
 * than no delta at all.
 */
export type TrendPolarity = 'higher-is-better' | 'lower-is-better';

/**
 * One headline figure with the measured trend behind it (mirrors PlatformAnalyticsData::card).
 *
 * `series` is **empty** whenever the history cannot support a trend — fewer than two daily
 * snapshots — and `deltaPct` / `spanDays` are then null. The card states that instead of drawing a
 * flat line, so a sparkline on screen always means real measured movement.
 */
export interface PlatformTrendCard {
    value: number | null;
    polarity: TrendPolarity;
    /** The measured points, oldest first. Empty when there is not enough history. */
    series: number[];
    deltaAbs: number | null;
    deltaPct: number | null;
    /** Days actually covered by `series` — never assume the full 30-day window. */
    spanDays: number | null;
}

/** One segment of the portfolio account-state bar (mirrors PlatformAnalyticsData::statusMix). */
export interface PlatformStatusSegment {
    key: OrgStatus;
    label: string;
    count: number;
    percent: number;
}

/** One actionable item in the Console work queue — a real count that links to the rows behind it. */
export interface PlatformQueueItem {
    key: string;
    count: number;
    /** Pluralised noun phrase, e.g. "clients stalled in setup". */
    label: string;
    /** The qualifying clause under it, e.g. "onboarded over 14 days ago". */
    detail: string;
    tone: 'danger' | 'warn' | 'info';
    href: string;
}

/** One client-org row in the per-org health table, with a users-over-time sparkline. */
export interface PlatformOrgHealth {
    id: string;
    name: string;
    slug: string;
    status: OrgStatus;
    users: number;
    openFindings: number;
    overdueFindings: number;
    /** % of this client's findings that are closed; null when the rollup has never run for it. */
    closureRate: number | null;
    setupCompleted: boolean;
    standards: string[];
    /** Names of the consultants assigned to advise this client. Empty = uncovered. */
    consultants: string[];
    lastActivity: string | null;
    onboardedAt: string | null;
    /** Users over the last 8 snapshots. Empty when there is not enough history to show direction. */
    sparkline: number[];
}

/** The stage a client has actually reached, derived from the rollup — there is no stage column. */
export type OnboardingStage = 'provisioning' | 'awaiting_admin' | 'building' | 'live';

/** One client on the onboarding pipeline (mirrors PlatformAnalyticsData::pipelineRow). */
export interface PipelineRow {
    id: string;
    name: string;
    slug: string;
    status: OrgStatus;
    stage: OnboardingStage;
    users: number;
    standards: string[];
    primaryStandard: string | null;
    openFindings: number;
    onboardedAt: string | null;
    /**
     * Days since the organization was created — **not** days in the current stage. Nothing
     * timestamps a stage transition, so the UI must label this for what it is.
     */
    daysSinceOnboarding: number | null;
    lastActivity: string | null;
    consultants: string[];
    stalled: boolean;
}

/** The onboarding pipeline payload (mirrors PlatformAnalyticsData::pipeline). */
export interface PlatformPipeline {
    rows: PipelineRow[];
    /** Days after onboarding at which a client that is not live counts as stalled. */
    stalledAfterDays: number;
    refreshedAt: string | null;
}

/** One management system and how much of the portfolio runs it. */
export interface StandardShare {
    label: string;
    count: number;
    percent: number;
}

/** Where the portfolio sits on the onboarding path (mirrors PlatformAnalyticsData::onboardingSummary). */
export interface OnboardingSummary {
    stages: Record<OnboardingStage, number>;
    stalled: number;
    /** Days the *worst* stalled client has been waiting — null when nothing is stalled. */
    oldestStalledDays: number | null;
    stalledAfterDays: number;
}

/** One consultant's current load. */
export interface ConsultantLoadRow {
    id: number;
    name: string;
    clients: number;
    openFindings: number;
}

/** Who is carrying which clients (mirrors PlatformAnalyticsData::coverage). Super admin only. */
export interface CoverageSummary {
    consultants: ConsultantLoadRow[];
    unassignedClients: number;
    /** The largest client count on the roster — the bars are drawn relative to it. */
    busiest: number | null;
}

/** One entry in the recent platform-activity feed. */
export interface PlatformActivityItem {
    id: number;
    action: string;
    actor: string | null;
    tenant: string | null;
    tenantSlug: string | null;
    /** The context recorded with the action — a suspension reason, a consultant's name, an email. */
    properties: Record<string, unknown> | null;
    createdAt: string | null;
}

/** The curated platform portfolio payload (mirrors PlatformAnalyticsData::forUser). */
export interface PlatformAnalytics {
    kpis: PlatformKpis;
    /** The headline cards, each with its own measured trend. */
    cards: {
        organizations: PlatformTrendCard;
        users: PlatformTrendCard;
        openFindings: PlatformTrendCard;
        overdueFindings: PlatformTrendCard;
        setupRate: PlatformTrendCard;
    };
    statusMix: PlatformStatusSegment[];
    /** What needs a human today. Empty means the portfolio is genuinely clear. */
    queue: PlatformQueueItem[];
    health: PlatformOrgHealth[];
    /** Portfolio charts. Every one but `orgGrowth` is null until two daily snapshots exist. */
    trends: {
        findings: ChartData | null;
        orgGrowth: ChartData;
        users: ChartData | null;
        setup: ChartData | null;
    };
    byStandard: StandardShare[];
    onboarding: OnboardingSummary;
    /** Null for a consultant — another consultant's workload is not their business. */
    coverage: CoverageSummary | null;
    activity: PlatformActivityItem[];
    /** Distinct days of history behind the trends — stated in the UI, never assumed. */
    historyDays: number;
    refreshedAt: string | null;
}

// ── Coverage (mirrors App\Modules\Tenancy\Support\CoverageData) ─────────────────────────────

/** Where a client sits on the coverage question: served, going quiet, or nobody's. */
export type CoverageState = 'covered' | 'at_risk' | 'uncovered';

/** One consultant's relationship to one client, from that client's point of view. */
export interface CoverageOwner {
    id: number;
    name: string;
    lastContactAt: string | null;
    /** Days since this consultant last opened this client, floored at their assignment date. */
    daysSilent: number | null;
}

/** One client's coverage state. */
export interface CoverageClient {
    id: string;
    name: string;
    slug: string;
    status: OrgStatus;
    primaryStandard: string | null;
    setupCompleted: boolean;
    coverage: CoverageState;
    owners: CoverageOwner[];
    /** The silence window this client is judged against — 14 days onboarding, 30 live. */
    window: number;
    /** Days since anyone assigned last opened it. Null when nobody is assigned. */
    daysSilent: number | null;
    lastContactAt: string | null;
    assignedSince: string | null;
    /** The client's own pulse — when its users last did anything. Null until the rollup sees it. */
    lastActivityAt: string | null;
    daysSinceOnboarding: number | null;
    openFindings: number;
    overdueFindings: number;
    users: number;
}

/** One segment of the coverage band. */
export interface CoverageSegment {
    key: CoverageState;
    label: string;
    count: number;
    tone: 'ok' | 'warn' | 'danger';
}

/** One consultant's book of work. */
export interface CoverageRosterRow {
    id: number;
    name: string;
    clients: number;
    onboarding: number;
    live: number;
    openFindings: number;
    overdueFindings: number;
    /** How many of their clients they personally have not opened inside the window. */
    silentClients: number;
    /** Their longest-untouched client, in days. Null when they carry nobody. */
    oldestSilentDays: number | null;
    lastContactAt: string | null;
}

/**
 * One consultant's bar in the load breakdown. Maps to `DistributionRow` at the render site —
 * the server sends `null` for "no tone", which is not the same as the component's optional key.
 */
export interface CoverageLoadBar {
    label: string;
    meta: string;
    percent: number;
    tone: 'warn' | null;
}

/** A standard the portfolio runs, and how many consultants have ever been assigned to one. */
export interface CoverageStandardRow {
    code: string;
    clients: number;
    consultants: number;
}

/** One assignment change in the coverage feed. */
export interface CoverageAssignmentEvent {
    id: number;
    action: 'assigned_consultant' | 'unassigned_consultant';
    actor: string | null;
    tenant: string | null;
    tenantSlug: string | null;
    consultant: string | null;
    createdAt: string | null;
}

/** The Coverage page payload (mirrors CoverageData::forUser). Super admin only. */
export interface CoveragePayload {
    summary: {
        clients: number;
        covered: number;
        atRisk: number;
        uncovered: number;
        consultants: number;
        idle: number;
    };
    segments: CoverageSegment[];
    uncovered: CoverageClient[];
    silent: CoverageClient[];
    roster: CoverageRosterRow[];
    load: CoverageLoadBar[];
    standards: CoverageStandardRow[];
    assignments: CoverageAssignmentEvent[];
    thresholds: { live: number; onboarding: number };
    refreshedAt: string | null;
}

// ── System health (Platform Console → /health) ──────────────────────────────────────────────

/**
 * How a health signal reads.
 *
 * `idle` is deliberately distinct from `ok`: a platform with no clients, or a figure the rollup has
 * not collected yet, is **unmeasured**, not healthy. Painting it green would be the page claiming a
 * verdict it has not earned. `info` is a figure with no good/bad direction at all — evidence
 * storage growing is both a client using the product and a cost, so it is reported without one.
 */
export type HealthState = 'ok' | 'warn' | 'down' | 'info' | 'idle';

/** One verdict in the band across the top of the page (mirrors PlatformHealthData::signals). */
export interface HealthSignal {
    key: 'rollup' | 'jobs' | 'storage' | 'adoption';
    label: string;
    state: HealthState;
    /** The figure or state, already formatted server-side. */
    headline: string;
    /** The sentence under it — always a denominator or a consequence, never a restatement. */
    detail: string;
}

/** The identity every list row on the health page carries. */
export interface HealthClient {
    id: string;
    name: string;
    slug: string;
    status: OrgStatus;
}

/** A client the rollup has fallen behind on, measured against the newest run — not against now. */
export interface HealthStaleClient extends HealthClient {
    refreshedAt: string;
    minutesBehind: number;
}

/** A client that existed at the last run and was not rolled up by it. */
export interface HealthMissingClient extends HealthClient {
    createdAt: string;
}

/** Rollup freshness — the panel every other figure in the Console depends on. */
export interface HealthRollup {
    state: HealthState;
    newestAt: string | null;
    oldestAt: string | null;
    /** Age of the newest run in whole minutes. Null when the rollup has never completed. */
    ageMinutes: number | null;
    expectedEveryMinutes: number;
    lateAfterMinutes: number;
    clients: number;
    rolledUp: number;
    /** Provisioned since the last run — not skipped, just not due yet. */
    pending: number;
    stale: HealthStaleClient[];
    missing: HealthMissingClient[];
}

/** Failed jobs of one class, collapsed into a single row (rule 13). */
export interface HealthFailureGroup {
    job: string;
    queue: string;
    count: number;
    newestAt: string;
    /** First line of the stack trace — the exception class and its message. */
    message: string;
}

/** Queue and failed-job state. */
export interface HealthJobs {
    state: HealthState;
    /** The configured queue driver, so the depth figure can be read in context. */
    connection: string;
    /** Null when the queue backend could not be reached — which is itself worth saying. */
    depth: number | null;
    failed: number;
    failedRecent: number;
    windowHours: number;
    newestFailureAt: string | null;
    groups: HealthFailureGroup[];
}

/** A client carrying evidence, with its share of the portfolio footprint. */
export interface HealthStorageClient extends HealthClient {
    bytes: number;
    share: number;
}

/**
 * Evidence storage. Carries no polarity: growth here is a client using the product *and* a hosting
 * cost, and nothing in the system records a quota to measure it against.
 */
export interface HealthStorage {
    /** False until the rollup has run at least once — zeros would otherwise read as measurements. */
    measured: boolean;
    totalBytes: number;
    /** Clients carrying any evidence at all. */
    clients: number;
    /** Clients in scope, so `clients` has a denominator. */
    scope: number;
    /** Change over `spanDays`. Null until two daily snapshots exist. */
    growthBytes: number | null;
    spanDays: number | null;
    top: HealthStorageClient[];
}

/** A live client with seats issued and nobody signing in. */
export interface HealthDormantClient extends HealthClient {
    users: number;
    lastActivityAt: string | null;
    daysQuiet: number | null;
}

/** One client's seat usage as a bar. */
export interface HealthAdoptionBar {
    label: string;
    slug: string;
    meta: string;
    percent: number;
    tone: 'warn' | 'danger' | null;
}

/**
 * Seat adoption across the portfolio.
 *
 * `measured` / `unmeasured` are load-bearing, not diagnostics. `active_users_30d` defaults to zero,
 * so a client whose workspace was demonstrably used inside the window while its active-seat count
 * reads zero is a contradiction — the figure has not been collected for it yet. Those clients are
 * excluded from the rate and from `dormant` and counted here instead, which is what stops the page
 * reporting the whole portfolio as dormant on the first morning after deploy.
 */
export interface HealthAdoption {
    state: HealthState;
    seats: number;
    active: number;
    /** Null when no seats exist — `—`, never `0%` (rule 5). */
    rate: number | null;
    measured: number;
    unmeasured: number;
    windowDays: number;
    card: PlatformTrendCard;
    dormant: HealthDormantClient[];
    bars: HealthAdoptionBar[];
}

/** The System health payload (mirrors PlatformHealthData::build). Super admin only. */
export interface PlatformHealth {
    signals: HealthSignal[];
    rollup: HealthRollup;
    jobs: HealthJobs;
    storage: HealthStorage;
    adoption: HealthAdoption;
    scope: { clients: number; live: number; suspended: number };
    generatedAt: string;
}

/* ── Account (/settings) — mirrors PlatformSettingsData ──────────────────────────────────── */

/** The signed-in staff member's own `platform_users` row. */
export interface SettingsAccount {
    id: number;
    name: string;
    email: string;
    role: 'super_admin' | 'consultant';
    roleLabel: string;
    isActive: boolean;
    createdAt: string | null;
}

/** One client a consultant is assigned to, for the scope statement. */
export interface SettingsScopeClient {
    id: string;
    name: string;
    slug: string;
    status: string;
}

/**
 * What the role grants, counted in clients. `clients` is null for a super admin — they reach every
 * organization without an assignment, so there is no list to render and a `[]` would read as "none".
 */
export interface SettingsScope {
    isSuperAdmin: boolean;
    organizations: number;
    clients: SettingsScopeClient[] | null;
}

/**
 * Credential facts plus the two things the Console genuinely cannot do. Both flags are sent as
 * `false` rather than omitted so the UI states the limitation instead of implying the capability.
 */
export interface SettingsSecurity {
    /** Null means never changed — provable here, see PlatformSettingsData's class docblock. */
    passwordChangedAt: string | null;
    passwordAgeDays: number | null;
    accountAgeDays: number | null;
    sessionLifetimeMinutes: number;
    /** Redis sessions with no AuthenticateSession middleware: a password change cannot log out elsewhere. */
    canRevokeOtherSessions: boolean;
    /** Phase 1 has no outbound mail, so a locked-out staff member still needs a super admin. */
    canResetByEmail: boolean;
}

/** One of your own audit rows. Carries `ip`, which the portfolio feed deliberately withholds. */
export interface SettingsTrailItem {
    id: number;
    action: string;
    tenant: string | null;
    tenantSlug: string | null;
    ip: string | null;
    createdAt: string | null;
}

/** One Console account on the staff roster. */
export interface SettingsStaffRow {
    id: number;
    name: string;
    email: string;
    role: 'super_admin' | 'consultant';
    roleLabel: string;
    isActive: boolean;
    isYou: boolean;
    /** Meaningful for a consultant only — a super admin needs no assignment to reach a client. */
    assignedCount: number;
    createdAt: string | null;
    passwordChangedAt: string | null;
    lastActionAt: string | null;
}

/** The staff roster and its tallies. Super admin only; null in a consultant's payload. */
export interface SettingsStaff {
    rows: SettingsStaffRow[];
    total: number;
    superAdmins: number;
    consultants: number;
    inactive: number;
    /** Accounts still on the password they were created with. */
    neverChanged: number;
}

/** The Account page payload (mirrors PlatformSettingsData::build). */
export interface PlatformSettings {
    account: SettingsAccount;
    scope: SettingsScope;
    security: SettingsSecurity;
    trail: SettingsTrailItem[];
    staff: SettingsStaff | null;
}

/** A contact-us enquiry in the super-admin inbox (mirrors LeadController::index). */
export interface LeadRow {
    id: number;
    name: string;
    email: string;
    company: string | null;
    message: string;
    handledAt: string | null;
    handledBy: string | null;
    createdAt: string | null;
}

// ── Consultant consultation (Sprint 17) ─────────────────────────────────────────────────────

export type NoteStatus = 'open' | 'acknowledged';

/** A consultant in the assignment roster (Platform Console). */
export interface ConsultantOption {
    id: number;
    name: string;
    email: string;
    isActive: boolean;
}

/** A consultant row on the management page (roster + assignment count). */
export interface ConsultantRow {
    id: number;
    name: string;
    email: string;
    isActive: boolean;
    assignedCount: number;
    createdAt: string | null;
}

/** One consultant's own record on their profile / edit pages. */
export interface ConsultantDetail {
    id: number;
    name: string;
    email: string;
    isActive: boolean;
    createdAt: string | null;
}

/** A client on a consultant's profile, with the rollup facts that say how it is doing. */
export interface ConsultantClientRow {
    id: string;
    name: string;
    slug: string;
    status: OrgStatus;
    primaryStandard: string | null;
    openFindings: number;
    overdueFindings: number;
    usersCount: number;
    lastActivityAt: string | null;
}

/** One Console action a consultant took (mirrors ConsultantController::show). */
export interface ConsultantAuditItem {
    id: number;
    action: string;
    tenant: string | null;
    createdAt: string | null;
}

/** A client card on the consultant's Consultation index. */
export interface ConsultationClient {
    id: string;
    name: string;
    slug: string;
    status: OrgStatus;
    primaryStandard: string | null;
    openFindings: number;
    usersCount: number;
}

/** The org header shown across the Console consultation workspace. */
export interface ConsultationOrg {
    name: string;
    slug: string;
    status: OrgStatus;
}

/** A finding row in the Console consultation workspace (read-only) + its thread size. */
export interface ConsultationFindingRow extends FindingRow {
    commentsCount: number;
}

/** A finding's read-only detail in the Console, with its discussion thread. */
export interface ConsultationFinding extends FindingRow {
    clauseRef: string | null;
    description: string | null;
    raisedBy: string | null;
    createdAt: string | null;
    comments: FindingComment[];
}

/** One org-level consultation note (mirrors ConsultationNotesData::row). */
export interface ConsultationNote {
    id: number;
    title: string;
    body: string;
    author: string;
    managementSystem: string | null;
    status: NoteStatus;
    acknowledgedBy: string | null;
    acknowledgedAt: string | null;
    createdAt: string | null;
}

/** The org header on the consultant's client workspace (the Overview tab needs a couple of facts). */
export interface ConsultationWorkspaceOrg extends ConsultationOrg {
    primaryStandard: string | null;
    usersCount: number;
}

/** The whole-org executive overview a consultant sees (mirrors OverviewMetrics::forOrganization). */
export interface ConsultationOverview {
    kpis: OverviewKpis;
    schedule: OverviewSchedule;
    trend: ChartData | null;
    severity: ChartData | null;
    byStandard: ChartData | null;
    feed: OverviewFeedItem[];
}

// ── Activity scheduling — compliance reminders ──────────────────────────────────────────────

/** How often a scheduled activity recurs (mirrors the backend ScheduleFrequency enum). */
export type ScheduleFrequency = 'weekly' | 'monthly' | 'quarterly' | 'yearly';

/** An activity's recurring schedule (mirrors ActivityScheduleData::one), or null when unscheduled. */
export interface ActivitySchedule {
    frequency: ScheduleFrequency;
    nextDueOn: string;
    reminderLeadDays: number;
    isActive: boolean;
}

/** A frequency choice for the schedule panel's select. */
export interface ScheduleFrequencyOption {
    value: ScheduleFrequency;
    label: string;
}

/** An activity the consultant can pick in the read-only data-records browser. */
export interface ConsultationActivityOption {
    id: number;
    name: string;
    context: string;
}

// ── Reports & exports (Sprint 18) ───────────────────────────────────────────────────────────

/** A register's export format (mirrors ExportFormat). */
export type ReportExportFormat = 'pdf' | 'csv';

/** One register card on the Reports catalog (mirrors ReportKey). */
export interface ReportCatalogItem {
    key: string;
    title: string;
    description: string;
}

/** A status filter choice for a register (mirrors ReportKey::statusOptions). */
export interface ReportStatusOption {
    value: string;
    label: string;
}

/** The filter bar's options for a register — scoped departments, standards, and statuses. */
export interface ReportFilterOptions {
    departments: { id: number; name: string }[];
    managementSystems: { id: number; name: string }[];
    statuses: ReportStatusOption[];
}

/** The active filter state for a register (mirrors ReportFilters::toArray). */
export interface ReportFilters {
    from?: string | null;
    to?: string | null;
    departmentId?: number | null;
    managementSystemId?: number | null;
    status?: string | null;
}

/** A report's identity on the Show page. */
export interface ReportMeta {
    key: string;
    title: string;
    description: string;
}

/** One register's cell value — positionally aligned to its columns. */
export type ReportCell = string | number | null;
