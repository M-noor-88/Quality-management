<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingSeverity;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Models\CorrectiveAction;
use App\Modules\Findings\Models\Finding;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Actions\StoreActivityRecordAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Tenancy\Actions\ProvisionTenantAction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the "ABC Medical Supplies Co." scenario (from سيناريو.pdf) into its own tenant schema.
 *
 * Run: php artisan db:seed --class=Database\\Seeders\\AbcMedicalScenarioSeeder
 *
 * The PDF describes a full 6-step Setup Wizard + demo/transaction data for an ISO 9001 QMS. This
 * seeder maps that scenario onto QMS's real model, adjusting where the PDF and our system differ:
 *
 *   - Role "CEO" → our fixed role **Admin** (Manager/Contributor kept as-is; Auditor/Viewer unused).
 *   - Findings & CAPA are their OWN modules (findings / corrective_actions tables), NOT activity
 *     records — the "Record Finding" / "Create CAPA" activities are kept as structure only.
 *   - PDF field types with no equivalent are folded to ours: Text Area→Text, User/Lookup/Auto Number
 *     →Text, Formula→a Calculated Field (Performance, Overall Score).
 *
 * Deliberately NOT seeded (owner will build them manually): dashboards & widgets, activity reminders
 * / schedules. Evidence files are not seeded (no real uploads); Tasks/Notifications are runtime
 * workflow artifacts and are left for live use. See the summary .md for the full ignore list.
 *
 * Idempotent at the tenant + content level: provisioning is idempotent, and content seeding bails
 * out if the org's departments already exist.
 */
final class AbcMedicalScenarioSeeder extends Seeder
{
    private const SLUG = 'abc';

    private const COMPANY = 'ABC Medical Supplies Co.';

    private const STANDARD = 'ISO 9001:2015';

    private const PASSWORD = 'password';

    /** The 5 org departments (code → name, manager name, planned users) — PDF Step 1. */
    private const DEPARTMENTS = [
        ['DEP-001', 'Top Management', 'Mohammed Al-Qahtani', 1],
        ['DEP-002', 'Quality Management', 'Ahmed Hassan', 2],
        ['DEP-003', 'Purchasing', 'Ali Abdullah', 2],
        ['DEP-004', 'Warehouse', 'Omar Saleh', 2],
        ['DEP-005', 'Sales', 'Sara Ibrahim', 1],
    ];

    /** The 8 users (name, email, department code, role slug) — PDF Step 4 (CEO mapped to admin). */
    private const USERS = [
        ['Mohammed Al-Qahtani', 'mohammed@abc.test', 'DEP-001', 'admin'],
        ['Ahmed Hassan', 'ahmed@abc.test', 'DEP-002', 'manager'],
        ['Fatimah Ali', 'fatimah@abc.test', 'DEP-002', 'contributor'],
        ['Ali Abdullah', 'ali@abc.test', 'DEP-003', 'manager'],
        ['Khalid Omar', 'khalid@abc.test', 'DEP-003', 'contributor'],
        ['Omar Saleh', 'omar@abc.test', 'DEP-004', 'manager'],
        ['Ibrahim Nasser', 'ibrahim@abc.test', 'DEP-004', 'contributor'],
        ['Sara Ibrahim', 'sara@abc.test', 'DEP-005', 'manager'],
    ];

    /** The compliance tree: department code → [process code, name, [[activity code, name], ...]] — PDF Step 2. */
    private const STRUCTURE = [
        'DEP-001' => [
            ['PR-001', 'Management Review', [
                ['ACT-001', 'Review KPI'], ['ACT-002', 'Review Audit Results'], ['ACT-003', 'Review Customer Feedback'],
                ['ACT-004', 'Review Risks'], ['ACT-005', 'Approve Action Plan'],
            ]],
            ['PR-002', 'Quality Objectives', [
                ['ACT-006', 'Create Objective'], ['ACT-007', 'Assign KPI'], ['ACT-008', 'Review Progress'], ['ACT-009', 'Update Target'],
            ]],
            ['PR-003', 'Business Risk Review', [
                ['ACT-010', 'Identify Risk'], ['ACT-011', 'Evaluate Risk'], ['ACT-012', 'Approve Treatment'],
            ]],
        ],
        'DEP-002' => [
            ['PR-004', 'Internal Audit', [
                ['ACT-013', 'Create Audit Plan'], ['ACT-014', 'Conduct Audit'], ['ACT-015', 'Record Finding'],
                ['ACT-016', 'Issue Audit Report'], ['ACT-017', 'Verify Corrective Action'],
            ]],
            ['PR-005', 'CAPA', [
                ['ACT-018', 'Create CAPA'], ['ACT-019', 'Root Cause Analysis'], ['ACT-020', 'Implement Action'],
                ['ACT-021', 'Verify Effectiveness'], ['ACT-022', 'Close CAPA'],
            ]],
            ['PR-006', 'Document Control', [
                ['ACT-023', 'Create Document'], ['ACT-024', 'Review Document'], ['ACT-025', 'Approve Document'],
                ['ACT-026', 'Publish Document'], ['ACT-027', 'Revise Document'],
            ]],
        ],
        'DEP-003' => [
            ['PR-007', 'Supplier Management', [
                ['ACT-028', 'Register Supplier'], ['ACT-029', 'Evaluate Supplier'], ['ACT-030', 'Approve Supplier'], ['ACT-031', 'Annual Evaluation'],
            ]],
            ['PR-008', 'Purchase Orders', [
                ['ACT-032', 'Create Purchase Request'], ['ACT-033', 'Approve Purchase Request'], ['ACT-034', 'Create Purchase Order'], ['ACT-035', 'Receive Materials'],
            ]],
        ],
        'DEP-004' => [
            ['PR-009', 'Inventory Control', [
                ['ACT-036', 'Receive Goods'], ['ACT-037', 'Inspect Goods'], ['ACT-038', 'Store Goods'], ['ACT-039', 'Issue Goods'], ['ACT-040', 'Stock Count'],
            ]],
            ['PR-010', 'Material Handling', [
                ['ACT-041', 'Transfer Material'], ['ACT-042', 'Return Material'], ['ACT-043', 'Dispose Damaged Items'],
            ]],
        ],
        'DEP-005' => [
            ['PR-011', 'Customer Management', [
                ['ACT-044', 'Register Customer'], ['ACT-045', 'Receive Order'], ['ACT-046', 'Confirm Delivery'],
            ]],
            ['PR-012', 'Customer Complaints', [
                ['ACT-047', 'Receive Complaint'], ['ACT-048', 'Investigate Complaint'], ['ACT-049', 'Respond to Customer'], ['ACT-050', 'Close Complaint'],
            ]],
        ],
    ];

