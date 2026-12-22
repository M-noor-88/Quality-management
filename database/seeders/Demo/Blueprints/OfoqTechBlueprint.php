<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Blueprints;

use Database\Seeders\Demo\ClientBlueprint;

/**
 * شركة أفق للحلول التقنيّة — a managed-hosting and software house certified to ISO 27001 with an
 * ISO 9001 service layer.
 *
 * The story: a phishing email in April is logged 52 hours late, and an unauthorized-access incident
 * follows in May. The quarterly access review then finds 34 excess privileges and 14 dormant
 * accounts on production. Meanwhile critical-vulnerability remediation inside 30 days falls from
 * 100% to 56%, and the June restore drill of the customer database misses its 120-minute RTO by
 * nearly three times.
 */
final class OfoqTechBlueprint implements ClientBlueprint
{
    private const SCAN_SCOPES = ['الخوادم الإنتاجيّة', 'تطبيقات الويب', 'الشبكة الداخليّة'];

    private const BACKUP_SETS = ['قاعدة بيانات العملاء', 'ملفّات التطبيق', 'إعدادات البنية'];

    private const CONSULTANT = 'م. عبدالله السالم';

    public function definition(): array
    {
        return [
            'slug' => 'ofoq',
            'name' => 'شركة أفق للحلول التقنيّة',
            'sector' => 'الاستضافة المُدارة وتطوير البرمجيّات',
            'primary_standard' => 'ISO 27001:2022',
            'activated_at' => '2026-01-19',
            'consultant' => [self::CONSULTANT, 'abdullah@qms.test'],

            'management_systems' => [
                'ISMS' => [
                    'ISO 27001:2022',
                    'نظام إدارة أمن المعلومات (ISO 27001:2022)',
                    'يغطّي إدارة الثغرات، وحوادث أمن المعلومات، وضبط الصلاحيّات، واستمراريّة الأعمال، وأمن دورة التطوير.',
                ],
                'QMS' => [
                    'ISO 9001:2015',
                    'نظام إدارة الجودة (ISO 9001:2015)',
                    'يغطّي الالتزام باتّفاقيّات مستوى الخدمة، وجودة الدعم الفنّيّ، ورضا العملاء.',
                ],
            ],

            'departments' => [
                'SEC' => ['أمن المعلومات', 5],
                'OPS' => ['العمليّات والبنية التحتيّة', 11],
                'DEV' => ['تطوير البرمجيّات', 16],
                'SRV' => ['خدمة العملاء والدعم', 9],
            ],

            'users' => [
                'admin' => ['أنس الفيصل', 'anas@ofoq.test', 'admin', ['SEC', 'OPS', 'DEV', 'SRV']],
                'ciso' => ['رنا الخالدي', 'rana@ofoq.test', 'manager', ['SEC', 'DEV']],
                'ops' => ['مازن العتيبي', 'mazen@ofoq.test', 'manager', ['OPS', 'SRV']],
                'auditor' => ['سلطان الدوسري', 'sultan@ofoq.test', 'auditor', ['SEC', 'OPS', 'DEV', 'SRV']],
                'engineer' => ['دانة الحمدان', 'dana@ofoq.test', 'contributor', ['SEC', 'DEV']],
                'support' => ['زياد المطيري', 'ziad@ofoq.test', 'contributor', ['OPS', 'SRV']],
            ],

            'managers' => ['SEC' => 'ciso', 'DEV' => 'ciso', 'OPS' => 'ops', 'SRV' => 'ops'],

            'processes' => [
                'P1' => ['إدارة الثغرات والحوادث', 'ISMS', 'SEC'],
                'P2' => ['إدارة الوصول واستمراريّة الأعمال', 'ISMS', 'OPS'],
                'P3' => ['أمن دورة تطوير البرمجيّات', 'ISMS', 'DEV'],
                'P4' => ['جودة الخدمة والدعم', 'QMS', 'SRV'],
            ],

            'activities' => [
                'A1.1' => ['فحص الثغرات الشهريّ', 'P1'],
                'A1.2' => ['سجلّ حوادث أمن المعلومات', 'P1'],
                'A2.1' => ['مراجعة صلاحيّات الوصول', 'P2'],
                'A2.2' => ['اختبار استعادة النسخ الاحتياطيّة', 'P2'],
                'A3.1' => ['مراجعة أمن الشيفرة قبل الإصدار', 'P3'],
                'A4.1' => ['قياس الالتزام باتّفاقيّة مستوى الخدمة', 'P4'],
            ],

            'fields' => [
                'A1.1' => [
                    ['رمز الفحص', 'scan_ref', 'text', true, true, true, []],
                    ['نطاق الفحص', 'scan_scope', 'dropdown', true, true, true, ['allowed_values' => self::SCAN_SCOPES]],
                    ['ثغرات حرجة مكتشفة', 'critical_found', 'number', true, true, true, ['min' => 0, 'max' => 1000]],
                    ['ثغرات عالية الخطورة', 'high_found', 'number', true, true, true, ['min' => 0, 'max' => 1000]],
                    ['المُعالَجة خلال 30 يومًا', 'remediated_30d', 'number', true, true, true, ['min' => 0, 'max' => 2000]],
                    ['تقرير الفحص', 'scan_report', 'file', false, false, false, []],
                ],
                'A1.2' => [
                    ['رمز الحادثة', 'incident_ref', 'text', true, true, true, []],
                    ['تصنيف الحادثة', 'incident_category', 'dropdown', true, true, true, ['allowed_values' => ['تصيّد إلكترونيّ', 'وصول غير مصرّح', 'برمجيّة خبيثة', 'تسريب بيانات']]],
                    ['مستوى الخطورة', 'severity_level', 'dropdown', true, true, true, ['allowed_values' => ['عالٍ', 'متوسّط', 'منخفض']]],
                    ['ساعات حتّى الاكتشاف', 'detection_hours', 'number', true, true, true, ['min' => 0, 'max' => 2000]],
                    ['ساعات حتّى الاحتواء', 'containment_hours', 'number', true, true, true, ['min' => 0, 'max' => 2000]],
                    ['تقرير الحادثة', 'incident_report', 'file', false, false, false, []],
                ],
                'A2.1' => [
                    ['نطاق المراجعة', 'review_scope', 'dropdown', true, true, true, ['allowed_values' => ['أنظمة الإنتاج', 'قواعد البيانات', 'أدوات الإدارة']]],
                    ['الحسابات المُراجَعة', 'accounts_reviewed', 'number', true, true, true, ['min' => 1, 'max' => 5000]],
                    ['صلاحيّات زائدة عن الحاجة', 'excess_privileges', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['حسابات خاملة', 'dormant_accounts', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['حسابات جرى سحب صلاحيّاتها', 'revoked_accounts', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                ],
                'A2.2' => [
                    ['مجموعة النسخ الاحتياطيّ', 'backup_set', 'dropdown', true, true, true, ['allowed_values' => self::BACKUP_SETS]],
                    ['زمن الاستعادة الفعليّ (دقيقة)', 'restore_minutes', 'number', true, true, true, ['min' => 1, 'max' => 5000]],
                    ['زمن الاستعادة المستهدف (دقيقة)', 'rto_target_minutes', 'number', true, true, true, ['min' => 1, 'max' => 5000]],
                    ['النتيجة', 'restore_result', 'dropdown', true, true, true, ['allowed_values' => ['ناجح', 'ناجح جزئيًّا', 'فاشل']]],
                    ['محضر الاختبار', 'restore_minutes_report', 'file', false, false, false, []],
                ],
                'A3.1' => [
                    ['رمز الإصدار', 'release_ref', 'text', true, true, true, []],
                    ['ملاحظات أمنيّة حرجة', 'findings_critical', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['ملاحظات أمنيّة عالية', 'findings_high', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['المُعالَج قبل الإصدار', 'fixed_before_release', 'number', true, true, true, ['min' => 0, 'max' => 1000]],
                    ['هل اجتاز بوّابة الأمن؟', 'security_gate_passed', 'boolean', true, true, true, []],
                ],
                'A4.1' => [
                    ['خطّ الخدمة', 'service_line', 'dropdown', true, true, true, ['allowed_values' => ['الاستضافة المُدارة', 'الدعم الفنّيّ', 'التطوير حسب الطلب']]],
                    ['إجماليّ التذاكر', 'tickets_total', 'number', true, true, true, ['min' => 1, 'max' => 20000]],
                    ['التذاكر ضمن مستوى الخدمة', 'tickets_within_sla', 'number', true, true, true, ['min' => 0, 'max' => 20000]],
                    ['مؤشّر رضا العملاء (%)', 'csat_score', 'percentage', true, true, true, []],
                ],
            ],

            'calculated' => [
                ['A1.1', 'معدّل معالجة الثغرات خلال 30 يومًا', 'remediation_rate', '(remediated_30d / (critical_found + high_found)) * 100', 'percentage'],
                ['A1.2', 'إجماليّ زمن دورة الحادثة (ساعة)', 'incident_cycle_hours', 'detection_hours + containment_hours', 'number'],
                ['A2.1', 'سلامة الصلاحيّات', 'privilege_hygiene', '((accounts_reviewed - excess_privileges - dormant_accounts) / accounts_reviewed) * 100', 'percentage'],
                ['A2.2', 'تحقيق زمن الاستعادة المستهدف', 'rto_achievement', '(rto_target_minutes / restore_minutes) * 100', 'percentage'],
                ['A3.1', 'معدّل الإغلاق قبل الإصدار', 'gate_fix_rate', '(fixed_before_release / (findings_critical + findings_high)) * 100', 'percentage'],
                ['A4.1', 'الالتزام باتّفاقيّة مستوى الخدمة', 'sla_compliance', '(tickets_within_sla / tickets_total) * 100', 'percentage'],
                ['A4.1', 'التكلفة التقديريّة لتذاكر التجاوز', 'sla_breach_cost', '(tickets_total - tickets_within_sla) * 45', 'currency'],
            ],

            'records' => [
                // Remediation inside 30 days falls from 100% in January to 56% in June.
                'A1.1' => [
                    ['2026-01-15', 'engineer', ['scan_ref' => 'SC-2601', 'scan_scope' => 'الخوادم الإنتاجيّة', 'critical_found' => 2, 'high_found' => 9, 'remediated_30d' => 11], ['scan_report' => 'تقرير فحص الثغرات SC-2601 — يناير 2026']],
                    ['2026-02-12', 'engineer', ['scan_ref' => 'SC-2602', 'scan_scope' => 'تطبيقات الويب', 'critical_found' => 1, 'high_found' => 12, 'remediated_30d' => 12], ['scan_report' => 'تقرير فحص الثغرات SC-2602 — فبراير 2026']],
                    ['2026-03-12', 'engineer', ['scan_ref' => 'SC-2603', 'scan_scope' => 'الخوادم الإنتاجيّة', 'critical_found' => 3, 'high_found' => 14, 'remediated_30d' => 13], ['scan_report' => 'تقرير فحص الثغرات SC-2603 — مارس 2026']],
                    ['2026-04-16', 'engineer', ['scan_ref' => 'SC-2604', 'scan_scope' => 'تطبيقات الويب', 'critical_found' => 5, 'high_found' => 18, 'remediated_30d' => 14], ['scan_report' => 'تقرير فحص الثغرات SC-2604 — أبريل 2026']],
                    ['2026-05-14', 'engineer', ['scan_ref' => 'SC-2605', 'scan_scope' => 'الشبكة الداخليّة', 'critical_found' => 4, 'high_found' => 21, 'remediated_30d' => 15], ['scan_report' => 'تقرير فحص الثغرات SC-2605 — مايو 2026']],
                    ['2026-06-11', 'engineer', ['scan_ref' => 'SC-2606', 'scan_scope' => 'الخوادم الإنتاجيّة', 'critical_found' => 6, 'high_found' => 19, 'remediated_30d' => 14], ['scan_report' => 'تقرير فحص الثغرات SC-2606 — يونيو 2026']],
                    ['2026-07-16', 'engineer', ['scan_ref' => 'SC-2607', 'scan_scope' => 'تطبيقات الويب', 'critical_found' => 3, 'high_found' => 16, 'remediated_30d' => 15], ['scan_report' => 'تقرير فحص الثغرات SC-2607 — يوليو 2026']],
                    ['2026-08-13', 'engineer', ['scan_ref' => 'SC-2608', 'scan_scope' => 'الخوادم الإنتاجيّة', 'critical_found' => 1, 'high_found' => 11, 'remediated_30d' => 11], ['scan_report' => 'تقرير فحص الثغرات SC-2608 — أغسطس 2026']],
                ],
                // The April phishing report is logged 52 hours late; unauthorized access follows in May.
                'A1.2' => [
                    ['2026-02-19', 'engineer', ['incident_ref' => 'IR-2601', 'incident_category' => 'تصيّد إلكترونيّ', 'severity_level' => 'منخفض', 'detection_hours' => 6, 'containment_hours' => 3]],
                    ['2026-04-09', 'engineer', ['incident_ref' => 'IR-2602', 'incident_category' => 'تصيّد إلكترونيّ', 'severity_level' => 'متوسّط', 'detection_hours' => 52, 'containment_hours' => 9], ['incident_report' => 'تقرير حادثة التصيّد IR-2602']],
                    ['2026-05-06', 'engineer', ['incident_ref' => 'IR-2603', 'incident_category' => 'وصول غير مصرّح', 'severity_level' => 'عالٍ', 'detection_hours' => 18, 'containment_hours' => 6], ['incident_report' => 'تقرير حادثة الوصول غير المصرّح IR-2603']],
                    ['2026-06-24', 'engineer', ['incident_ref' => 'IR-2604', 'incident_category' => 'برمجيّة خبيثة', 'severity_level' => 'متوسّط', 'detection_hours' => 9, 'containment_hours' => 4]],
                    ['2026-07-15', 'engineer', ['incident_ref' => 'IR-2605', 'incident_category' => 'تصيّد إلكترونيّ', 'severity_level' => 'منخفض', 'detection_hours' => 4, 'containment_hours' => 2]],
                    ['2026-08-11', 'engineer', ['incident_ref' => 'IR-2606', 'incident_category' => 'تصيّد إلكترونيّ', 'severity_level' => 'منخفض', 'detection_hours' => 3, 'containment_hours' => 1]],
                ],
                // Q2 review: 34 excess privileges and 14 dormant accounts on production.
                'A2.1' => [
                    ['2026-02-27', 'support', ['review_scope' => 'أنظمة الإنتاج', 'accounts_reviewed' => 148, 'excess_privileges' => 21, 'dormant_accounts' => 9, 'revoked_accounts' => 24]],
                    ['2026-02-27', 'support', ['review_scope' => 'قواعد البيانات', 'accounts_reviewed' => 58, 'excess_privileges' => 8, 'dormant_accounts' => 3, 'revoked_accounts' => 9]],
                    ['2026-05-29', 'support', ['review_scope' => 'أنظمة الإنتاج', 'accounts_reviewed' => 156, 'excess_privileges' => 34, 'dormant_accounts' => 14, 'revoked_accounts' => 31]],
                    ['2026-05-29', 'support', ['review_scope' => 'قواعد البيانات', 'accounts_reviewed' => 62, 'excess_privileges' => 11, 'dormant_accounts' => 5, 'revoked_accounts' => 12]],
                    ['2026-08-21', 'support', ['review_scope' => 'أنظمة الإنتاج', 'accounts_reviewed' => 161, 'excess_privileges' => 12, 'dormant_accounts' => 4, 'revoked_accounts' => 15]],
                    ['2026-08-21', 'support', ['review_scope' => 'أدوات الإدارة', 'accounts_reviewed' => 44, 'excess_privileges' => 5, 'dormant_accounts' => 2, 'revoked_accounts' => 6]],
                ],
                // June's customer-database drill takes 315 minutes against a 120-minute RTO.
                'A2.2' => [
                    ['2026-01-28', 'support', ['backup_set' => 'قاعدة بيانات العملاء', 'restore_minutes' => 95, 'rto_target_minutes' => 120, 'restore_result' => 'ناجح']],
                    ['2026-02-25', 'support', ['backup_set' => 'ملفّات التطبيق', 'restore_minutes' => 68, 'rto_target_minutes' => 90, 'restore_result' => 'ناجح']],
                    ['2026-03-25', 'support', ['backup_set' => 'قاعدة بيانات العملاء', 'restore_minutes' => 112, 'rto_target_minutes' => 120, 'restore_result' => 'ناجح']],
                    ['2026-04-29', 'support', ['backup_set' => 'إعدادات البنية', 'restore_minutes' => 40, 'rto_target_minutes' => 60, 'restore_result' => 'ناجح']],
                    ['2026-05-27', 'support', ['backup_set' => 'قاعدة بيانات العملاء', 'restore_minutes' => 168, 'rto_target_minutes' => 120, 'restore_result' => 'ناجح جزئيًّا']],
                    ['2026-06-24', 'support', ['backup_set' => 'قاعدة بيانات العملاء', 'restore_minutes' => 315, 'rto_target_minutes' => 120, 'restore_result' => 'فاشل'], ['restore_minutes_report' => 'محضر اختبار استعادة قاعدة بيانات العملاء — يونيو 2026']],
                    ['2026-07-29', 'support', ['backup_set' => 'قاعدة بيانات العملاء', 'restore_minutes' => 104, 'rto_target_minutes' => 120, 'restore_result' => 'ناجح']],
                    ['2026-08-19', 'support', ['backup_set' => 'قاعدة بيانات العملاء', 'restore_minutes' => 88, 'rto_target_minutes' => 120, 'restore_result' => 'ناجح']],
                ],
                'A3.1' => [
                    ['2026-01-23', 'engineer', ['release_ref' => 'REL-2026.1', 'findings_critical' => 0, 'findings_high' => 4, 'fixed_before_release' => 4, 'security_gate_passed' => true]],
                    ['2026-02-20', 'engineer', ['release_ref' => 'REL-2026.2', 'findings_critical' => 1, 'findings_high' => 6, 'fixed_before_release' => 7, 'security_gate_passed' => true]],
                    ['2026-03-20', 'engineer', ['release_ref' => 'REL-2026.3', 'findings_critical' => 0, 'findings_high' => 5, 'fixed_before_release' => 5, 'security_gate_passed' => true]],
                    ['2026-04-24', 'engineer', ['release_ref' => 'REL-2026.4', 'findings_critical' => 2, 'findings_high' => 9, 'fixed_before_release' => 8, 'security_gate_passed' => false]],
                    ['2026-05-22', 'engineer', ['release_ref' => 'REL-2026.5', 'findings_critical' => 1, 'findings_high' => 7, 'fixed_before_release' => 8, 'security_gate_passed' => true]],
                    ['2026-06-19', 'engineer', ['release_ref' => 'REL-2026.6', 'findings_critical' => 3, 'findings_high' => 11, 'fixed_before_release' => 9, 'security_gate_passed' => false]],
                    ['2026-07-24', 'engineer', ['release_ref' => 'REL-2026.7', 'findings_critical' => 0, 'findings_high' => 6, 'fixed_before_release' => 6, 'security_gate_passed' => true]],
                    ['2026-08-21', 'engineer', ['release_ref' => 'REL-2026.8', 'findings_critical' => 0, 'findings_high' => 4, 'fixed_before_release' => 4, 'security_gate_passed' => true]],
                ],
                'A4.1' => [
                    ['2026-01-31', 'support', ['service_line' => 'الاستضافة المُدارة', 'tickets_total' => 412, 'tickets_within_sla' => 396, 'csat_score' => 92.6]],
                    ['2026-02-28', 'support', ['service_line' => 'الدعم الفنّيّ', 'tickets_total' => 388, 'tickets_within_sla' => 371, 'csat_score' => 91.8]],
                    ['2026-03-31', 'support', ['service_line' => 'الاستضافة المُدارة', 'tickets_total' => 434, 'tickets_within_sla' => 402, 'csat_score' => 90.1]],
                    ['2026-04-30', 'support', ['service_line' => 'الدعم الفنّيّ', 'tickets_total' => 466, 'tickets_within_sla' => 411, 'csat_score' => 86.4]],
                    ['2026-05-31', 'support', ['service_line' => 'الاستضافة المُدارة', 'tickets_total' => 452, 'tickets_within_sla' => 398, 'csat_score' => 85.2]],
                    ['2026-06-30', 'support', ['service_line' => 'الدعم الفنّيّ', 'tickets_total' => 478, 'tickets_within_sla' => 407, 'csat_score' => 83.6]],
                    ['2026-07-31', 'support', ['service_line' => 'الاستضافة المُدارة', 'tickets_total' => 441, 'tickets_within_sla' => 411, 'csat_score' => 88.9]],
                    ['2026-08-25', 'support', ['service_line' => 'الدعم الفنّيّ', 'tickets_total' => 402, 'tickets_within_sla' => 386, 'csat_score' => 91.5]],
                ],
            ],

            'schedules' => [
                ['A1.1', 'monthly', '2026-09-14', 3],
                ['A1.2', 'monthly', '2026-09-11', 2],
                ['A2.1', 'quarterly', '2026-11-27', 10],
                ['A2.2', 'monthly', '2026-09-23', 5],
                ['A3.1', 'monthly', '2026-09-21', 3],
                ['A4.1', 'monthly', '2026-09-30', 4],
            ],

            'widgets' => [
                'remediation_kpi' => ['متوسّط معالجة الثغرات خلال 30 يومًا', 'kpi', 'avg', 'all_time', null, [['c', 'A1.1', 'remediation_rate']]],
                'remediation_trend' => ['معالجة الثغرات شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A1.1', 'remediation_rate']]],
                'critical_bars' => ['الثغرات الحرجة المكتشفة شهريًّا', 'bar', 'sum', 'monthly', 'chart-4', [['f', 'A1.1', 'critical_found']]],
                'incident_mix' => ['تصنيف حوادث أمن المعلومات', 'pie', null, 'all_time', null, [['f', 'A1.2', 'incident_category']]],
                'detection_trend' => ['ساعات دورة الحادثة شهريًّا', 'line', 'avg', 'monthly', 'chart-6', [['c', 'A1.2', 'incident_cycle_hours']]],
                'privilege_kpi' => ['متوسّط سلامة الصلاحيّات', 'kpi', 'avg', 'all_time', null, [['c', 'A2.1', 'privilege_hygiene']]],
                'rto_trend' => ['تحقيق زمن الاستعادة المستهدف', 'line', 'avg', 'monthly', null, [['c', 'A2.2', 'rto_achievement']]],
                'restore_mix' => ['نتيجة اختبارات الاستعادة', 'bar', null, 'all_time', null, [['f', 'A2.2', 'restore_result']]],
                'sla_trend' => ['الالتزام باتّفاقيّة مستوى الخدمة', 'line', 'avg', 'monthly', 'chart-3', [['c', 'A4.1', 'sla_compliance']]],
                'gate_trend' => ['الإغلاق قبل الإصدار شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A3.1', 'gate_fix_rate']]],
                // A Table over a file field lists every upload as a download link (widget evidence,
                // Feature B) — a multi-source table would collapse to one row per period instead.
                'scan_table' => ['تقارير فحص الثغرات المرفقة', 'table', null, 'all_time', null, [['f', 'A1.1', 'scan_report']]],
            ],

            'dashboards' => [
                'home' => [
                    ['remediation_kpi', 0, 0, 4, 4],
                    ['privilege_kpi', 4, 0, 4, 4],
                    ['incident_mix', 8, 0, 4, 4],
                    ['remediation_trend', 0, 4, 7, 4],
                    ['restore_mix', 7, 4, 5, 4],
                    ['sla_trend', 0, 8, 12, 4],
                ],
                'company' => [
                    ['remediation_trend', 0, 0, 7, 4],
                    ['remediation_kpi', 7, 0, 5, 4],
                    ['critical_bars', 0, 4, 6, 4],
                    ['detection_trend', 6, 4, 6, 4],
                    ['rto_trend', 0, 8, 7, 4],
                    ['restore_mix', 7, 8, 5, 4],
                    ['gate_trend', 0, 12, 7, 4],
                    ['privilege_kpi', 7, 12, 5, 4],
                    ['scan_table', 0, 16, 12, 4],
                ],
            ],

            'findings' => [
                'F1' => [
                    'title' => 'تجاوز مهلة الثلاثين يومًا في معالجة الثغرات الحرجة',
                    'severity' => 'major',
                    'ms' => 'ISMS',
                    'department' => 'SEC',
                    'owner' => 'ciso',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => 'A.8.8',
                    'description' => 'هبط معدّل معالجة الثغرات الحرجة والعالية خلال 30 يومًا من 100% في يناير إلى 56.0% في يونيو. في فحص يونيو وحده بقيت 11 ثغرة من 25 دون معالجة بعد المهلة، منها 6 حرجة على الخوادم الإنتاجيّة. السياسة الداخليّة تُلزِم بإغلاق الحرجة خلال 15 يومًا.',
                    'raised_days_ago' => 43,
                    'capa' => [
                        'root_cause' => '1) لماذا تأخّرت المعالجة؟ لأنّ نوافذ الصيانة المتاحة لا تكفي لعدد التصحيحات. 2) لماذا لا تكفي؟ لأنّ نافذة واحدة شهريّة مدّتها أربع ساعات لكامل بيئة الإنتاج. 3) لماذا نافذة واحدة؟ لأنّ اتّفاقيّات مستوى الخدمة مع ثلاثة عملاء لا تسمح بانقطاع إضافيّ. 4) لماذا لا تسمح؟ لأنّ البيئة أحاديّة النسخة دون تجاوز فشل. 5) لماذا لم تُعالَج البنية؟ لأنّ مشروع التكرار مؤجَّل منذ 2025 دون قرار. — السبب الجذريّ: بنية إنتاج أحاديّة النسخة تحصر التصحيح في نافذة شهريّة واحدة لا تتّسع لحجم الثغرات المكتشفة.',
                        'action_plan' => '(1) رفع نوافذ الصيانة إلى أسبوعيّة للتصحيحات الحرجة فقط. (2) تفعيل التكرار وتجاوز الفشل لثلاث خدمات إنتاج حرجة قبل نهاية الربع. (3) فصل مسار «حرج» بمهلة 15 يومًا عن مسار «عالٍ» بمهلة 30 يومًا في لوحة المتابعة. (4) تقرير أسبوعيّ لمدير أمن المعلومات بالثغرات المتجاوزة للمهلة. (5) عرض قرار مشروع التكرار على الإدارة العليا خلال أسبوعين.',
                        'owner' => 'ciso',
                        'target_days' => 25,
                    ],
                    'comments' => [
                        ['consultant', self::CONSULTANT, 'المهلة ليست المشكلة — البنية هي المشكلة. أيّ خطّة تصحيح لا تعالج أحاديّة النسخة ستعيد إنتاج المخالفة نفسها في الربع القادم. أوصي بأن يكون قرار مشروع التكرار جزءًا من الإجراء التصحيحيّ لا توصية منفصلة.'],
                        ['org', 'ciso', 'رُفِعت نوافذ الصيانة إلى أسبوعيّة اعتبارًا من 20 يوليو، وارتفع المعدّل إلى 91.7% في أغسطس. مشروع التكرار مُدرَج على اجتماع الإدارة القادم.'],
                    ],
                ],
                'F2' => [
                    'title' => 'فشل اختبار استعادة قاعدة بيانات العملاء وتجاوز زمن الاستعادة المستهدف',
                    'severity' => 'major',
                    'ms' => 'ISMS',
                    'department' => 'OPS',
                    'owner' => 'ops',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => 'A.5.29',
                    'description' => 'استغرق اختبار استعادة قاعدة بيانات العملاء في 2026-06-24 مدّة 315 دقيقة مقابل زمن استعادة مستهدف 120 دقيقة، وانتهى بنتيجة «فاشل» لعدم اكتمال استعادة آخر ساعتين من المعاملات. الاختبار السابق في مايو كان «ناجحًا جزئيًّا» عند 168 دقيقة ولم يُفتَح له إجراء.',
                    'raised_days_ago' => 22,
                    'capa' => [
                        'root_cause' => 'سجلّات المعاملات (transaction logs) لم تكن مشمولة في جدول النسخ الاحتياطيّ إلّا كلّ ستّ ساعات، بينما النسخة الكاملة يوميّة — فجوة الاستعادة الفعليّة أوسع بكثير من المعلن في خطّة الاستمراريّة.',
                        'action_plan' => 'رفع تكرار نسخ سجلّات المعاملات إلى كلّ 15 دقيقة · فصل مسار الاستعادة عن الشبكة الإنتاجيّة لتسريعه · إعادة الاختبار شهريًّا لثلاثة أشهر متتالية · تحديث خطّة الاستمراريّة بزمن استعادة واقعيّ · اعتبار نتيجة «ناجح جزئيًّا» فتحًا تلقائيًّا لمخالفة.',
                        'owner' => 'ops',
                        'target_days' => 18,
                    ],
                    'resolve' => 'implemented',
                    'evidence' => 'محضر إعادة اختبار الاستعادة وخطّة الاستمراريّة المحدَّثة',
                ],
                'F3' => [
                    'title' => 'حسابات خاملة بصلاحيّات مرتفعة على أنظمة الإنتاج',
                    'severity' => 'minor',
                    'ms' => 'ISMS',
                    'department' => 'OPS',
                    'owner' => 'ops',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => 'A.5.18',
                    'description' => 'كشفت مراجعة الربع الثاني عن 34 صلاحيّة زائدة عن الحاجة و14 حسابًا خاملًا من أصل 156 حسابًا على أنظمة الإنتاج — أي سلامة صلاحيّات 69.2% مقابل 79.7% في الربع الأوّل. لا يوجد دليل على استغلال، لكنّ سطح الهجوم اتّسع.',
                    'raised_days_ago' => 18,
                ],
                'F4' => [
                    'title' => 'تأخّر تسجيل حادثة تصيّد إلكترونيّ خارج المهلة المعتمدة',
                    'severity' => 'minor',
                    'ms' => 'ISMS',
                    'department' => 'SEC',
                    'owner' => 'ciso',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => 'A.6.8',
                    'description' => 'سُجِّلت الحادثة IR-2602 بعد 52 ساعة من وقوعها، مقابل مهلة معتمدة قدرها 24 ساعة. الحادثة نفسها احتُويت خلال 9 ساعات من التسجيل، لكنّ التأخّر منع الربط المبكّر بحادثة الوصول غير المصرّح IR-2603 التي وقعت بعدها بأربعة أسابيع.',
                    'raised_days_ago' => 68,
                    'capa' => [
                        'root_cause' => 'قناة الإبلاغ الوحيدة كانت البريد الإلكترونيّ لفريق الأمن، ولا يوجد مناوب خارج ساعات العمل ولا تصعيد آليّ عند عدم الاستجابة خلال 4 ساعات.',
                        'action_plan' => 'تفعيل قناة إبلاغ فوريّة داخل أدوات العمل مع تصعيد آليّ · جدولة مناوبة أمنيّة على مدار الأسبوع · حملة توعية لكامل الموظّفين (72 موظّفًا) · مراجعة شهريّة لزمن الاكتشاف والاحتواء ضمن نموذج A1.2.',
                        'owner' => 'ciso',
                        'target_days' => 42,
                    ],
                    'resolve' => 'closed',
                    'evidence' => 'إجراء الإبلاغ المحدَّث وجدول المناوبة الأمنيّة',
                    'comments' => [
                        ['org', 'ciso', 'انخفض زمن الاكتشاف من 52 ساعة إلى 4 ساعات في يوليو و3 ساعات في أغسطس بعد تفعيل قناة الإبلاغ الفوريّة والمناوبة.'],
                    ],
                ],
            ],

            'notes' => [
                [
                    'ISMS',
                    'المهلة الزمنيّة لا تُصلَح بالتذكير — تُصلَح بالبنية',
                    '«ثلاث إشارات مترابطة: هبوط معالجة الثغرات إلى 56% في يونيو، وفشل اختبار الاستعادة عند 315 دقيقة مقابل 120، وتجاوز صلاحيّات بلغ 34 حسابًا. الثلاثة تعود إلى قيد واحد: بيئة إنتاج أحاديّة النسخة تجعل كلّ تغيير مكلفًا فتؤجَّل التغييرات. أوصي بأن يُعرَض مشروع التكرار على الإدارة بوصفه معالجة لثلاث مخالفات لا مشروعًا تقنيًّا مستقلًّا — الأرقام الثلاثة أمامكم في المنصّة وتكفي لبناء الحالة.»',
                    self::CONSULTANT,
                    'acknowledged',
                    'admin',
                ],
                [
                    'QMS',
                    'رضا العملاء يتبع الالتزام بمستوى الخدمة بشهر واحد',
                    '«الالتزام باتّفاقيّة مستوى الخدمة هبط إلى 85.1% في يونيو، وتبعه مؤشّر رضا العملاء إلى 83.6% في الشهر نفسه ثمّ تعافى الاثنان معًا في يوليو وأغسطس. هذه علاقة قابلة للاستثمار: راقبوا sla_compliance أسبوعيًّا بعتبة 92% وستحصلون على إنذار مبكّر لرضا العملاء قبل أن يظهر في الاستبانة. وأنبّه إلى أنّ إصداري REL-2026.4 وREL-2026.6 لم يجتازا بوّابة الأمن ومع ذلك صدرا — وهذا استثناء يجب أن يُوثَّق بموافقة مُسمّاة لا أن يمرّ صامتًا.»',
                    self::CONSULTANT,
                    'open',
                    null,
                ],
            ],
        ];
    }
}
