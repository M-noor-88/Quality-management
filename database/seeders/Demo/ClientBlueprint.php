<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/**
 * One demo client organization, described as pure data.
 *
 * A blueprint carries NO behaviour — {@see TenantScenarioBuilder} is the single engine that turns
 * any blueprint into a live tenant schema through the app's own Actions (never raw inserts), so a
 * seeded client is indistinguishable from one a human built through the UI.
 *
 * The returned array shape (every key required unless marked optional):
 *
 * ```
 * 'slug'             string   subdomain label, also the tenant schema suffix (tenant_<slug>)
 * 'name'             string   legal name, Arabic — the product is English/LTR, the DATA is Arabic
 * 'sector'           string   one line, used in the management-system descriptions
 * 'primary_standard' string   must exist in the central `standards` catalog
 * 'activated_at'     string   Y-m-d the org finished the Setup Wizard
 *
 * 'management_systems' array<string msKey, array{0:string standardCode, 1:string name, 2:string description}>
 * 'departments'        array<string deptCode, array{0:string name, 1:int plannedUsers}>
 * 'users'              array<string userKey, array{0:string name, 1:string email, 2:string roleSlug, 3:list<string> deptCodes}>
 * 'managers'           array<string deptCode, string userKey>
 * 'processes'          array<string processCode, array{0:string name, 1:string msKey, 2:string deptCode}>
 * 'activities'         array<string activityCode, array{0:string name, 1:string processCode}>
 *
 * 'fields'      array<string activityCode, list<array{
 *                   0:string name, 1:string technicalName, 2:string type,
 *                   3:bool required, 4:bool showInDashboard, 5:bool showInReport,
 *                   6:array{min?:float,max?:float,allowed_values?:list<string>}
 *               }>>
 *
 * 'calculated'  list<array{0:string activityCode, 1:string name, 2:string technicalName,
 *                          3:string expression, 4:string outputType}>
 *
 * 'records'     array<string activityCode, list<array{
 *                   0:string periodDate (Y-m-d), 1:string userKey,
 *                   2:array<string technicalName, scalar> values,
 *                   3?:array<string technicalName, string> evidence — file field => document title
 *               }>>
 *
 * 'schedules'   list<array{0:string activityCode, 1:string frequency, 2:string nextDueOn, 3:int leadDays}>
 *
 * 'widgets'     array<string widgetKey, array{
 *                   0:string name, 1:string chartType, 2:?string aggregation, 3:string timeFilter,
 *                   4:?string colorToken, 5:list<array{0:'f'|'c', 1:string activityCode, 2:string technicalName}>
 *               }>
 *
 * 'dashboards'  array<'home'|'company', list<array{0:string widgetKey, 1:int x, 2:int y, 3:int w, 4:int h}>>
 *
 * 'findings'    array<string findingKey, array{
 *                   title, severity, ms, department, owner, raised_by, clause, description,
 *                   raised_days_ago:int,                 // drives created_at AND the SLA due date
 *                   capa?:array{root_cause, action_plan, owner, target_days:int},
 *                   resolve?:'implemented'|'closed',     // walked through the real workflow
 *                   evidence?:string,                    // document title — REQUIRED to close (R17)
 *                   comments?:list<array{0:'org'|'consultant', 1:string userKeyOrConsultantName, 2:string body}>
 *               }>
 *
 * 'notes'       list<array{0:?string msKey, 1:string title, 2:string body, 3:string consultantName,
 *                          4:'open'|'acknowledged', 5?:string acknowledgedByUserKey}>
 * ```
 */
interface ClientBlueprint
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array;
}