    public function run(ProvisionTenantAction $provision): void
    {
        $tenant = $provision->execute(self::COMPANY, self::SLUG, self::STANDARD, sync: true);

        $tenant->run(function () use ($tenant): void {
            if (Department::query()->where('code', 'DEP-001')->exists()) {
                $this->command->warn("Tenant '{$tenant->slug}' already has the ABC scenario — skipping content seed.");

                return;
            }

            DB::transaction(function (): void {
                $ms = $this->seedManagementSystem();
                $departments = $this->seedDepartments();
                $users = $this->seedUsers($departments);
                $this->assignManagers($departments, $users);

                $activities = $this->seedStructure($ms, $departments);
                $fieldMaps = $this->seedFields($activities);
                $this->seedCalculatedFields($activities, $fieldMaps);

                $auditRecords = $this->seedRecords($activities, $fieldMaps, $users);
                $findings = $this->seedFindings($ms, $departments, $users, $auditRecords);
                $this->seedCorrectiveActions($findings, $departments, $users);

                $this->report($departments, $activities, $findings);
            });
        });
    }

    private function seedManagementSystem(): ManagementSystem
    {
        return app(CreateManagementSystemAction::class)->execute([
            'name' => 'Quality Management System (ISO 9001:2015)',
            'standard_code' => self::STANDARD,
            'description' => 'ABC Medical Supplies Co. — ISO 9001:2015 quality management system.',
        ]);
    }

    /** @return array<string, Department> keyed by department code */
    private function seedDepartments(): array
    {
        $action = app(CreateDepartmentAction::class);
        $departments = [];

        foreach (self::DEPARTMENTS as $i => [$code, $name, , $plannedUsers]) {
            $departments[$code] = $action->execute([
                'name' => $name,
                'code' => $code,
                'planned_user_count' => $plannedUsers,
                'sort_order' => $i + 1,
            ]);
        }

        return $departments;
    }

    /**
     * @param  array<string, Department>  $departments
     * @return array<string, User> keyed by full name
     */
    private function seedUsers(array $departments): array
    {
        $action = app(CreateUserAction::class);
        $roleIds = Role::query()->get()->keyBy(fn (Role $r): string => $r->slug->value)
            ->map(fn (Role $r): int => $r->id)->all();

        $users = [];
        foreach (self::USERS as [$name, $email, $deptCode, $roleSlug]) {
            $users[$name] = $action->execute(
                $name,
                $email,
                self::PASSWORD,
                $roleIds[$roleSlug],
                [$departments[$deptCode]->id],
            );
        }

        return $users;
    }

    /**
     * @param  array<string, Department>  $departments
     * @param  array<string, User>  $users
     */
    private function assignManagers(array $departments, array $users): void
    {
        foreach (self::DEPARTMENTS as [$code, , $managerName]) {
            $departments[$code]->update(['manager_id' => $users[$managerName]->id]);
        }
    }

    /**
     * @param  array<string, Department>  $departments
     * @return array<string, Activity> keyed by activity code
     */
    private function seedStructure(ManagementSystem $ms, array $departments): array
    {
        $processAction = app(CreateProcessAction::class);
        $activityAction = app(CreateActivityAction::class);
        $activities = [];

        foreach (self::STRUCTURE as $deptCode => $processes) {
            foreach ($processes as [$processCode, $processName, $activityDefs]) {
                $process = $processAction->execute([
                    'management_system_id' => $ms->id,
                    'department_id' => $departments[$deptCode]->id,
                    'name' => $processName,
                    'code' => $processCode,
                ]);

                foreach ($activityDefs as [$activityCode, $activityName]) {
                    $activities[$activityCode] = $activityAction->execute([
                        'process_id' => $process->id,
                        'name' => $activityName,
                        'code' => $activityCode,
                    ]);
                }
            }
        }

        return $activities;
    }

