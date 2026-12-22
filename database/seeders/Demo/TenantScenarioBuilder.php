<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Analytics\Actions\CreateWidgetAction;
use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Services\DashboardLayoutManager;
use App\Modules\Analytics\Services\DashboardResolver;
use App\Modules\Evidence\Actions\UploadEvidenceAction;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Findings\Actions\AddConsultationNoteAction;
use App\Modules\Findings\Actions\ApproveAndCloseAction;
use App\Modules\Findings\Actions\CreateCorrectiveActionAction;
use App\Modules\Findings\Actions\CreateFindingAction;
use App\Modules\Findings\Actions\ImplementCapaAction;
use App\Modules\Findings\Actions\PostFindingCommentAction;
use App\Modules\Findings\Enums\FindingCommentAuthorKind;
use App\Modules\Findings\Enums\FindingSeverity;
use App\Modules\Findings\Enums\NoteStatus;
use App\Modules\Findings\Models\ConsultationNote;
use App\Modules\Findings\Models\CorrectiveAction;
use App\Modules\Findings\Models\Finding;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Actions\StoreActivityRecordAction;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Notifications\Models\Task;
use App\Modules\SetupWizard\Models\Settings;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Actions\SaveActivityScheduleAction;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Turns one {@see ClientBlueprint} into a fully populated tenant schema.
 *
 * **Everything goes through the module Actions**, never a raw insert: structure, fields, formulas,
 * records, widgets, dashboards, findings and CAPAs are created exactly as the UI creates them. That
 * matters for a demo — the derived state (a field's `has_values` lock, a formula's dependency graph,
 * the finding→task→notification chain, widget-cache invalidation) is real, not faked.
 *
 * Two things the Actions cannot express, done deliberately and explicitly afterwards:
 *
 *  1. **Back-dating.** An Action stamps `now()`. A demo needs a year of history and a couple of
 *     genuinely overdue findings, so timestamps are rewritten with `saveQuietly()` — quietly, so
 *     back-dating does not litter the append-only audit trail with meaningless "updated" rows. The
 *     SLA invariant is preserved: `due_date` is always recomputed as raised + severity SLA.
 *  2. **Evidence bytes.** {@see EvidenceDocument} writes a real PDF and pushes it through
 *     {@see UploadEvidenceAction}, so R17 ("no close without evidence") is satisfied honestly
 *     rather than bypassed.
 *
 * The builder assumes it is already inside the tenant context (`$tenant->run(...)`).
 */
final class TenantScenarioBuilder
{
    private const PASSWORD = 'password';

    /** @var array<string, mixed> */
    private array $bp;

    /** @var array<string, ManagementSystem> */
    private array $systems = [];

    /** @var array<string, Department> */
    private array $departments = [];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Process> */
    private array $processes = [];

    /** @var array<string, Activity> */
    private array $activities = [];

    /** @var array<string, array<string, int>> activity code => technical_name => field id */
    private array $fields = [];

    /** @var array<string, array<string, int>> activity code => technical_name => calculated field id */
    private array $calculated = [];

    /** @var array<string, Widget> */
    private array $widgets = [];

    /**
     * The central consultant who advises this client. Comments and notes they leave carry a
     * `platform_users.id` that no tenant-side FK can reference (different schema), so the id is
     * stored bare and the name cached — exactly what the Console's own consultation flow does.
     */
    private int $consultantId = 1;

    public function __construct(private readonly Command $io) {}

