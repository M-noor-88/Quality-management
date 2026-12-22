<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Blueprints;

use Database\Seeders\Demo\ClientBlueprint;

/**
 * مستشفى الأمل التخصّصيّ — a 180-bed specialist hospital running ISO 9001 with ISO 45001 over it.
 *
 * The story: healthcare-associated infection rates in the ICU more than double between February
 * and June, and the hand-hygiene observations for that same unit are the lowest in the hospital
 * over exactly those months. Alongside it, needlestick injuries climb after a new cohort of
 * residents arrives, and incident reporting inside 24 hours slips from 89% to 60%.
 */
final class AmalHospitalBlueprint implements ClientBlueprint
{
    private const UNITS = ['العناية المركّزة', 'الباطنة', 'الجراحة', 'الطوارئ'];

    private const ANALYZERS = ['محلّل الكيمياء الحيويّة', 'محلّل الدم الكامل', 'جهاز الهرمونات'];

    private const CONSULTANT = 'د. هشام المهنّا';

    public function definition(): array
    {
        return [
            'slug' => 'amal',
            'name' => 'مستشفى الأمل التخصّصيّ',
            'sector' => 'الرعاية الصحّيّة التخصّصيّة',
            'primary_standard' => 'ISO 9001:2015',
            'activated_at' => '2026-01-05',
            'consultant' => [self::CONSULTANT, 'hisham@qms.test'],

            'management_systems' => [
                'QMS' => [
                    'ISO 9001:2015',
                    'نظام إدارة الجودة (ISO 9001:2015)',
                    'يغطّي سلامة المرضى، ورضا المستفيدين، وضبط الجودة المخبريّ، ومكافحة العدوى المرتبطة بالرعاية.',
                ],
                'OHS' => [
                    'ISO 45001:2018',
                    'نظام السلامة والصحّة المهنيّة (ISO 45001:2018)',
                    'يغطّي سلامة الكوادر الصحّيّة: وخزات الإبر، والتعرّض للسوائل، والإصابات المهنيّة وأيّام الفقد.',
                ],
            ],

            'departments' => [
                'NUR' => ['التمريض وسلامة المرضى', 64],
                'LAB' => ['المختبر والأشعّة', 18],
                'IPC' => ['مكافحة العدوى', 6],
                'FAC' => ['الخدمات والصيانة الطبّيّة', 14],
            ],

            'users' => [
                'admin' => ['د. منى الشريف', 'mona@amal.test', 'admin', ['NUR', 'LAB', 'IPC', 'FAC']],
                'quality' => ['د. طلال الغامدي', 'talal@amal.test', 'manager', ['NUR', 'LAB']],
                'ipc' => ['أ. عبير المالكي', 'abeer@amal.test', 'manager', ['IPC', 'FAC']],
                'auditor' => ['أ. وليد الجهني', 'waleed@amal.test', 'auditor', ['NUR', 'LAB', 'IPC', 'FAC']],
                'nurse' => ['أ. جواهر الرشيد', 'jawaher@amal.test', 'contributor', ['NUR', 'IPC']],
                'lab' => ['أ. ماجد البقمي', 'majed@amal.test', 'contributor', ['LAB', 'FAC']],
            ],

            'managers' => ['NUR' => 'quality', 'LAB' => 'quality', 'IPC' => 'ipc', 'FAC' => 'ipc'],

            'processes' => [
                'P1' => ['سلامة المرضى وتجربة المستفيد', 'QMS', 'NUR'],
                'P2' => ['ضبط الجودة المخبريّ', 'QMS', 'LAB'],
                'P3' => ['مكافحة العدوى المرتبطة بالرعاية', 'QMS', 'IPC'],
                'P4' => ['سلامة الكوادر الصحّيّة', 'OHS', 'FAC'],
            ],

            'activities' => [
                'A1.1' => ['سجلّ حوادث سلامة المرضى', 'P1'],
                'A1.2' => ['قياس رضا المرضى', 'P1'],
                'A2.1' => ['ضبط الجودة الداخليّ لأجهزة المختبر', 'P2'],
                'A3.1' => ['مراقبة معدّلات العدوى المرتبطة بالرعاية', 'P3'],
                'A3.2' => ['مراقبة الالتزام بنظافة اليدين', 'P3'],
                'A4.1' => ['سجلّ إصابات الكوادر ووخزات الإبر', 'P4'],
            ],

            'fields' => [
                'A1.1' => [
                    ['إجماليّ الحوادث المُبلَّغ عنها', 'total_incidents', 'number', true, true, true, ['min' => 0, 'max' => 1000]],
                    ['الحوادث المسبِّبة لضرر', 'harmful_incidents', 'number', true, true, true, ['min' => 0, 'max' => 1000]],
                    ['المُبلَّغ عنها خلال 24 ساعة', 'reported_within_24h', 'number', true, true, true, ['min' => 0, 'max' => 1000]],
                    ['النوع الأكثر تكرارًا', 'top_type', 'dropdown', true, true, true, ['allowed_values' => ['خطأ دوائيّ', 'سقوط مريض', 'خطأ تعريف مريض', 'تأخّر استجابة']]],
                    ['تقرير التحليل الشهريّ', 'incident_report', 'file', false, false, false, []],
                ],
                'A1.2' => [
                    ['الاستبانات المُرسَلة', 'surveys_sent', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['الاستبانات المُستَلمة', 'surveys_returned', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['مؤشّر الرضا (%)', 'satisfaction_score', 'percentage', true, true, true, []],
                    ['الشكاوى المُسجَّلة', 'complaints_received', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                ],
                'A2.1' => [
                    ['الجهاز', 'analyzer', 'dropdown', true, true, true, ['allowed_values' => self::ANALYZERS]],
                    ['عدد تشغيلات ضبط الجودة', 'qc_runs', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['التشغيلات خارج المدى', 'qc_out_of_range', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['هل تمّت المعايرة الموثّقة؟', 'calibration_done', 'boolean', true, true, true, []],
                    ['مخطّط ضبط الجودة', 'qc_chart', 'file', false, false, false, []],
                ],
                'A3.1' => [
                    ['أيّام المرضى', 'patient_days', 'number', true, true, true, ['min' => 1, 'max' => 100000]],
                    ['حالات العدوى المرتبطة بالرعاية', 'hai_cases', 'number', true, true, true, ['min' => 0, 'max' => 1000]],
                    ['تجرثم الدم المرتبط بالقسطرة', 'clabsi_cases', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['الالتهاب الرئويّ المرتبط بالتنفّس', 'vap_cases', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                ],
                'A3.2' => [
                    ['القسم', 'unit_name', 'dropdown', true, true, true, ['allowed_values' => self::UNITS]],
                    ['لحظات الملاحظة', 'observations', 'number', true, true, true, ['min' => 1, 'max' => 5000]],
                    ['اللحظات الملتزمة', 'compliant_moments', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                ],
                'A4.1' => [
                    ['نوع الإصابة الأكثر تكرارًا', 'injury_type', 'dropdown', true, true, true, ['allowed_values' => ['وخز إبرة', 'تعرّض لسوائل', 'إجهاد عضليّ', 'انزلاق أو سقوط']]],
                    ['عدد الإصابات', 'injuries_count', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['أيّام العمل المفقودة', 'lost_days', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['هل اكتمل بروتوكول ما بعد التعرّض؟', 'post_exposure_done', 'boolean', true, true, true, []],
                ],
            ],

            'calculated' => [
                ['A1.1', 'نسبة الحوادث دون ضرر', 'harm_free_rate', '((total_incidents - harmful_incidents) / total_incidents) * 100', 'percentage'],
                ['A1.1', 'الإبلاغ خلال 24 ساعة', 'reporting_timeliness', '(reported_within_24h / total_incidents) * 100', 'percentage'],
                ['A1.2', 'معدّل الاستجابة للاستبانة', 'response_rate', '(surveys_returned / surveys_sent) * 100', 'percentage'],
                ['A2.1', 'معدّل نجاح ضبط الجودة', 'qc_pass_rate', '((qc_runs - qc_out_of_range) / qc_runs) * 100', 'percentage'],
                ['A3.1', 'معدّل العدوى لكلّ 1000 يوم مريض', 'hai_rate_per_1000', '(hai_cases / patient_days) * 1000', 'number'],
                ['A3.2', 'الالتزام بنظافة اليدين', 'hand_hygiene_rate', '(compliant_moments / observations) * 100', 'percentage'],
                ['A4.1', 'التكلفة التقديريّة لأيّام الفقد', 'lost_day_cost', 'lost_days * 340', 'currency'],
            ],

            'records' => [
                // Reporting inside 24h slides from 89% to 60% while volume rises.
                'A1.1' => [
                    ['2026-01-31', 'nurse', ['total_incidents' => 24, 'harmful_incidents' => 3, 'reported_within_24h' => 21, 'top_type' => 'خطأ دوائيّ']],
                    ['2026-02-28', 'nurse', ['total_incidents' => 19, 'harmful_incidents' => 2, 'reported_within_24h' => 17, 'top_type' => 'سقوط مريض']],
                    ['2026-03-31', 'nurse', ['total_incidents' => 26, 'harmful_incidents' => 4, 'reported_within_24h' => 20, 'top_type' => 'خطأ دوائيّ']],
                    ['2026-04-30', 'nurse', ['total_incidents' => 31, 'harmful_incidents' => 5, 'reported_within_24h' => 22, 'top_type' => 'سقوط مريض']],
                    ['2026-05-31', 'nurse', ['total_incidents' => 28, 'harmful_incidents' => 3, 'reported_within_24h' => 19, 'top_type' => 'خطأ دوائيّ']],
                    ['2026-06-30', 'nurse', ['total_incidents' => 35, 'harmful_incidents' => 6, 'reported_within_24h' => 21, 'top_type' => 'تأخّر استجابة'], ['incident_report' => 'تقرير تحليل حوادث سلامة المرضى — يونيو 2026']],
                    ['2026-07-31', 'nurse', ['total_incidents' => 27, 'harmful_incidents' => 3, 'reported_within_24h' => 20, 'top_type' => 'سقوط مريض']],
                    ['2026-08-25', 'nurse', ['total_incidents' => 22, 'harmful_incidents' => 2, 'reported_within_24h' => 18, 'top_type' => 'خطأ دوائيّ']],
                ],
                'A1.2' => [
                    ['2026-01-31', 'nurse', ['surveys_sent' => 400, 'surveys_returned' => 268, 'satisfaction_score' => 91.4, 'complaints_received' => 7]],
                    ['2026-03-31', 'nurse', ['surveys_sent' => 420, 'surveys_returned' => 281, 'satisfaction_score' => 90.2, 'complaints_received' => 9]],
                    ['2026-04-30', 'nurse', ['surveys_sent' => 430, 'surveys_returned' => 262, 'satisfaction_score' => 87.6, 'complaints_received' => 14]],
                    ['2026-06-30', 'nurse', ['surveys_sent' => 440, 'surveys_returned' => 244, 'satisfaction_score' => 84.1, 'complaints_received' => 19]],
                    ['2026-07-31', 'nurse', ['surveys_sent' => 440, 'surveys_returned' => 279, 'satisfaction_score' => 88.3, 'complaints_received' => 11]],
                    ['2026-08-25', 'nurse', ['surveys_sent' => 450, 'surveys_returned' => 302, 'satisfaction_score' => 91.0, 'complaints_received' => 8]],
                ],
                // Two months of chemistry-analyser runs without a documented calibration.
                'A2.1' => [
                    ['2026-01-20', 'lab', ['analyzer' => 'محلّل الكيمياء الحيويّة', 'qc_runs' => 620, 'qc_out_of_range' => 9, 'calibration_done' => true], ['qc_chart' => 'مخطّط ضبط الجودة — الكيمياء الحيويّة يناير 2026']],
                    ['2026-02-17', 'lab', ['analyzer' => 'محلّل الدم الكامل', 'qc_runs' => 580, 'qc_out_of_range' => 7, 'calibration_done' => true], ['qc_chart' => 'مخطّط ضبط الجودة — الدم الكامل فبراير 2026']],
                    ['2026-03-17', 'lab', ['analyzer' => 'محلّل الكيمياء الحيويّة', 'qc_runs' => 640, 'qc_out_of_range' => 22, 'calibration_done' => false], ['qc_chart' => 'مخطّط ضبط الجودة — الكيمياء الحيويّة مارس 2026']],
                    ['2026-04-21', 'lab', ['analyzer' => 'محلّل الكيمياء الحيويّة', 'qc_runs' => 610, 'qc_out_of_range' => 31, 'calibration_done' => false], ['qc_chart' => 'مخطّط ضبط الجودة — الكيمياء الحيويّة أبريل 2026']],
                    ['2026-05-19', 'lab', ['analyzer' => 'جهاز الهرمونات', 'qc_runs' => 300, 'qc_out_of_range' => 6, 'calibration_done' => true], ['qc_chart' => 'مخطّط ضبط الجودة — جهاز الهرمونات مايو 2026']],
                    ['2026-06-16', 'lab', ['analyzer' => 'محلّل الكيمياء الحيويّة', 'qc_runs' => 630, 'qc_out_of_range' => 11, 'calibration_done' => true], ['qc_chart' => 'مخطّط ضبط الجودة — الكيمياء الحيويّة يونيو 2026']],
                    ['2026-07-21', 'lab', ['analyzer' => 'محلّل الدم الكامل', 'qc_runs' => 600, 'qc_out_of_range' => 8, 'calibration_done' => true], ['qc_chart' => 'مخطّط ضبط الجودة — الدم الكامل يوليو 2026']],
                    ['2026-08-18', 'lab', ['analyzer' => 'محلّل الكيمياء الحيويّة', 'qc_runs' => 650, 'qc_out_of_range' => 7, 'calibration_done' => true], ['qc_chart' => 'مخطّط ضبط الجودة — الكيمياء الحيويّة أغسطس 2026']],
                ],
                // HAI rate: 2.14 → 4.93 per 1000 patient-days between January and June.
                'A3.1' => [
                    ['2026-01-31', 'nurse', ['patient_days' => 4200, 'hai_cases' => 9, 'clabsi_cases' => 2, 'vap_cases' => 3]],
                    ['2026-02-28', 'nurse', ['patient_days' => 3900, 'hai_cases' => 8, 'clabsi_cases' => 2, 'vap_cases' => 2]],
                    ['2026-03-31', 'nurse', ['patient_days' => 4350, 'hai_cases' => 11, 'clabsi_cases' => 3, 'vap_cases' => 3]],
                    ['2026-04-30', 'nurse', ['patient_days' => 4180, 'hai_cases' => 14, 'clabsi_cases' => 4, 'vap_cases' => 4]],
                    ['2026-05-31', 'nurse', ['patient_days' => 4400, 'hai_cases' => 19, 'clabsi_cases' => 6, 'vap_cases' => 5]],
                    ['2026-06-30', 'nurse', ['patient_days' => 4260, 'hai_cases' => 21, 'clabsi_cases' => 7, 'vap_cases' => 6]],
                    ['2026-07-31', 'nurse', ['patient_days' => 4380, 'hai_cases' => 15, 'clabsi_cases' => 4, 'vap_cases' => 4]],
                    ['2026-08-25', 'nurse', ['patient_days' => 3800, 'hai_cases' => 10, 'clabsi_cases' => 2, 'vap_cases' => 3]],
                ],
                // The ICU's hand-hygiene compliance bottoms out at 69.6% in the same month.
                'A3.2' => [
                    ['2026-01-26', 'nurse', ['unit_name' => 'العناية المركّزة', 'observations' => 220, 'compliant_moments' => 186]],
                    ['2026-02-23', 'nurse', ['unit_name' => 'الباطنة', 'observations' => 200, 'compliant_moments' => 176]],
                    ['2026-03-23', 'nurse', ['unit_name' => 'العناية المركّزة', 'observations' => 230, 'compliant_moments' => 178]],
                    ['2026-04-27', 'nurse', ['unit_name' => 'العناية المركّزة', 'observations' => 240, 'compliant_moments' => 172]],
                    ['2026-05-25', 'nurse', ['unit_name' => 'الجراحة', 'observations' => 210, 'compliant_moments' => 180]],
                    ['2026-06-22', 'nurse', ['unit_name' => 'العناية المركّزة', 'observations' => 250, 'compliant_moments' => 174]],
                    ['2026-07-27', 'nurse', ['unit_name' => 'العناية المركّزة', 'observations' => 260, 'compliant_moments' => 216]],
                    ['2026-08-24', 'nurse', ['unit_name' => 'العناية المركّزة', 'observations' => 260, 'compliant_moments' => 231]],
                ],
                // Needlestick injuries climb after the new resident cohort arrives in April.
                'A4.1' => [
                    ['2026-01-31', 'lab', ['injury_type' => 'إجهاد عضليّ', 'injuries_count' => 3, 'lost_days' => 2, 'post_exposure_done' => true]],
                    ['2026-02-28', 'lab', ['injury_type' => 'انزلاق أو سقوط', 'injuries_count' => 2, 'lost_days' => 1, 'post_exposure_done' => true]],
                    ['2026-03-31', 'lab', ['injury_type' => 'وخز إبرة', 'injuries_count' => 4, 'lost_days' => 0, 'post_exposure_done' => true]],
                    ['2026-04-30', 'lab', ['injury_type' => 'وخز إبرة', 'injuries_count' => 7, 'lost_days' => 2, 'post_exposure_done' => true]],
                    ['2026-05-31', 'lab', ['injury_type' => 'وخز إبرة', 'injuries_count' => 9, 'lost_days' => 3, 'post_exposure_done' => false]],
                    ['2026-06-30', 'lab', ['injury_type' => 'وخز إبرة', 'injuries_count' => 8, 'lost_days' => 1, 'post_exposure_done' => true]],
                    ['2026-07-31', 'lab', ['injury_type' => 'تعرّض لسوائل', 'injuries_count' => 4, 'lost_days' => 0, 'post_exposure_done' => true]],
                    ['2026-08-25', 'lab', ['injury_type' => 'إجهاد عضليّ', 'injuries_count' => 3, 'lost_days' => 1, 'post_exposure_done' => true]],
                ],
            ],

            'schedules' => [
                ['A1.1', 'monthly', '2026-09-03', 3],
                ['A1.2', 'quarterly', '2026-09-30', 7],
                ['A2.1', 'monthly', '2026-09-18', 4],
                ['A3.1', 'monthly', '2026-09-05', 3],
                ['A3.2', 'weekly', '2026-08-31', 1],
                ['A4.1', 'monthly', '2026-09-04', 3],
            ],

            'widgets' => [
                'hai_trend' => ['معدّل العدوى لكلّ 1000 يوم مريض', 'line', 'avg', 'monthly', 'chart-4', [['c', 'A3.1', 'hai_rate_per_1000']]],
                'hygiene_trend' => ['الالتزام بنظافة اليدين شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A3.2', 'hand_hygiene_rate']]],
                'hygiene_kpi' => ['متوسّط الالتزام بنظافة اليدين', 'kpi', 'avg', 'all_time', null, [['c', 'A3.2', 'hand_hygiene_rate']]],
                'harm_free_kpi' => ['متوسّط الحوادث دون ضرر', 'kpi', 'avg', 'all_time', null, [['c', 'A1.1', 'harm_free_rate']]],
                'reporting_trend' => ['الإبلاغ خلال 24 ساعة شهريًّا', 'line', 'avg', 'monthly', 'chart-3', [['c', 'A1.1', 'reporting_timeliness']]],
                'incident_mix' => ['توزيع أنواع حوادث سلامة المرضى', 'pie', null, 'all_time', null, [['f', 'A1.1', 'top_type']]],
                'satisfaction_trend' => ['مؤشّر رضا المرضى', 'line', 'avg', 'monthly', null, [['f', 'A1.2', 'satisfaction_score']]],
                'qc_kpi' => ['متوسّط نجاح ضبط الجودة المخبريّ', 'kpi', 'avg', 'all_time', null, [['c', 'A2.1', 'qc_pass_rate']]],
                'injury_bars' => ['إصابات الكوادر شهريًّا', 'bar', 'sum', 'monthly', 'chart-6', [['f', 'A4.1', 'injuries_count']]],
                // A Table over a file field lists every upload as a download link (widget evidence,
                // Feature B) — a multi-source table would collapse to one row per period instead.
                'qc_table' => ['مخطّطات ضبط الجودة المرفقة', 'table', null, 'all_time', null, [['f', 'A2.1', 'qc_chart']]],
            ],

            'dashboards' => [
                'home' => [
                    ['hygiene_kpi', 0, 0, 4, 4],
                    ['harm_free_kpi', 4, 0, 4, 4],
                    ['qc_kpi', 8, 0, 4, 4],
                    ['hai_trend', 0, 4, 7, 4],
                    ['incident_mix', 7, 4, 5, 4],
                    ['satisfaction_trend', 0, 8, 12, 4],
                ],
                'company' => [
                    ['hai_trend', 0, 0, 7, 4],
                    ['hygiene_kpi', 7, 0, 5, 4],
                    ['hygiene_trend', 0, 4, 6, 4],
                    ['reporting_trend', 6, 4, 6, 4],
                    ['qc_kpi', 0, 8, 5, 4],
                    ['incident_mix', 5, 8, 7, 4],
                    ['injury_bars', 0, 12, 6, 4],
                    ['satisfaction_trend', 6, 12, 6, 4],
                    ['qc_table', 0, 16, 12, 4],
                ],
            ],

            'findings' => [
                'F1' => [
                    'title' => 'ارتفاع معدّل العدوى المرتبطة بالرعاية في العناية المركّزة',
                    'severity' => 'major',
                    'ms' => 'QMS',
                    'department' => 'IPC',
                    'owner' => 'ipc',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.5.1',
                    'description' => 'ارتفع معدّل العدوى المرتبطة بالرعاية من 2.14 لكلّ 1000 يوم مريض في يناير إلى 4.93 في يونيو (+130%)، وتركّزت الزيادة في تجرثم الدم المرتبط بالقسطرة (2 ← 7 حالات). في الفترة نفسها كان الالتزام بنظافة اليدين في العناية المركّزة الأدنى في المستشفى (69.6% في يونيو مقابل عتبة معتمدة 85%).',
                    'raised_days_ago' => 41,
                    'capa' => [
                        'root_cause' => '1) لماذا ارتفع معدّل العدوى؟ لتضاعف حالات تجرثم الدم المرتبط بالقسطرة. 2) لماذا تضاعفت؟ لأنّ حزمة تركيب القسطرة المركزيّة لم تُطبَّق كاملة في 11 حالة من 19. 3) لماذا لم تُطبَّق؟ لأنّ قائمة التحقّق ورقيّة وتُملأ بعد الإجراء لا أثناءه. 4) لماذا بعد الإجراء؟ لأنّ الوردية الليليّة تعمل بكادر أقلّ بمُمرّض واحد. 5) لماذا لم يُرصَد ذلك مبكّرًا؟ لأنّ مراجعة الحزمة شهريّة بينما التركيبات يوميّة. — السبب الجذريّ: عدم تطبيق حزمة القسطرة المركزيّة كاملةً في الوردية الليليّة، مع قائمة تحقّق لاحقة للإجراء ومراجعة شهريّة لا تكشف الانحراف في وقته.',
                        'action_plan' => '(1) تفعيل قائمة تحقّق إلكترونيّة إلزاميّة أثناء تركيب القسطرة المركزيّة. (2) تعزيز الوردية الليليّة بمُمرّض إضافيّ في العناية المركّزة. (3) رفع مراقبة نظافة اليدين في العناية المركّزة من شهريّة إلى أسبوعيّة بعتبة 85%. (4) إعادة تدريب 24 من كوادر العناية المركّزة على الحزمة. (5) مراجعة أسبوعيّة لحالات تجرثم الدم مع مدير مكافحة العدوى.',
                        'owner' => 'ipc',
                        'target_days' => 28,
                    ],
                    'comments' => [
                        ['consultant', self::CONSULTANT, 'المؤشّران متزامنان تمامًا: كلّ شهر ينخفض فيه الالتزام بنظافة اليدين في العناية المركّزة يرتفع فيه معدّل العدوى. أوصي بعرضهما على لوحة واحدة أمام لجنة مكافحة العدوى — الرسم وحده سيختصر نقاشًا طويلًا.'],
                        ['org', 'ipc', 'فُعِّلت قائمة التحقّق الإلكترونيّة في 12 أغسطس وارتفع الالتزام إلى 88.8%. بانتظار بيانات سبتمبر لتأكيد استقرار معدّل العدوى قبل طلب الإغلاق.'],
                    ],
                ],
                'F2' => [
                    'title' => 'تكرار وخزات الإبر بين الأطبّاء المقيمين الجدد',
                    'severity' => 'minor',
                    'ms' => 'OHS',
                    'department' => 'FAC',
                    'owner' => 'ipc',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.1.2',
                    'description' => 'ارتفعت وخزات الإبر من 4 حالات في مارس إلى 9 في مايو بعد التحاق دفعة الأطبّاء المقيمين في أبريل، ولم يكتمل بروتوكول ما بعد التعرّض في شهر مايو. أيّام العمل المفقودة بلغت 6 أيّام خلال الربع الثاني.',
                    'raised_days_ago' => 26,
                    'capa' => [
                        'root_cause' => 'تدريب الالتحاق للمقيمين الجدد لا يتضمّن جلسة عمليّة على التخلّص الآمن من الأدوات الحادّة، والحاويات الآمنة في ثلاث غرف كانت ممتلئة فوق خطّ الامتلاء.',
                        'action_plan' => 'إضافة جلسة عمليّة إلزاميّة إلى تدريب الالتحاق · استبدال حاويات الأدوات الحادّة وجدولة تفريغها مرّتين يوميًّا · تفعيل الإبر ذاتيّة الأمان في العناية المركّزة والطوارئ · تذكير آليّ ببروتوكول ما بعد التعرّض خلال ساعتين من أيّ بلاغ.',
                        'owner' => 'ipc',
                        'target_days' => 20,
                    ],
                    'resolve' => 'implemented',
                    'evidence' => 'سجلّ تدريب الالتحاق المحدَّث وتقرير استبدال حاويات الأدوات الحادّة',
                ],
                'F3' => [
                    'title' => 'مخالفة معلوماتيّة — تراجع الإبلاغ عن حوادث سلامة المرضى خلال 24 ساعة',
                    'severity' => 'info',
                    'ms' => 'QMS',
                    'department' => 'NUR',
                    'owner' => 'quality',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '9.1.3',
                    'description' => 'تراجعت نسبة الإبلاغ خلال 24 ساعة من 89.5% في فبراير إلى 60.0% في يونيو. لا يوجد أثر ضرر مباشر مرتبط بالتأخّر، لكنّ التأخّر يُضعف قيمة التحليل الشهريّ ويستوجب ضبطًا قبل المراجعة الخارجيّة.',
                    'raised_days_ago' => 8,
                ],
                'F4' => [
                    'title' => 'تشغيل محلّل الكيمياء الحيويّة دون معايرة موثّقة',
                    'severity' => 'minor',
                    'ms' => 'QMS',
                    'department' => 'LAB',
                    'owner' => 'quality',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '7.1.5',
                    'description' => 'عمل محلّل الكيمياء الحيويّة في مارس وأبريل 2026 دون معايرة موثّقة، وارتفعت تشغيلات ضبط الجودة خارج المدى من 9 في يناير إلى 31 في أبريل (معدّل نجاح 94.9%، الأدنى في السنة). أُعيد فحص 46 عيّنة متأثّرة.',
                    'raised_days_ago' => 64,
                    'capa' => [
                        'root_cause' => 'جدول معايرة الأجهزة يُدار في ملفّ جداول خارج النظام، ولا ينبّه أحدًا عند استحقاق المعايرة؛ اكتُشف الفارق فقط في المراجعة الداخليّة للربع الثاني.',
                        'action_plan' => 'نقل جدول معايرة الأجهزة الثلاثة إلى جدولة الأنشطة داخل المنصّة بتذكير 7 أيّام · جعل حقل «المعايرة الموثّقة» إلزاميًّا في نموذج A2.1 · إعادة فحص العيّنات المتأثّرة وتوثيق النتائج · مراجعة شهريّة لمعدّل نجاح ضبط الجودة بعتبة 97%.',
                        'owner' => 'quality',
                        'target_days' => 40,
                    ],
                    'resolve' => 'closed',
                    'evidence' => 'شهادات معايرة الأجهزة الثلاثة وسجلّ إعادة فحص العيّنات',
                    'comments' => [
                        ['org', 'quality', 'اكتملت المعايرة وأُعيد فحص 46 عيّنة دون فروق ذات دلالة. معدّل نجاح ضبط الجودة عاد إلى 98.9% في أغسطس.'],
                    ],
                ],
            ],

            'notes' => [
                [
                    'QMS',
                    'اعرض نظافة اليدين ومعدّل العدوى كمؤشّرين مقترنين، لا تقريرين منفصلين',
                    '«بياناتكم تحمل ارتباطًا واضحًا: في الأشهر التي انخفض فيها التزام العناية المركّزة بنظافة اليدين (77.4% مارس، 71.7% أبريل، 69.6% يونيو) ارتفع معدّل العدوى تباعًا (2.53 ← 3.35 ← 4.93). أوصي بثلاثة إجراءات: عرض المؤشّرين على لوحة واحدة أمام لجنة مكافحة العدوى، واعتماد عتبة 85% للالتزام كحدّ يفتح مخالفة تلقائيًّا، ورفع المراقبة في العناية المركّزة إلى أسبوعيّة بشكل دائم لا مؤقّت. المؤشّران hand_hygiene_rate وhai_rate_per_1000 جاهزان لديكم بالفعل.»',
                    self::CONSULTANT,
                    'acknowledged',
                    'admin',
                ],
                [
                    'OHS',
                    'وخزات الإبر مؤشّر التحاق لا مؤشّر سلوك',
                    '«ارتفاع الوخزات من 4 إلى 9 يبدأ في الشهر التالي مباشرةً لالتحاق دفعة المقيمين، ثمّ يهبط بعد التدريب — وهذا نمط التحاق متكرّر سيعود مع كلّ دفعة جديدة. أوصي بجعل الجلسة العمليّة شرطًا لإصدار بطاقة الدخول للمقيم الجديد، لا بندًا في تدريب الالتحاق. وألفت النظر إلى أنّ بروتوكول ما بعد التعرّض لم يكتمل في مايو — وهذا بحدّ ذاته عدم مطابقة مستقلّة للبند 8.2 تستحقّ إجراءها الخاصّ.»',
                    self::CONSULTANT,
                    'open',
                    null,
                ],
            ],
        ];
    }
}