    /**
     * Field definitions per configured activity (PDF Step 3). Each field: [name, type, required,
     * dashboard, report, options]. Formula fields are handled separately as calculated fields.
     *
     * @return array<string, array<string, string>> activity code → (field name → technical_name)
     */
    private function seedFields(array $activities): array
    {
        $action = app(CreateFieldAction::class);
        $maps = [];

        foreach ($this->fieldDefinitions() as $activityCode => $fields) {
            foreach ($fields as [$name, $type, $required, $dashboard, $report, $options]) {
                $field = $action->execute($activities[$activityCode]->id, [
                    'name' => $name,
                    'type' => $type,
                    'is_required' => $required,
                    'requires_evidence' => $type === FieldType::File,
                    'show_in_dashboard' => $dashboard,
                    'show_in_report' => $report,
                    'allowed_values' => $options,
                ]);

                $maps[$activityCode][$name] = $field->technical_name;
            }
        }

        return $maps;
    }

    /**
     * The two PDF "Formula" fields, created as Calculated Fields on their activity (referencing
     * sibling fields by technical_name). Not data-entry fields — computed for dashboards.
     *
     * @param  array<string, Activity>  $activities
     * @param  array<string, array<string, string>>  $fieldMaps
     */
    private function seedCalculatedFields(array $activities, array $fieldMaps): void
    {
        $action = app(CreateCalculatedFieldAction::class);

        // Review KPI → Performance (%) = Actual / Target × 100
        $kpi = $fieldMaps['ACT-001'];
        $action->execute($activities['ACT-001'], [
            'name' => 'Performance',
            'expression' => sprintf('(%s / %s) * 100', $kpi['Actual Value'], $kpi['Target Value']),
            'output_type' => 'percentage',
        ]);

        // Evaluate Supplier → Overall Score = (Delivery + Quality + Service) / 3
        $sup = $fieldMaps['ACT-029'];
        $action->execute($activities['ACT-029'], [
            'name' => 'Overall Score',
            'expression' => sprintf('(%s + %s + %s) / 3', $sup['Delivery Score'], $sup['Quality Score'], $sup['Service Score']),
            'output_type' => 'number',
        ]);
    }

    /**
     * Seeds the activity records (Sample Transactions + demo data) into the 6 configured, data-bearing
     * activities. Returns the Conduct-Audit records keyed by their audit number so findings can link
     * back to the audit that raised them.
     *
     * @param  array<string, Activity>  $activities
     * @param  array<string, array<string, string>>  $fieldMaps
     * @param  array<string, User>  $users
     * @return array<string, ActivityRecord> IA code → audit record
     */
    private function seedRecords(array $activities, array $fieldMaps, array $users): array
    {
        $store = app(StoreActivityRecordAction::class);
        $audits = [];

        foreach ($this->recordSets() as $activityCode => $rows) {
            $map = $fieldMaps[$activityCode];
            foreach ($rows as $row) {
                $values = [];
                foreach ($row['values'] as $fieldName => $value) {
                    if (isset($map[$fieldName])) {
                        $values[$map[$fieldName]] = $value;
                    }
                }

                $record = $store->execute(
                    $activities[$activityCode],
                    ['period_date' => $row['date'], 'values' => $values],
                    $users[$row['actor']],
                );

                if (isset($row['ref'])) {
                    $audits[$row['ref']] = $record;
                }
            }
        }

        return $audits;
    }

    /**
     * The 13 findings (PDF Sample Transactions). Findings live in their own module — the audit that
     * raised each is linked via activity_record_id. Closed findings are seeded in terminal state
     * (status closed + approver + timestamp) exactly as ApproveAndCloseAction would leave them.
     *
     * @param  array<string, Department>  $departments
     * @param  array<string, User>  $users
     * @param  array<string, ActivityRecord>  $auditRecords
     * @return array<string, Finding> keyed by finding code
     */
    private function seedFindings(ManagementSystem $ms, array $departments, array $users, array $auditRecords): array
    {
        // Which auditor raised each audit (PDF Sample Transactions → Internal Audit).
        $auditorOf = [
            'IA-0001' => 'Ahmed Hassan', 'IA-0002' => 'Ahmed Hassan', 'IA-0003' => 'Fatimah Ali',
            'IA-0004' => 'Ahmed Hassan', 'IA-0005' => 'Fatimah Ali', 'IA-0006' => 'Ahmed Hassan',
        ];
        $managerOf = $this->departmentManagers($users);

        $findings = [];
        foreach ($this->findingRows() as [$code, $auditRef, $deptCode, $severity, $closed]) {
            $department = $departments[$deptCode];
            $raisedAt = $auditRecords[$auditRef]->period_date->copy();
            $owner = $managerOf[$deptCode];

            $finding = new Finding;
            $finding->fill([
                'activity_record_id' => $auditRecords[$auditRef]->id,
                'title' => sprintf('%s — %s nonconformity (%s)', $code, $severity->label(), $department->name),
                'severity' => $severity,
                'management_system_id' => $ms->id,
                'department_id' => $department->id,
                'owner_id' => $owner->id,
                'description' => sprintf('Raised during internal audit %s on %s.', $auditRef, $raisedAt->toFormattedDateString()),
                // A finding with an open CAPA is in_progress; without one it stays open. Closed → closed.
                'status' => $closed ? FindingStatus::Closed : FindingStatus::InProgress,
                'due_date' => $raisedAt->copy()->addDays($severity->slaDays()),
                'raised_by' => $users[$auditorOf[$auditRef]]->id,
                'closed_by' => $closed ? $owner->id : null,
                'closed_at' => $closed ? $raisedAt->copy()->addDays(12) : null,
            ]);
            $finding->created_at = $raisedAt;
            $finding->updated_at = $closed ? $raisedAt->copy()->addDays(12) : $raisedAt;
            $finding->save();

            $findings[$code] = $finding;
        }

        return $findings;
    }