    public function forConsultant(int $platformUserId): self
    {
        $this->consultantId = $platformUserId;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $blueprint
     * @return array<string, int> the seeded counts, for the summary table
     */
    public function build(array $blueprint): array
    {
        $this->bp = $blueprint;

        $this->seedSettings();
        $this->seedManagementSystems();
        $this->seedDepartments();
        $this->seedUsers();
        $this->seedStructure();
        $this->seedFields();
        $this->seedCalculatedFields();
        $records = $this->seedRecords();
        $this->seedSchedules();
        $this->seedWidgets();
        $this->seedDashboards();
        $findings = $this->seedFindings();
        $this->seedConsultationNotes();

        return [
            'departments' => count($this->departments),
            'users' => count($this->users),
            'standards' => count($this->systems),
            'activities' => count($this->activities),
            'fields' => array_sum(array_map('count', $this->fields)),
            'formulas' => array_sum(array_map('count', $this->calculated)),
            'records' => $records,
            'widgets' => count($this->widgets),
            'findings' => $findings,
        ];
    }

    // -------------------------------------------------------------------------------------------
    // Organization
    // -------------------------------------------------------------------------------------------

    /** The org finished the Setup Wizard before the demo window opens. */
    private function seedSettings(): void
    {
        $activated = Carbon::parse((string) $this->bp['activated_at'])->setTime(9, 30);

        $settings = Settings::singleton();
        $settings->forceFill([
            'setup_current_step' => 7,
            'setup_completed' => true,
            'activated_at' => $activated,
            'created_at' => $activated->copy()->subDays(6),
            'updated_at' => $activated,
        ])->saveQuietly();
    }

    private function seedManagementSystems(): void
    {
        $action = app(CreateManagementSystemAction::class);

        foreach ($this->bp['management_systems'] as $key => [$code, $name, $description]) {
            $this->systems[$key] = $action->execute([
                'name' => $name,
                'standard_code' => $code,
                'description' => $description,
            ]);
        }
    }

    private function seedDepartments(): void
    {
        $action = app(CreateDepartmentAction::class);
        $order = 1;

        foreach ($this->bp['departments'] as $code => [$name, $plannedUsers]) {
            $this->departments[$code] = $action->execute([
                'name' => $name,
                'code' => $code,
                'planned_user_count' => $plannedUsers,
                'sort_order' => $order++,
            ]);
        }
    }

    private function seedUsers(): void
    {
        $action = app(CreateUserAction::class);
        $roleIds = Role::query()->pluck('id', 'slug')->all();

        foreach ($this->bp['users'] as $key => [$name, $email, $roleSlug, $deptCodes]) {
            $this->users[$key] = $action->execute(
                $name,
                $email,
                self::PASSWORD,
                (int) $roleIds[$roleSlug],
                array_map(fn (string $code): int => $this->departments[$code]->id, $deptCodes),
            );
        }

        foreach ($this->bp['managers'] as $deptCode => $userKey) {
            $this->departments[$deptCode]->update(['manager_id' => $this->users[$userKey]->id]);
        }
    }

    // -------------------------------------------------------------------------------------------
    // Compliance tree
    // -------------------------------------------------------------------------------------------

    private function seedStructure(): void
    {
        $processAction = app(CreateProcessAction::class);
        $activityAction = app(CreateActivityAction::class);

        foreach ($this->bp['processes'] as $code => [$name, $msKey, $deptCode]) {
            $this->processes[$code] = $processAction->execute([
                'management_system_id' => $this->systems[$msKey]->id,
                'department_id' => $this->departments[$deptCode]->id,
                'name' => $name,
                'code' => $code,
            ]);
        }

        foreach ($this->bp['activities'] as $code => [$name, $processCode]) {
            $this->activities[$code] = $activityAction->execute([
                'process_id' => $this->processes[$processCode]->id,
                'name' => $name,
                'code' => $code,
            ]);
        }
    }

    private function seedFields(): void
    {
        $action = app(CreateFieldAction::class);

        foreach ($this->bp['fields'] as $activityCode => $definitions) {
            foreach ($definitions as [$name, $technical, $type, $required, $dashboard, $report, $rules]) {
                $field = $action->execute($this->activities[$activityCode]->id, [
                    'name' => $name,
                    'technical_name' => $technical,
                    'type' => $type,
                    'is_required' => $required,
                    // A file field IS its evidence — the flag makes the intent explicit in the UI.
                    'requires_evidence' => $type === 'file',
                    'show_in_dashboard' => $dashboard,
                    'show_in_report' => $report,
                    ...$rules,
                ]);

                $this->fields[$activityCode][$technical] = $field->id;
            }
        }
    }

    private function seedCalculatedFields(): void
    {
        $action = app(CreateCalculatedFieldAction::class);

        foreach ($this->bp['calculated'] as [$activityCode, $name, $technical, $expression, $outputType]) {
            $calc = $action->execute($this->activities[$activityCode], [
                'name' => $name,
                'technical_name' => $technical,
                'expression' => $expression,
                'output_type' => $outputType,
            ]);

            $this->calculated[$activityCode][$technical] = $calc->id;
        }
    }

    // -------------------------------------------------------------------------------------------
    // Operational history
    // -------------------------------------------------------------------------------------------

    /**
     * Every record is written by the user who would really have written it, and back-dated to a
     * plausible working day after the period it reports on — so the audit trail and "recent
     * activity" read like a year of use rather than one bulk import.
     */
    private function seedRecords(): int
    {
        $store = app(StoreActivityRecordAction::class);
        $count = 0;

        foreach ($this->bp['records'] as $activityCode => $rows) {
            $activity = $this->activities[$activityCode];

            foreach ($rows as $row) {
                [$periodDate, $userKey, $values] = $row;
                $actor = $this->users[$userKey];
                $evidence = [];

                foreach ($row[3] ?? [] as $technical => $title) {
                    $evidence[$technical] = $this->uploadEvidence($title, $actor, [
                        'Activity: '.$activityCode,
                        'Period: '.$periodDate,
                        'Submitted by: '.$actor->email,
                    ])->id;
                }

                $record = $store->execute($activity, [
                    'period_date' => $periodDate,
                    'values' => $values,
                    'evidence' => $evidence,
                ], $actor);

                $enteredAt = Carbon::parse($periodDate)->addDays(2)->setTime(10, 15);
                $record->forceFill(['created_at' => $enteredAt, 'updated_at' => $enteredAt])->saveQuietly();
                $count++;
            }
        }

        return $count;
    }

    private function seedSchedules(): void
    {
        $action = app(SaveActivityScheduleAction::class);
        $admin = $this->admin();

        foreach ($this->bp['schedules'] as [$activityCode, $frequency, $nextDueOn, $leadDays]) {
            $action->execute($this->activities[$activityCode], [
                'frequency' => $frequency,
                'next_due_on' => $nextDueOn,
                'reminder_lead_days' => $leadDays,
                'is_active' => true,
            ], $admin);
        }
    }

    // -------------------------------------------------------------------------------------------
    // Analytics
    // -------------------------------------------------------------------------------------------

    private function seedWidgets(): void
    {
        $action = app(CreateWidgetAction::class);
        $admin = $this->admin();

        foreach ($this->bp['widgets'] as $key => [$name, $chartType, $aggregation, $timeFilter, $color, $sources]) {
            $this->widgets[$key] = $action->execute([
                'name' => $name,
                'chart_type' => $chartType,
                'aggregation' => $aggregation,
                'time_filter' => $timeFilter,
                'config' => ['color' => $color],
                'sources' => array_map(fn (array $source): array => $this->widgetSource($source), $sources),
            ], $admin);
        }
    }

    /**
     * @param  array{0:string, 1:string, 2:string}  $source  ['f'|'c', activity code, technical name]
     * @return array{source_field_id: ?int, source_calculated_field_id: ?int}
     */
    private function widgetSource(array $source): array
    {
        [$kind, $activityCode, $technical] = $source;

        return $kind === 'f'
            ? ['source_field_id' => $this->fields[$activityCode][$technical], 'source_calculated_field_id' => null]
            : ['source_field_id' => null, 'source_calculated_field_id' => $this->calculated[$activityCode][$technical]];
    }

    /** Place the widgets on the Home + Company boards, then write the authored grid in one batch. */
    private function seedDashboards(): void
    {
        $resolver = app(DashboardResolver::class);
        $layouts = app(DashboardLayoutManager::class);

        foreach ($this->bp['dashboards'] as $scope => $tiles) {
            $dashboard = $resolver->resolve(ScopeType::from($scope), null);
            $grid = [];

            foreach ($tiles as [$widgetKey, $x, $y, $w, $h]) {
                $widget = $this->widgets[$widgetKey];
                $layouts->addWidget($dashboard, $widget);
                $grid[] = ['widget_id' => $widget->id, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h];
            }

            $layouts->saveLayout($dashboard, $grid);
        }
    }

    // -------------------------------------------------------------------------------------------
    // The ISO closed loop
    // -------------------------------------------------------------------------------------------

    /**
     * Each finding is walked through the real workflow — raise → CAPA → implement → approve & close
     * — so its tasks, notifications and status transitions are the ones the app generates. Only the
     * clock is rewritten afterwards.
     */
    private function seedFindings(): int
    {
        $create = app(CreateFindingAction::class);
        $addCapa = app(CreateCorrectiveActionAction::class);
        $implement = app(ImplementCapaAction::class);
        $close = app(ApproveAndCloseAction::class);
        $comment = app(PostFindingCommentAction::class);

        foreach ($this->bp['findings'] as $spec) {
            $severity = FindingSeverity::from($spec['severity']);
            $raisedAt = Carbon::today()->subDays((int) $spec['raised_days_ago'])->setTime(11, 0);
            $raiser = $this->users[$spec['raised_by']];

            $finding = $create->execute([
                'title' => $spec['title'],
                'severity' => $severity,
                'management_system_id' => $this->systems[$spec['ms']]->id,
                'department_id' => $this->departments[$spec['department']]->id,
                'owner_id' => $this->users[$spec['owner']]->id,
                'clause_ref' => $spec['clause'],
                'description' => $spec['description'],
            ], $raiser);

            $this->backdateFinding($finding, $raisedAt, $severity);

            $capa = null;
            if (isset($spec['capa'])) {
                $capa = $addCapa->execute($finding, [
                    'root_cause' => $spec['capa']['root_cause'],
                    'action_plan' => $spec['capa']['action_plan'],
                    'owner_id' => $this->users[$spec['capa']['owner']]->id,
                    'target_date' => $raisedAt->copy()->addDays((int) $spec['capa']['target_days'])->toDateString(),
                ], $raiser);

                $this->stamp($capa, $raisedAt->copy()->addDays(2));
            }

            // R17: a finding can only close over live evidence, so upload it before approving.
            if (isset($spec['evidence'])) {
                $file = $this->uploadEvidence($spec['evidence'], $this->users[$spec['owner']], [
                    'Finding: '.$spec['clause'],
                    'Department: '.$this->departments[$spec['department']]->code,
                    'Raised: '.$raisedAt->toDateString(),
                ]);
                $file->update($capa !== null
                    ? ['corrective_action_id' => $capa->id]
                    : ['finding_id' => $finding->id]);
            }

            if ($capa !== null && in_array($spec['resolve'] ?? null, ['implemented', 'closed'], true)) {
                $implement->execute($capa);
                $this->stamp($capa->refresh(), $raisedAt->copy()->addDays((int) $spec['capa']['target_days'] - 2));
            }

            if (($spec['resolve'] ?? null) === 'closed') {
                // The single approver (D4) — a Manager/Admin holding `close` in that department.
                $close->execute($finding->refresh(), $this->users[$spec['approver'] ?? $spec['owner']]);
                $this->closeStamps($finding->refresh(), $raisedAt->copy()->addDays((int) $spec['capa']['target_days']));
            }

            foreach ($spec['comments'] ?? [] as $index => [$kind, $author, $body]) {
                $isOrg = $kind === 'org';
                $comment->execute(
                    $finding->refresh(),
                    $isOrg ? FindingCommentAuthorKind::OrgUser : FindingCommentAuthorKind::Consultant,
                    $isOrg ? $this->users[$author]->id : $this->consultantId,
                    $isOrg ? $this->users[$author]->name : $author,
                    $body,
                    notifyOwner: ! $isOrg,
                )->forceFill([
                    'created_at' => $raisedAt->copy()->addDays(3 + $index),
                    'updated_at' => $raisedAt->copy()->addDays(3 + $index),
                ])->saveQuietly();
            }
        }

        return count($this->bp['findings']);
    }

    /**
     * Re-anchor a finding in the past, keeping the SLA rule intact (`due_date` = raised + severity
     * SLA) — which is what makes some demo findings genuinely, defensibly overdue. The task the
     * assignment listener just created is re-anchored with it, or the queue would disagree with the
     * finding it points at.
     */
    private function backdateFinding(Finding $finding, Carbon $raisedAt, FindingSeverity $severity): void
    {
        $due = $raisedAt->copy()->addDays($severity->slaDays())->toDateString();

        $finding->forceFill([
            'due_date' => $due,
            'created_at' => $raisedAt,
            'updated_at' => $raisedAt,
        ])->saveQuietly();

        Task::query()->where('finding_id', $finding->id)->whereNull('corrective_action_id')
            ->each(function (Task $task) use ($due, $raisedAt): void {
                $task->forceFill(['due_date' => $due, 'created_at' => $raisedAt, 'updated_at' => $raisedAt])
                    ->saveQuietly();
            });
    }

    /** Back-date a corrective action and the task raised with it. */
    private function stamp(CorrectiveAction $capa, Carbon $at): void
    {
        $capa->forceFill([
            'created_at' => $capa->created_at ?? $at,
            'updated_at' => $at,
            ...($capa->implemented_at !== null ? ['implemented_at' => $at] : []),
        ])->saveQuietly();

        Task::query()->where('corrective_action_id', $capa->id)->each(function (Task $task) use ($capa): void {
            $task->forceFill([
                'created_at' => $capa->created_at,
                'updated_at' => $capa->created_at,
                ...($capa->status->value === 'verified'
                    ? ['status' => 'done', 'completed_at' => $capa->implemented_at]
                    : []),
            ])->saveQuietly();
        });
    }

    /** Move a closed finding's terminal stamps back to when the approval really happened. */
    private function closeStamps(Finding $finding, Carbon $at): void
    {
        $finding->forceFill(['closed_at' => $at, 'updated_at' => $at])->saveQuietly();

        $finding->correctiveActions()->get()->each(function (CorrectiveAction $capa) use ($at): void {
            $capa->forceFill(['verified_at' => $at, 'updated_at' => $at])->saveQuietly();
        });

        Task::query()->where('finding_id', $finding->id)->each(function (Task $task) use ($at): void {
            $task->forceFill(['status' => 'done', 'completed_at' => $at, 'updated_at' => $at])->saveQuietly();
        });
    }

    private function seedConsultationNotes(): void
    {
        $action = app(AddConsultationNoteAction::class);

        foreach ($this->bp['notes'] as $index => [$msKey, $title, $body, $author, $status, $acknowledgedBy]) {
            $note = $action->execute(
                $this->consultantId,
                $author,
                $title,
                $body,
                $msKey !== null ? $this->systems[$msKey]->id : null,
            );

            $writtenAt = Carbon::today()->subDays(9 - $index)->setTime(13, 20);
            $acknowledged = $status === NoteStatus::Acknowledged->value;

            $note->forceFill([
                'created_at' => $writtenAt,
                'updated_at' => $acknowledged ? $writtenAt->copy()->addDays(2) : $writtenAt,
                ...($acknowledged ? [
                    'status' => NoteStatus::Acknowledged,
                    'acknowledged_by' => $this->users[$acknowledgedBy]->id,
                    'acknowledged_at' => $writtenAt->copy()->addDays(2),
                ] : []),
            ])->saveQuietly();
        }
    }

    // -------------------------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------------------------

    /**
     * @param  list<string>  $lines
     */
    private function uploadEvidence(string $title, User $actor, array $lines): EvidenceFile
    {
        $file = EvidenceDocument::upload($title, $this->bp['slug'].' | evidence', [
            ...$lines,
            'Organization: '.$this->bp['name'],
        ]);

        $evidence = app(UploadEvidenceAction::class)->execute($file, $actor->id);

        // The UI shows `original_name`, so keep the Arabic title the reader expects to see.
        $evidence->forceFill(['original_name' => $title.'.pdf'])->saveQuietly();

        return $evidence;
    }

    private function admin(): User
    {
        return $this->users[array_key_first($this->bp['users'])];
    }

    /** True when this schema already carries a scenario — the seeder is safe to re-run. */
    public static function alreadySeeded(): bool
    {
        return Department::query()->exists()
            || ManagementSystem::query()->exists()
            || Finding::query()->exists()
            || ActivityRecord::query()->exists()
            || CalculatedField::query()->exists()
            || ConsultationNote::query()->exists();
    }
}