    /**
     * The 7 corrective actions (PDF Sample Transactions → CAPA). Verified CAPAs are seeded in terminal
     * state (implemented + verified by the finding's approver), matching the app's own close flow.
     *
     * @param  array<string, Finding>  $findings
     * @param  array<string, Department>  $departments
     * @param  array<string, User>  $users
     */
    private function seedCorrectiveActions(array $findings, array $departments, array $users): void
    {
        $managerOf = $this->departmentManagers($users);
        $deptCodeById = [];
        foreach ($departments as $code => $department) {
            $deptCodeById[$department->id] = $code;
        }

        foreach ($this->capaRows() as [$code, $findingCode, $ownerName, $targetDate, $status]) {
            $finding = $findings[$findingCode];
            $createdAt = $finding->created_at->copy()->addDays(2);
            $approver = $managerOf[$deptCodeById[$finding->department_id]];
            $verified = $status === ActionStatus::Verified;

            $capa = new CorrectiveAction;
            $capa->fill([
                'finding_id' => $finding->id,
                'root_cause' => sprintf('Root cause identified for %s during corrective-action analysis.', $findingCode),
                'action_plan' => 'Corrective action defined, assigned and tracked to its target date.',
                'owner_id' => $users[$ownerName]->id,
                'target_date' => $targetDate,
                'status' => $status,
                'implemented_at' => $verified ? Carbon::parse($targetDate)->subDays(2) : null,
                'verified_by' => $verified ? $approver->id : null,
                'verified_at' => $verified ? Carbon::parse($targetDate) : null,
            ]);
            $capa->created_at = $createdAt;
            $capa->updated_at = $verified ? Carbon::parse($targetDate) : $createdAt;
            $capa->save();
        }
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, User> department code → manager user
     */
    private function departmentManagers(array $users): array
    {
        $managers = [];
        foreach (self::DEPARTMENTS as [$code, , $managerName]) {
            $managers[$code] = $users[$managerName];
        }

        return $managers;
    }

    /**
     * @param  array<string, Department>  $departments
     * @param  array<string, Activity>  $activities
     * @param  array<string, Finding>  $findings
     */
    private function report(array $departments, array $activities, array $findings): void
    {
        $this->command->info('ABC Medical Supplies Co. seeded — sign in at '.self::SLUG.'.localhost as mohammed@abc.test / '.self::PASSWORD.' (Admin).');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Management Systems', 1],
                ['Departments', count($departments)],
                ['Users', count(self::USERS)],
                ['Activities', count($activities)],
                ['Findings', count($findings)],
            ],
        );
    }

    // ---------------------------------------------------------------------------------------------
    // Static scenario data (PDF Steps 3–6 + Sample Transactions)
    // ---------------------------------------------------------------------------------------------

    /** The 5 department names, reused for the "Department" dropdowns. */
    private function departmentNames(): array
    {
        return array_map(static fn (array $d): string => $d[1], self::DEPARTMENTS);
    }

    /**
     * Field definitions for the 7 configured activities (PDF Step 3, 56 data-entry fields; the 2
     * Formula fields become calculated fields). Format: [name, type, required, dashboard, report, options].
     *
     * @return array<string, list<array{0:string,1:FieldType,2:bool,3:bool,4:bool,5:list<string>}>>
     */
    private function fieldDefinitions(): array
    {
        $depts = $this->departmentNames();

        return [
            // ACT-001 Review KPI (Performance = calculated field)
            'ACT-001' => [
                ['Review Date', FieldType::Date, true, true, true, []],
                ['Department', FieldType::Dropdown, true, true, true, $depts],
                ['KPI Name', FieldType::Dropdown, true, true, true, ['Audit Completion', 'Finding Closure', 'CAPA Closure', 'Complaint Closure', 'Supplier Performance', 'Customer Satisfaction', 'Training Completion', 'Document Approval']],
                ['Target Value', FieldType::Number, true, true, true, []],
                ['Actual Value', FieldType::Number, true, true, true, []],
                ['Status', FieldType::Dropdown, true, true, true, ['On Track', 'At Risk', 'Below Target']],
                ['Comments', FieldType::Text, false, false, true, []],
                ['Evidence', FieldType::File, false, false, false, []],
            ],
            // ACT-014 Conduct Audit
            'ACT-014' => [
                ['Audit Date', FieldType::Date, true, true, true, []],
                ['Auditor', FieldType::Text, true, true, true, []],
                ['Department', FieldType::Dropdown, true, true, true, $depts],
                ['Audit Type', FieldType::Dropdown, true, true, true, ['Internal', 'External', 'Follow-up']],
                ['Finding Count', FieldType::Number, true, true, true, []],
                ['Major Findings', FieldType::Number, true, true, true, []],
                ['Minor Findings', FieldType::Number, true, true, true, []],
                ['Audit Status', FieldType::Dropdown, true, true, true, ['Planned', 'In Progress', 'Completed']],
                ['Audit Report', FieldType::File, false, false, false, []],
            ],
            // ACT-018 Create CAPA (structure only — CAPA data lives in the findings module)
            'ACT-018' => [
                ['CAPA Number', FieldType::Text, true, true, true, []],
                ['Finding Number', FieldType::Text, true, true, true, []],
                ['Responsible Person', FieldType::Text, true, true, true, []],
                ['Due Date', FieldType::Date, true, true, true, []],
                ['Priority', FieldType::Dropdown, true, true, true, ['High', 'Medium', 'Low']],
                ['Status', FieldType::Dropdown, true, true, true, ['Open', 'In Progress', 'Closed']],
                ['Completion Date', FieldType::Date, false, true, true, []],
                ['Evidence', FieldType::File, false, false, false, []],
            ],
            // ACT-024 Review Document
            'ACT-024' => [
                ['Document Number', FieldType::Text, true, false, true, []],
                ['Document Name', FieldType::Text, true, true, true, []],
                ['Revision', FieldType::Number, true, true, true, []],
                ['Review Date', FieldType::Date, true, true, true, []],
                ['Reviewer', FieldType::Text, true, false, true, []],
                ['Review Result', FieldType::Dropdown, true, true, true, ['Approved', 'Under Review', 'Rejected', 'Obsolete']],
                ['Comments', FieldType::Text, false, false, true, []],
                ['Attachment', FieldType::File, false, false, false, []],
            ],
            // ACT-029 Evaluate Supplier (Overall Score = calculated field)
            'ACT-029' => [
                ['Evaluation Date', FieldType::Date, true, true, true, []],
                ['Supplier Name', FieldType::Dropdown, true, true, true, ['Alpha Medical', 'Gulf Pharma', 'Med Supply', 'Care Plus', 'First Health']],
                ['Delivery Score', FieldType::Number, true, true, true, []],
                ['Quality Score', FieldType::Number, true, true, true, []],
                ['Service Score', FieldType::Number, true, true, true, []],
                ['Supplier Status', FieldType::Dropdown, true, true, true, ['Preferred', 'Approved', 'Conditional', 'Rejected']],
                ['Evaluation Report', FieldType::File, false, false, false, []],
            ],
            // ACT-038 Store Goods
            'ACT-038' => [
                ['Receiving Date', FieldType::Date, true, true, true, []],
                ['Item Code', FieldType::Text, true, true, true, []],
                ['Item Name', FieldType::Text, true, true, true, []],
                ['Quantity', FieldType::Number, true, true, true, []],
                ['Warehouse Location', FieldType::Dropdown, true, false, true, ['Zone A', 'Zone B', 'Zone C', 'Cold Storage']],
                ['Storekeeper', FieldType::Text, true, false, true, []],
                ['Transaction Status', FieldType::Dropdown, true, true, true, ['Received', 'Stored', 'Issued']],
                ['Delivery Note', FieldType::File, false, false, false, []],
            ],
            // ACT-047 Receive Complaint
            'ACT-047' => [
                ['Complaint Date', FieldType::Date, true, true, true, []],
                ['Customer Name', FieldType::Dropdown, true, true, true, ['Riyadh Medical Center', 'Care Pharmacy', 'Gulf Hospital', 'Medical City', 'Al Noor Clinic']],
                ['Complaint Category', FieldType::Dropdown, true, true, true, ['Product Quality', 'Delivery', 'Documentation', 'Service']],
                ['Complaint Description', FieldType::Text, true, false, true, []],
                ['Priority', FieldType::Dropdown, true, true, true, ['High', 'Medium', 'Low']],
                ['Assigned To', FieldType::Text, true, false, true, []],
                ['Complaint Status', FieldType::Dropdown, true, true, true, ['Open', 'In Progress', 'Closed']],
                ['Attachment', FieldType::File, false, false, false, []],
            ],
        ];
    }

    /**
     * Activity records (PDF Sample Transactions + demo data), keyed by activity code. Each row:
     * ['date' => period, 'actor' => user name, 'values' => [field name => value], 'ref'? => IA code].
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function recordSets(): array
    {
        return [
            // Internal Audits (IA-0001..6) — Major/Minor counts fold "observation" into minor.
            'ACT-014' => [
                ['ref' => 'IA-0001', 'date' => '2026-01-05', 'actor' => 'Ahmed Hassan', 'values' => ['Audit Date' => '2026-01-05', 'Auditor' => 'Ahmed Hassan', 'Department' => 'Quality Management', 'Audit Type' => 'Internal', 'Finding Count' => 3, 'Major Findings' => 1, 'Minor Findings' => 2, 'Audit Status' => 'Completed']],
                ['ref' => 'IA-0002', 'date' => '2026-01-12', 'actor' => 'Ahmed Hassan', 'values' => ['Audit Date' => '2026-01-12', 'Auditor' => 'Ahmed Hassan', 'Department' => 'Warehouse', 'Audit Type' => 'Internal', 'Finding Count' => 2, 'Major Findings' => 0, 'Minor Findings' => 2, 'Audit Status' => 'Completed']],
                ['ref' => 'IA-0003', 'date' => '2026-01-18', 'actor' => 'Fatimah Ali', 'values' => ['Audit Date' => '2026-01-18', 'Auditor' => 'Fatimah Ali', 'Department' => 'Purchasing', 'Audit Type' => 'Internal', 'Finding Count' => 1, 'Major Findings' => 0, 'Minor Findings' => 1, 'Audit Status' => 'Completed']],
                ['ref' => 'IA-0004', 'date' => '2026-02-03', 'actor' => 'Ahmed Hassan', 'values' => ['Audit Date' => '2026-02-03', 'Auditor' => 'Ahmed Hassan', 'Department' => 'Sales', 'Audit Type' => 'Internal', 'Finding Count' => 2, 'Major Findings' => 0, 'Minor Findings' => 2, 'Audit Status' => 'Completed']],
                ['ref' => 'IA-0005', 'date' => '2026-02-15', 'actor' => 'Fatimah Ali', 'values' => ['Audit Date' => '2026-02-15', 'Auditor' => 'Fatimah Ali', 'Department' => 'Quality Management', 'Audit Type' => 'Internal', 'Finding Count' => 4, 'Major Findings' => 1, 'Minor Findings' => 3, 'Audit Status' => 'Completed']],
                ['ref' => 'IA-0006', 'date' => '2026-02-22', 'actor' => 'Ahmed Hassan', 'values' => ['Audit Date' => '2026-02-22', 'Auditor' => 'Ahmed Hassan', 'Department' => 'Warehouse', 'Audit Type' => 'Internal', 'Finding Count' => 1, 'Major Findings' => 0, 'Minor Findings' => 1, 'Audit Status' => 'Completed']],
            ],
            // Supplier Evaluations
            'ACT-029' => [
                ['date' => '2026-01-15', 'actor' => 'Ali Abdullah', 'values' => ['Evaluation Date' => '2026-01-15', 'Supplier Name' => 'Alpha Medical', 'Delivery Score' => 95, 'Quality Score' => 94, 'Service Score' => 96, 'Supplier Status' => 'Approved']],
                ['date' => '2026-01-20', 'actor' => 'Ali Abdullah', 'values' => ['Evaluation Date' => '2026-01-20', 'Supplier Name' => 'Gulf Pharma', 'Delivery Score' => 90, 'Quality Score' => 92, 'Service Score' => 91, 'Supplier Status' => 'Approved']],
                ['date' => '2026-02-10', 'actor' => 'Ali Abdullah', 'values' => ['Evaluation Date' => '2026-02-10', 'Supplier Name' => 'Med Supply', 'Delivery Score' => 88, 'Quality Score' => 89, 'Service Score' => 90, 'Supplier Status' => 'Conditional']],
                ['date' => '2026-02-16', 'actor' => 'Ali Abdullah', 'values' => ['Evaluation Date' => '2026-02-16', 'Supplier Name' => 'Care Plus', 'Delivery Score' => 97, 'Quality Score' => 96, 'Service Score' => 98, 'Supplier Status' => 'Preferred']],
            ],
            // Document Reviews
            'ACT-024' => [
                ['date' => '2026-01-10', 'actor' => 'Ahmed Hassan', 'values' => ['Document Number' => 'DOC-001', 'Document Name' => 'Quality Manual', 'Revision' => 4, 'Review Date' => '2026-01-10', 'Reviewer' => 'Ahmed Hassan', 'Review Result' => 'Approved']],
                ['date' => '2026-01-14', 'actor' => 'Ahmed Hassan', 'values' => ['Document Number' => 'DOC-002', 'Document Name' => 'Audit Procedure', 'Revision' => 2, 'Review Date' => '2026-01-14', 'Reviewer' => 'Ahmed Hassan', 'Review Result' => 'Approved']],
                ['date' => '2026-01-21', 'actor' => 'Ahmed Hassan', 'values' => ['Document Number' => 'DOC-003', 'Document Name' => 'CAPA Procedure', 'Revision' => 1, 'Review Date' => '2026-01-21', 'Reviewer' => 'Ahmed Hassan', 'Review Result' => 'Approved']],
                ['date' => '2026-02-05', 'actor' => 'Ahmed Hassan', 'values' => ['Document Number' => 'DOC-004', 'Document Name' => 'Supplier Evaluation Form', 'Revision' => 3, 'Review Date' => '2026-02-05', 'Reviewer' => 'Ahmed Hassan', 'Review Result' => 'Under Review']],
                ['date' => '2026-02-12', 'actor' => 'Ahmed Hassan', 'values' => ['Document Number' => 'DOC-005', 'Document Name' => 'Complaint Form', 'Revision' => 2, 'Review Date' => '2026-02-12', 'Reviewer' => 'Ahmed Hassan', 'Review Result' => 'Approved']],
            ],
            // Store Goods (inventory items)
            'ACT-038' => [
                ['date' => '2026-01-11', 'actor' => 'Ibrahim Nasser', 'values' => ['Receiving Date' => '2026-01-11', 'Item Code' => 'ITM-001', 'Item Name' => 'Surgical Gloves', 'Quantity' => 1200, 'Warehouse Location' => 'Zone A', 'Storekeeper' => 'Ibrahim Nasser', 'Transaction Status' => 'Stored']],
                ['date' => '2026-01-11', 'actor' => 'Ibrahim Nasser', 'values' => ['Receiving Date' => '2026-01-11', 'Item Code' => 'ITM-002', 'Item Name' => 'Face Masks', 'Quantity' => 4500, 'Warehouse Location' => 'Zone A', 'Storekeeper' => 'Ibrahim Nasser', 'Transaction Status' => 'Stored']],
                ['date' => '2026-01-18', 'actor' => 'Ibrahim Nasser', 'values' => ['Receiving Date' => '2026-01-18', 'Item Code' => 'ITM-003', 'Item Name' => 'Syringes', 'Quantity' => 1800, 'Warehouse Location' => 'Zone B', 'Storekeeper' => 'Ibrahim Nasser', 'Transaction Status' => 'Stored']],
                ['date' => '2026-02-05', 'actor' => 'Ibrahim Nasser', 'values' => ['Receiving Date' => '2026-02-05', 'Item Code' => 'ITM-004', 'Item Name' => 'IV Sets', 'Quantity' => 760, 'Warehouse Location' => 'Zone B', 'Storekeeper' => 'Ibrahim Nasser', 'Transaction Status' => 'Stored']],
                ['date' => '2026-02-14', 'actor' => 'Ibrahim Nasser', 'values' => ['Receiving Date' => '2026-02-14', 'Item Code' => 'ITM-005', 'Item Name' => 'Bandages', 'Quantity' => 950, 'Warehouse Location' => 'Zone C', 'Storekeeper' => 'Ibrahim Nasser', 'Transaction Status' => 'Stored']],
            ],
            // Customer Complaints
            'ACT-047' => [
                ['date' => '2026-01-08', 'actor' => 'Sara Ibrahim', 'values' => ['Complaint Date' => '2026-01-08', 'Customer Name' => 'Riyadh Medical Center', 'Complaint Category' => 'Product Quality', 'Complaint Description' => 'Damaged packaging reported on delivery.', 'Priority' => 'Medium', 'Assigned To' => 'Ahmed Hassan', 'Complaint Status' => 'Closed']],
                ['date' => '2026-01-16', 'actor' => 'Sara Ibrahim', 'values' => ['Complaint Date' => '2026-01-16', 'Customer Name' => 'Care Pharmacy', 'Complaint Category' => 'Delivery', 'Complaint Description' => 'Order delivered later than promised.', 'Priority' => 'Low', 'Assigned To' => 'Ahmed Hassan', 'Complaint Status' => 'Closed']],
                ['date' => '2026-02-09', 'actor' => 'Sara Ibrahim', 'values' => ['Complaint Date' => '2026-02-09', 'Customer Name' => 'Gulf Hospital', 'Complaint Category' => 'Product Quality', 'Complaint Description' => 'Product specification did not match the order.', 'Priority' => 'High', 'Assigned To' => 'Ahmed Hassan', 'Complaint Status' => 'Open']],
                ['date' => '2026-02-18', 'actor' => 'Sara Ibrahim', 'values' => ['Complaint Date' => '2026-02-18', 'Customer Name' => 'Medical City', 'Complaint Category' => 'Documentation', 'Complaint Description' => 'Missing certificate of analysis for a batch.', 'Priority' => 'Medium', 'Assigned To' => 'Ahmed Hassan', 'Complaint Status' => 'Closed']],
                ['date' => '2026-02-24', 'actor' => 'Sara Ibrahim', 'values' => ['Complaint Date' => '2026-02-24', 'Customer Name' => 'Al Noor Clinic', 'Complaint Category' => 'Service', 'Complaint Description' => 'Delayed response to a product inquiry.', 'Priority' => 'Low', 'Assigned To' => 'Ahmed Hassan', 'Complaint Status' => 'Closed']],
            ],
            // Review KPI (executive KPI snapshot — Performance computed by the calculated field)
            'ACT-001' => [
                ['date' => '2026-06-30', 'actor' => 'Mohammed Al-Qahtani', 'values' => ['Review Date' => '2026-06-30', 'Department' => 'Quality Management', 'KPI Name' => 'Audit Completion', 'Target Value' => 100, 'Actual Value' => 100, 'Status' => 'On Track', 'Comments' => 'All planned audits completed.']],
                ['date' => '2026-06-30', 'actor' => 'Mohammed Al-Qahtani', 'values' => ['Review Date' => '2026-06-30', 'Department' => 'Quality Management', 'KPI Name' => 'Finding Closure', 'Target Value' => 90, 'Actual Value' => 77, 'Status' => 'At Risk', 'Comments' => 'Three findings still open.']],
                ['date' => '2026-06-30', 'actor' => 'Mohammed Al-Qahtani', 'values' => ['Review Date' => '2026-06-30', 'Department' => 'Quality Management', 'KPI Name' => 'CAPA Closure', 'Target Value' => 90, 'Actual Value' => 57, 'Status' => 'Below Target', 'Comments' => 'CAPA backlog under review.']],
                ['date' => '2026-06-30', 'actor' => 'Mohammed Al-Qahtani', 'values' => ['Review Date' => '2026-06-30', 'Department' => 'Sales', 'KPI Name' => 'Customer Satisfaction', 'Target Value' => 90, 'Actual Value' => 96, 'Status' => 'On Track', 'Comments' => 'Satisfaction trending up.']],
                ['date' => '2026-06-30', 'actor' => 'Mohammed Al-Qahtani', 'values' => ['Review Date' => '2026-06-30', 'Department' => 'Purchasing', 'KPI Name' => 'Supplier Performance', 'Target Value' => 90, 'Actual Value' => 93, 'Status' => 'On Track', 'Comments' => 'Suppliers performing above target.']],
                ['date' => '2026-06-30', 'actor' => 'Mohammed Al-Qahtani', 'values' => ['Review Date' => '2026-06-30', 'Department' => 'Quality Management', 'KPI Name' => 'Training Completion', 'Target Value' => 90, 'Actual Value' => 92, 'Status' => 'On Track', 'Comments' => 'Training plan nearly complete.']],
            ],
        ];
    }

    /**
     * The 13 findings: [code, audit ref, department code, severity, closed?]. "Observation" → Info.
     * Open findings all have an active CAPA, so they are seeded as in_progress (3 not-closed → the
     * PDF "Open Findings: 3"); the remaining 10 are closed.
     *
     * @return list<array{0:string,1:string,2:string,3:FindingSeverity,4:bool}>
     */
    private function findingRows(): array
    {
        return [
            ['FN-0001', 'IA-0001', 'DEP-002', FindingSeverity::Minor, true],
            ['FN-0002', 'IA-0001', 'DEP-002', FindingSeverity::Info, true],
            ['FN-0003', 'IA-0001', 'DEP-002', FindingSeverity::Major, false],
            ['FN-0004', 'IA-0002', 'DEP-004', FindingSeverity::Minor, true],
            ['FN-0005', 'IA-0002', 'DEP-004', FindingSeverity::Info, true],
            ['FN-0006', 'IA-0003', 'DEP-003', FindingSeverity::Minor, true],
            ['FN-0007', 'IA-0004', 'DEP-005', FindingSeverity::Minor, true],
            ['FN-0008', 'IA-0004', 'DEP-005', FindingSeverity::Info, false],
            ['FN-0009', 'IA-0005', 'DEP-002', FindingSeverity::Major, false],
            ['FN-0010', 'IA-0005', 'DEP-002', FindingSeverity::Minor, true],
            ['FN-0011', 'IA-0005', 'DEP-002', FindingSeverity::Info, true],
            ['FN-0012', 'IA-0005', 'DEP-002', FindingSeverity::Minor, true],
            ['FN-0013', 'IA-0006', 'DEP-004', FindingSeverity::Minor, true],
        ];
    }

    /**
     * The 7 corrective actions: [code, finding code, owner name, target date, status]. PDF "Closed"
     * → Verified (terminal), "In Progress" → InProgress, "Open" → Open.
     *
     * @return list<array{0:string,1:string,2:string,3:string,4:ActionStatus}>
     */
    private function capaRows(): array
    {
        return [
            ['CAPA-001', 'FN-0001', 'Ahmed Hassan', '2026-01-20', ActionStatus::Verified],
            ['CAPA-002', 'FN-0003', 'Omar Saleh', '2026-01-28', ActionStatus::Open],
            ['CAPA-003', 'FN-0004', 'Omar Saleh', '2026-01-22', ActionStatus::Verified],
            ['CAPA-004', 'FN-0006', 'Ali Abdullah', '2026-01-30', ActionStatus::Verified],
            ['CAPA-005', 'FN-0008', 'Sara Ibrahim', '2026-02-18', ActionStatus::Open],
            ['CAPA-006', 'FN-0009', 'Ahmed Hassan', '2026-02-25', ActionStatus::InProgress],
            ['CAPA-007', 'FN-0010', 'Ahmed Hassan', '2026-02-28', ActionStatus::Verified],
        ];
    }
}
