<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Blueprints;

use Database\Seeders\Demo\ClientBlueprint;

/**
 * شركة روافد للصناعات البلاستيكية — an extrusion plant making PE pressure pipes and fittings.
 *
 * The story the data tells: quality holds through Q1, a July batch fails its pressure test badly
 * (18.6 against a required 25 N/mm²), and the trail leads back to a raw-material supplier whose
 * index slid from 75.9% to 65.6% between quarters while two of its lots were rejected — yet it
 * stayed on the approved list. In parallel the environmental system shows water consumption
 * climbing four months straight. Four findings, three of them connected.
 */
final class RawafidPlasticsBlueprint implements ClientBlueprint
{
    private const SUPPLIERS = ['بتروكيم الشرقية', 'مصنع الجزيرة للبوليمرات', 'الخليج لتوريد الخامات'];

    private const INSPECTORS = ['فيصل العتيبي', 'نورة القحطاني'];

    private const CONSULTANT = 'م. طارق الحربي';

    public function definition(): array
    {
        return [
            'slug' => 'rawafid',
            'name' => 'شركة روافد للصناعات البلاستيكية',
            'sector' => 'تصنيع الأنابيب والوصلات البلاستيكية',
            'primary_standard' => 'ISO 9001:2015',
            'activated_at' => '2026-01-08',
            'consultant' => [self::CONSULTANT, 'tariq@qms.test'],

            'management_systems' => [
                'QMS' => [
                    'ISO 9001:2015',
                    'نظام إدارة الجودة (ISO 9001:2015)',
                    'يغطّي ضبط جودة الأنابيب والوصلات، ومراقبة خطوط البثق، واعتماد مورّدي الخامات.',
                ],
                'EMS' => [
                    'ISO 14001:2015',
                    'نظام الإدارة البيئيّة (ISO 14001:2015)',
                    'يغطّي استهلاك الطاقة والمياه، وإدارة النفايات الصناعيّة، ومعدّلات إعادة التدوير.',
                ],
            ],

            'departments' => [
                'QA' => ['ضبط الجودة والمختبر', 6],
                'PRD' => ['الإنتاج والتشغيل', 9],
                'SCM' => ['سلسلة الإمداد والمشتريات', 4],
                'ENV' => ['البيئة والاستدامة', 3],
            ],

            'users' => [
                'admin' => ['فهد الدوسري', 'fahad@rawafid.test', 'admin', ['QA', 'PRD', 'SCM', 'ENV']],
                'quality' => ['مها الزهراني', 'maha@rawafid.test', 'manager', ['QA', 'PRD']],
                'supply' => ['عبدالرحمن الشمري', 'abdulrahman@rawafid.test', 'manager', ['SCM', 'ENV']],
                'auditor' => ['فيصل العتيبي', 'faisal@rawafid.test', 'auditor', ['QA', 'PRD', 'SCM', 'ENV']],
                'lab' => ['نورة القحطاني', 'noura@rawafid.test', 'contributor', ['QA', 'PRD']],
                'store' => ['بدر الحربي', 'badr@rawafid.test', 'contributor', ['SCM', 'ENV']],
            ],

            'managers' => ['QA' => 'quality', 'PRD' => 'quality', 'SCM' => 'supply', 'ENV' => 'supply'],

            'processes' => [
                'P1' => ['ضبط جودة المنتج النهائيّ', 'QMS', 'QA'],
                'P2' => ['مراقبة خطوط البثق', 'QMS', 'PRD'],
                'P3' => ['اعتماد المورّدين واستلام الخامات', 'QMS', 'SCM'],
                'P4' => ['إدارة الأداء البيئيّ', 'EMS', 'ENV'],
            ],

            'activities' => [
                'A1.1' => ['اختبار مقاومة ضغط الأنابيب', 'P1'],
                'A1.2' => ['فحص أبعاد الوصلات', 'P1'],
                'A2.1' => ['تقرير كفاءة خطّ البثق', 'P2'],
                'A3.1' => ['استلام دفعات حبيبات البولي إيثيلين', 'P3'],
                'A3.2' => ['تقييم أداء المورّد الربعيّ', 'P3'],
                'A4.1' => ['رصد استهلاك الطاقة والنفايات', 'P4'],
            ],

            'fields' => [
                'A1.1' => [
                    ['رقم الأنبوب المرجعيّ', 'pipe_ref', 'text', true, true, true, []],
                    ['تاريخ الاختبار', 'test_date', 'date', true, false, true, []],
                    ['ضغط الانهيار المقاس (بار)', 'pressure_actual', 'number', true, true, true, ['min' => 0, 'max' => 60]],
                    ['ضغط التشغيل المطلوب (بار)', 'pressure_required', 'number', true, true, true, ['min' => 0, 'max' => 60]],
                    ['النتيجة', 'test_result', 'dropdown', true, true, true, ['allowed_values' => ['مطابق', 'غير مطابق']]],
                    ['شهادة المختبر', 'lab_certificate', 'file', false, false, false, []],
                ],
                'A1.2' => [
                    ['رقم دفعة الوصلات', 'joint_ref', 'text', true, true, true, []],
                    ['عدد العيّنات المفحوصة', 'sampled_units', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['عدد العيّنات خارج السماحيّة', 'out_of_tolerance', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['الفاحص', 'inspector', 'dropdown', true, false, true, ['allowed_values' => self::INSPECTORS]],
                    ['صورة القياس', 'fitting_photo', 'file', false, false, false, []],
                ],
                'A2.1' => [
                    ['خطّ الإنتاج', 'line_id', 'dropdown', true, true, true, ['allowed_values' => ['خطّ البثق 1', 'خطّ البثق 2', 'خطّ البثق 3']]],
                    ['الإنتاج المخطّط (كجم)', 'planned_output', 'number', true, true, true, ['min' => 0, 'max' => 200000]],
                    ['الإنتاج الفعليّ (كجم)', 'actual_output', 'number', true, true, true, ['min' => 0, 'max' => 200000]],
                    ['دقائق التوقّف', 'downtime_minutes', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['الفاقد (كجم)', 'scrap_kg', 'number', true, true, true, ['min' => 0, 'max' => 20000]],
                ],
                'A3.1' => [
                    ['رقم الدفعة', 'lot_no', 'text', true, true, true, []],
                    ['المورّد', 'supplier', 'dropdown', true, true, true, ['allowed_values' => self::SUPPLIERS]],
                    ['الكميّة المستلمة (طن)', 'qty_received', 'number', true, true, true, ['min' => 0, 'max' => 200]],
                    ['الكميّة المطابقة (طن)', 'qty_conforming', 'number', true, true, true, ['min' => 0, 'max' => 200]],
                    ['قرار الاستلام', 'receipt_decision', 'dropdown', true, true, true, ['allowed_values' => ['قبول', 'رفض']]],
                    ['شهادة المنشأ', 'mill_cert', 'file', false, false, false, []],
                ],
                'A3.2' => [
                    ['المورّد', 'supplier', 'dropdown', true, true, true, ['allowed_values' => self::SUPPLIERS]],
                    ['تقييم الجودة (0-100)', 'score_quality', 'number', true, true, true, ['min' => 0, 'max' => 100]],
                    ['تقييم الالتزام بالتسليم (0-100)', 'score_delivery', 'number', true, true, true, ['min' => 0, 'max' => 100]],
                    ['تقييم التنافسيّة السعريّة (0-100)', 'score_price', 'number', true, true, true, ['min' => 0, 'max' => 100]],
                    ['مورّد معتمد؟', 'is_approved', 'boolean', false, true, true, []],
                ],
                'A4.1' => [
                    ['استهلاك الكهرباء (ك.و.س)', 'energy_kwh', 'number', true, true, true, ['min' => 0, 'max' => 900000]],
                    ['استهلاك المياه (م³)', 'water_m3', 'number', true, true, true, ['min' => 0, 'max' => 50000]],
                    ['النفايات الصناعيّة (كجم)', 'waste_kg', 'number', true, true, true, ['min' => 0, 'max' => 200000]],
                    ['المُعاد تدويره (كجم)', 'recycled_kg', 'number', true, true, true, ['min' => 0, 'max' => 200000]],
                    ['عدد الحوادث البيئيّة', 'env_incidents', 'number', true, true, true, ['min' => 0, 'max' => 50]],
                ],
            ],

            'calculated' => [
                ['A1.1', 'نسبة تحقيق ضغط التشغيل', 'pressure_ratio', '(pressure_actual / pressure_required) * 100', 'percentage'],
                ['A1.1', 'حالة القبول الفنّيّ', 'acceptance_flag', 'IF(pressure_actual >= pressure_required, 1, 0)', 'number'],
                ['A1.2', 'مردود المطابقة الأبعاديّة', 'dimensional_yield', '((sampled_units - out_of_tolerance) / sampled_units) * 100', 'percentage'],
                ['A2.1', 'كفاءة خطّ البثق', 'line_efficiency', '(actual_output / planned_output) * 100', 'percentage'],
                ['A2.1', 'التكلفة التقديريّة للفاقد', 'scrap_cost', 'scrap_kg * 6.4', 'currency'],
                ['A3.1', 'نسبة مطابقة الدفعة', 'lot_conformity', '(qty_conforming / qty_received) * 100', 'percentage'],
                ['A3.2', 'مؤشّر أداء المورّد', 'supplier_index', '(score_quality * 0.5) + (score_delivery * 0.3) + (score_price * 0.2)', 'percentage'],
                ['A4.1', 'نسبة إعادة التدوير', 'recycling_rate', '(recycled_kg / waste_kg) * 100', 'percentage'],
            ],

            'records' => [
                // Eight monthly pressure tests. July is the failure that raises the major finding.
                'A1.1' => [
                    ['2026-01-14', 'lab', ['pipe_ref' => 'PE-2026-0102', 'test_date' => '2026-01-14', 'pressure_actual' => 26.4, 'pressure_required' => 25, 'test_result' => 'مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0102']],
                    ['2026-02-11', 'lab', ['pipe_ref' => 'PE-2026-0207', 'test_date' => '2026-02-11', 'pressure_actual' => 25.9, 'pressure_required' => 25, 'test_result' => 'مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0207']],
                    ['2026-03-12', 'lab', ['pipe_ref' => 'PE-2026-0311', 'test_date' => '2026-03-12', 'pressure_actual' => 27.1, 'pressure_required' => 25, 'test_result' => 'مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0311']],
                    ['2026-04-15', 'lab', ['pipe_ref' => 'PE-2026-0418', 'test_date' => '2026-04-15', 'pressure_actual' => 24.1, 'pressure_required' => 25, 'test_result' => 'غير مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0418']],
                    ['2026-05-13', 'lab', ['pipe_ref' => 'PE-2026-0509', 'test_date' => '2026-05-13', 'pressure_actual' => 25.4, 'pressure_required' => 25, 'test_result' => 'مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0509']],
                    ['2026-06-10', 'lab', ['pipe_ref' => 'PE-2026-0614', 'test_date' => '2026-06-10', 'pressure_actual' => 26.2, 'pressure_required' => 25, 'test_result' => 'مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0614']],
                    ['2026-07-08', 'lab', ['pipe_ref' => 'PE-2026-0703', 'test_date' => '2026-07-08', 'pressure_actual' => 18.6, 'pressure_required' => 25, 'test_result' => 'غير مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0703']],
                    ['2026-08-12', 'lab', ['pipe_ref' => 'PE-2026-0811', 'test_date' => '2026-08-12', 'pressure_actual' => 26.9, 'pressure_required' => 25, 'test_result' => 'مطابق'], ['lab_certificate' => 'تقرير مختبر خارجيّ — الدفعة PE-2026-0811']],
                ],
                'A1.2' => [
                    ['2026-02-05', 'auditor', ['joint_ref' => 'FT-2026-014', 'sampled_units' => 120, 'out_of_tolerance' => 3, 'inspector' => 'فيصل العتيبي']],
                    ['2026-03-06', 'auditor', ['joint_ref' => 'FT-2026-021', 'sampled_units' => 150, 'out_of_tolerance' => 4, 'inspector' => 'فيصل العتيبي']],
                    ['2026-04-09', 'lab', ['joint_ref' => 'FT-2026-030', 'sampled_units' => 140, 'out_of_tolerance' => 11, 'inspector' => 'نورة القحطاني']],
                    ['2026-05-07', 'auditor', ['joint_ref' => 'FT-2026-041', 'sampled_units' => 160, 'out_of_tolerance' => 9, 'inspector' => 'فيصل العتيبي']],
                    ['2026-06-11', 'lab', ['joint_ref' => 'FT-2026-052', 'sampled_units' => 150, 'out_of_tolerance' => 5, 'inspector' => 'نورة القحطاني']],
                    ['2026-08-06', 'auditor', ['joint_ref' => 'FT-2026-068', 'sampled_units' => 180, 'out_of_tolerance' => 3, 'inspector' => 'فيصل العتيبي']],
                ],
                // Line 2 struggles through Q2; line 3 is commissioned in July and settles in August.
                'A2.1' => [
                    ['2026-01-20', 'lab', ['line_id' => 'خطّ البثق 1', 'planned_output' => 42000, 'actual_output' => 39800, 'downtime_minutes' => 210, 'scrap_kg' => 640]],
                    ['2026-02-18', 'lab', ['line_id' => 'خطّ البثق 1', 'planned_output' => 42000, 'actual_output' => 40600, 'downtime_minutes' => 165, 'scrap_kg' => 590]],
                    ['2026-03-17', 'lab', ['line_id' => 'خطّ البثق 2', 'planned_output' => 38000, 'actual_output' => 35100, 'downtime_minutes' => 320, 'scrap_kg' => 880]],
                    ['2026-04-21', 'lab', ['line_id' => 'خطّ البثق 2', 'planned_output' => 38000, 'actual_output' => 31400, 'downtime_minutes' => 610, 'scrap_kg' => 1240]],
                    ['2026-05-19', 'lab', ['line_id' => 'خطّ البثق 2', 'planned_output' => 38000, 'actual_output' => 33900, 'downtime_minutes' => 430, 'scrap_kg' => 970]],
                    ['2026-06-16', 'lab', ['line_id' => 'خطّ البثق 1', 'planned_output' => 42000, 'actual_output' => 40100, 'downtime_minutes' => 190, 'scrap_kg' => 610]],
                    ['2026-07-21', 'lab', ['line_id' => 'خطّ البثق 3', 'planned_output' => 45000, 'actual_output' => 38200, 'downtime_minutes' => 520, 'scrap_kg' => 1310]],
                    ['2026-08-18', 'lab', ['line_id' => 'خطّ البثق 3', 'planned_output' => 45000, 'actual_output' => 42600, 'downtime_minutes' => 240, 'scrap_kg' => 720]],
                ],
                // Two rejected lots, both from the same supplier — the thread the consultant pulls.
                'A3.1' => [
                    ['2026-01-09', 'store', ['lot_no' => 'LOT-2601', 'supplier' => 'بتروكيم الشرقية', 'qty_received' => 48, 'qty_conforming' => 48, 'receipt_decision' => 'قبول']],
                    ['2026-02-06', 'store', ['lot_no' => 'LOT-2602', 'supplier' => 'مصنع الجزيرة للبوليمرات', 'qty_received' => 36, 'qty_conforming' => 36, 'receipt_decision' => 'قبول']],
                    ['2026-03-05', 'store', ['lot_no' => 'LOT-2603', 'supplier' => 'بتروكيم الشرقية', 'qty_received' => 42, 'qty_conforming' => 39, 'receipt_decision' => 'قبول']],
                    ['2026-04-08', 'store', ['lot_no' => 'LOT-2604', 'supplier' => 'بتروكيم الشرقية', 'qty_received' => 40, 'qty_conforming' => 31, 'receipt_decision' => 'رفض'], ['mill_cert' => 'شهادة منشأ — الدفعة LOT-2604']],
                    ['2026-05-11', 'store', ['lot_no' => 'LOT-2605', 'supplier' => 'الخليج لتوريد الخامات', 'qty_received' => 30, 'qty_conforming' => 30, 'receipt_decision' => 'قبول']],
                    ['2026-06-09', 'store', ['lot_no' => 'LOT-2606', 'supplier' => 'مصنع الجزيرة للبوليمرات', 'qty_received' => 44, 'qty_conforming' => 43, 'receipt_decision' => 'قبول']],
                    ['2026-07-07', 'store', ['lot_no' => 'LOT-2607', 'supplier' => 'بتروكيم الشرقية', 'qty_received' => 38, 'qty_conforming' => 29, 'receipt_decision' => 'رفض'], ['mill_cert' => 'شهادة منشأ — الدفعة LOT-2607']],
                    ['2026-08-10', 'store', ['lot_no' => 'LOT-2608', 'supplier' => 'الخليج لتوريد الخامات', 'qty_received' => 46, 'qty_conforming' => 46, 'receipt_decision' => 'قبول']],
                ],
                // Q1 vs Q2: بتروكيم falls 75.9% → 65.6% and still sits on the approved list.
                'A3.2' => [
                    ['2026-03-28', 'supply', ['supplier' => 'بتروكيم الشرقية', 'score_quality' => 74, 'score_delivery' => 71, 'score_price' => 88, 'is_approved' => true]],
                    ['2026-03-28', 'supply', ['supplier' => 'مصنع الجزيرة للبوليمرات', 'score_quality' => 91, 'score_delivery' => 88, 'score_price' => 79, 'is_approved' => true]],
                    ['2026-03-28', 'supply', ['supplier' => 'الخليج لتوريد الخامات', 'score_quality' => 86, 'score_delivery' => 92, 'score_price' => 74, 'is_approved' => true]],
                    ['2026-06-27', 'supply', ['supplier' => 'بتروكيم الشرقية', 'score_quality' => 62, 'score_delivery' => 58, 'score_price' => 86, 'is_approved' => true]],
                    ['2026-06-27', 'supply', ['supplier' => 'مصنع الجزيرة للبوليمرات', 'score_quality' => 93, 'score_delivery' => 90, 'score_price' => 78, 'is_approved' => true]],
                    ['2026-06-27', 'supply', ['supplier' => 'الخليج لتوريد الخامات', 'score_quality' => 89, 'score_delivery' => 91, 'score_price' => 75, 'is_approved' => true]],
                ],
                // Water climbs four months running — the environmental finding.
                'A4.1' => [
                    ['2026-01-31', 'store', ['energy_kwh' => 268000, 'water_m3' => 3100, 'waste_kg' => 9200, 'recycled_kg' => 5600, 'env_incidents' => 0]],
                    ['2026-02-28', 'store', ['energy_kwh' => 259000, 'water_m3' => 3050, 'waste_kg' => 8800, 'recycled_kg' => 5500, 'env_incidents' => 0]],
                    ['2026-03-31', 'store', ['energy_kwh' => 274000, 'water_m3' => 3320, 'waste_kg' => 9600, 'recycled_kg' => 5900, 'env_incidents' => 1]],
                    ['2026-04-30', 'store', ['energy_kwh' => 288000, 'water_m3' => 4180, 'waste_kg' => 11200, 'recycled_kg' => 6100, 'env_incidents' => 0]],
                    ['2026-05-31', 'store', ['energy_kwh' => 281000, 'water_m3' => 4460, 'waste_kg' => 10800, 'recycled_kg' => 6400, 'env_incidents' => 1]],
                    ['2026-06-30', 'store', ['energy_kwh' => 296000, 'water_m3' => 4890, 'waste_kg' => 11600, 'recycled_kg' => 7000, 'env_incidents' => 0]],
                    ['2026-07-31', 'store', ['energy_kwh' => 302000, 'water_m3' => 5120, 'waste_kg' => 12100, 'recycled_kg' => 7900, 'env_incidents' => 0]],
                    ['2026-08-25', 'store', ['energy_kwh' => 285000, 'water_m3' => 4230, 'waste_kg' => 10400, 'recycled_kg' => 7300, 'env_incidents' => 0]],
                ],
            ],

            'schedules' => [
                ['A1.1', 'monthly', '2026-09-10', 3],
                ['A1.2', 'monthly', '2026-09-05', 3],
                ['A2.1', 'weekly', '2026-09-01', 1],
                ['A3.1', 'monthly', '2026-09-08', 5],
                ['A3.2', 'quarterly', '2026-09-28', 7],
                ['A4.1', 'monthly', '2026-09-30', 5],
            ],

            'widgets' => [
                'pressure_kpi' => ['متوسّط نسبة تحقيق ضغط التشغيل', 'kpi', 'avg', 'all_time', null, [['c', 'A1.1', 'pressure_ratio']]],
                'pressure_trend' => ['نسبة تحقيق ضغط التشغيل شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A1.1', 'pressure_ratio']]],
                'pressure_mix' => ['توزيع نتيجة اختبار الضغط', 'pie', null, 'all_time', 'chart-6', [['f', 'A1.1', 'test_result']]],
                'dimension_kpi' => ['متوسّط المردود الأبعاديّ', 'kpi', 'avg', 'all_time', null, [['c', 'A1.2', 'dimensional_yield']]],
                'line_trend' => ['كفاءة خطوط البثق شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A2.1', 'line_efficiency']]],
                'scrap_bars' => ['الفاقد الشهريّ (كجم)', 'bar', 'sum', 'monthly', 'chart-4', [['f', 'A2.1', 'scrap_kg']]],
                'lot_kpi' => ['متوسّط مطابقة دفعات الخامات', 'kpi', 'avg', 'all_time', null, [['c', 'A3.1', 'lot_conformity']]],
                'receipt_mix' => ['توزيع قرارات استلام الخامات', 'bar', null, 'all_time', null, [['f', 'A3.1', 'receipt_decision']]],
                // A Table over a file field lists every upload as a download link (widget evidence,
                // Feature B) — a multi-source table would collapse to one row per period instead.
                'certificate_table' => ['شهادات اختبار الضغط المرفقة', 'table', null, 'all_time', null, [['f', 'A1.1', 'lab_certificate']]],
                'supplier_index_trend' => ['مؤشّر أداء المورّدين ربعيًّا', 'line', 'avg', 'quarterly', null, [['c', 'A3.2', 'supplier_index']]],
                'recycling_trend' => ['نسبة إعادة التدوير شهريًّا', 'line', 'avg', 'monthly', 'chart-3', [['c', 'A4.1', 'recycling_rate']]],
            ],

            'dashboards' => [
                'home' => [
                    ['pressure_kpi', 0, 0, 4, 4],
                    ['dimension_kpi', 4, 0, 4, 4],
                    ['lot_kpi', 8, 0, 4, 4],
                    ['line_trend', 0, 4, 8, 4],
                    ['pressure_mix', 8, 4, 4, 4],
                    ['recycling_trend', 0, 8, 12, 4],
                ],
                'company' => [
                    ['pressure_trend', 0, 0, 7, 4],
                    ['pressure_kpi', 7, 0, 5, 4],
                    ['line_trend', 0, 4, 6, 4],
                    ['scrap_bars', 6, 4, 6, 4],
                    ['receipt_mix', 0, 8, 5, 4],
                    ['supplier_index_trend', 5, 8, 7, 4],
                    ['recycling_trend', 0, 12, 6, 4],
                    ['lot_kpi', 6, 12, 6, 4],
                    ['certificate_table', 0, 16, 12, 4],
                ],
            ],

            'findings' => [
                'F1' => [
                    'title' => 'عدم مطابقة مقاومة الضغط للدفعة PE-2026-0703',
                    'severity' => 'major',
                    'ms' => 'QMS',
                    'department' => 'QA',
                    'owner' => 'quality',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.5.1',
                    'description' => 'سجّل اختبار 2026-07-08 ضغط انهيار 18.6 بار مقابل ضغط تشغيل مطلوب 25 بار — أي نسبة تحقيق 74.4% فقط، وهي أدنى قراءة منذ بدء التسجيل. الدفعة صُرِفت لمشروع شبكة مياه، وتمّ سحبها من الموقع.',
                    'raised_days_ago' => 46,
                    'capa' => [
                        'root_cause' => '1) لماذا انخفض ضغط الانهيار؟ لأنّ سمك الجدار كان أقلّ من التصميم في ثلاث عيّنات. 2) لماذا قلّ السمك؟ لأنّ معايرة رأس البثق لم تُعد بعد تغيير الخامة. 3) لماذا لم تُعد المعايرة؟ لأنّ إجراء تغيير الخامة لا ينصّ على إعادة المعايرة. 4) لماذا لا ينصّ؟ لأنّ الإجراء كُتب لخامة واحدة معتمدة. 5) لماذا تغيّرت الخامة؟ لأنّ دفعة المورّد المعتمد رُفِضت ولم يكن هناك بديل مؤهَّل. — السبب الجذريّ: إجراء تغيير الخامة لا يُلزِم بإعادة معايرة رأس البثق، مع غياب مورّد بديل مؤهَّل مسبقًا.',
                        'action_plan' => '(1) سحب الدفعة PE-2026-0703 من الموقع وعزلها. (2) إعادة اختبار ثلاث دفعات سابقة لدى مختبر خارجيّ معتمد. (3) إضافة «إعادة معايرة رأس البثق» كخطوة إلزاميّة في نموذج A2.1 عند أيّ تغيير خامة. (4) تحديث تعليمات العمل WI-PRD-04 وتدريب مشغّلي الخطوط الثلاثة. (5) تأهيل مورّد بديل واحد على الأقلّ قبل نهاية الربع.',
                        'owner' => 'quality',
                        'target_days' => 21,
                    ],
                    'comments' => [
                        ['consultant', self::CONSULTANT, 'أوصي بربط هذه المخالفة بمخالفة المشتريات المفتوحة — كلاهما يعود إلى البند 8.4. إغلاق واحدة دون الأخرى سيُعيد المشكلة خلال ربع واحد.'],
                        ['org', 'quality', 'تمّ سحب الدفعة وعزلها فعليًّا، وأُرسِلت ثلاث عيّنات للمختبر الخارجيّ. بانتظار نتيجة إعادة الاختبار قبل تحديث تعليمات العمل.'],
                    ],
                ],
                'F2' => [
                    'title' => 'ارتفاع استهلاك المياه فوق الحدّ التشغيليّ المعتمد',
                    'severity' => 'minor',
                    'ms' => 'EMS',
                    'department' => 'ENV',
                    'owner' => 'supply',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.1',
                    'description' => 'ارتفع استهلاك المياه أربعة أشهر متتالية من 3,320 م³ في مارس إلى 5,120 م³ في يوليو (+54%) دون زيادة مقابلة في الإنتاج، متجاوزًا الحدّ التشغيليّ المعتمد البالغ 4,000 م³ شهريًّا.',
                    'raised_days_ago' => 20,
                    'capa' => [
                        'root_cause' => 'تسريب في دائرة تبريد خطّ البثق 2 لم يُرصَد لغياب عدّاد فرعيّ على الدائرة؛ القراءة الإجماليّة وحدها لا تكشف موضع الفقد.',
                        'action_plan' => 'تركيب عدّادات فرعيّة على دوائر التبريد الثلاث · إصلاح تسريب الدائرة 2 · إدراج قراءة أسبوعيّة للعدّادات الفرعيّة في نموذج A4.1 · وضع عتبة إنذار عند 4,000 م³ شهريًّا.',
                        'owner' => 'supply',
                        'target_days' => 14,
                    ],
                    'resolve' => 'implemented',
                    'evidence' => 'تقرير إصلاح تسريب دائرة التبريد وتركيب العدّادات الفرعيّة',
                ],
                'F3' => [
                    'title' => 'مخالفة معلوماتيّة — تعليمات عمل غير محدَّثة على خطّ البثق 3',
                    'severity' => 'info',
                    'ms' => 'QMS',
                    'department' => 'PRD',
                    'owner' => 'quality',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '7.5.3',
                    'description' => 'خطّ البثق 3 دخل الخدمة في يوليو 2026 وما زال يعمل بنسخة تعليمات العمل الخاصّة بالخطّ 2. لا أثر مباشر على الجودة حتّى الآن، لكنّه فارق توثيقيّ يستوجب الضبط قبل المراجعة الخارجيّة.',
                    'raised_days_ago' => 12,
                ],
                'F4' => [
                    'title' => 'استمرار اعتماد مورّد خام دون خطّة تحسين موثّقة',
                    'severity' => 'major',
                    'ms' => 'QMS',
                    'department' => 'SCM',
                    'owner' => 'supply',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.4.1',
                    'description' => 'هبط مؤشّر أداء «بتروكيم الشرقية» من 75.9% في الربع الأوّل إلى 65.6% في الربع الثاني، ورُفِضت دفعتان من دفعاته (LOT-2604 وLOT-2607)، ومع ذلك ظلّ ضمن قائمة المورّدين المعتمدين دون خطّة تحسين موثّقة ولا مراجعة اعتماد.',
                    'raised_days_ago' => 55,
                    'capa' => [
                        'root_cause' => 'لا توجد عتبة رقميّة مُلزِمة تربط مؤشّر أداء المورّد بحالة الاعتماد؛ مراجعة الاعتماد كانت تقديريّة وسنويّة، فلم يلتقط النظام هبوطًا داخل السنة.',
                        'action_plan' => 'اعتماد عتبة 70% كحدّ أدنى للاستمرار في القائمة · إشعار المورّد خطّيًّا بخطّة تحسين مدّتها 90 يومًا · تعليق الاعتماد فورًا حتّى إثبات التحسّن · تأهيل مورّد بديل · جعل مراجعة الاعتماد ربعيّة لا سنويّة.',
                        'owner' => 'supply',
                        'target_days' => 30,
                    ],
                    'resolve' => 'closed',
                    'evidence' => 'محضر تعليق اعتماد المورّد وخطّة التحسين المعتمدة',
                    'comments' => [
                        ['org', 'supply', 'عُلِّق اعتماد المورّد وأُبلِغ خطّيًّا، وجرى تأهيل «الخليج لتوريد الخامات» كبديل. تُراجَع حالته في التقييم الربعيّ القادم.'],
                    ],
                ],
            ],

            'notes' => [
                [
                    'QMS',
                    'اربط عتبة اعتماد المورّد بمؤشّر الأداء بدل المراجعة التقديريّة',
                    '«ثلاث إشارات متتابعة تعود إلى البند 8.4 نفسه: رفض الدفعتين LOT-2604 وLOT-2607، وهبوط مؤشّر «بتروكيم الشرقية» من 75.9% إلى 65.6%، ثمّ فشل اختبار الضغط للدفعة PE-2026-0703 بعد تغيير الخامة اضطرارًا. أوصي بعتبتين قابلتين للقياس مباشرةً من حقولكم المحسوبة: supplier_index ≥ 70% كشرط للبقاء في قائمة الاعتماد، وpressure_ratio ≥ 95% لكلّ دفعة شهريًّا. كلاهما موجود لديكم بالفعل ولا يحتاج حقولًا جديدة — يحتاج قرارًا يربط الرقم بالإجراء.»',
                    self::CONSULTANT,
                    'acknowledged',
                    'admin',
                ],
                [
                    'EMS',
                    'المياه مؤشّر تشغيليّ مبكّر، لا بند تكلفة شهريّ',
                    '«ارتفاع المياه من 3,320 م³ إلى 5,120 م³ خلال أربعة أشهر لم يقابله ارتفاع في الإنتاج — أي أنّ الفقد تشغيليّ لا طلبيّ. القراءة الإجماليّة وحدها لن تكشف الموضع أبدًا؛ العدّادات الفرعيّة هي الفارق بين اكتشاف التسريب في أسبوع أو في أربعة أشهر. أوصي أيضًا بإضافة استهلاك المياه لكلّ طنّ منتج كحقل محسوب — سيصبح المؤشّر مقارنًا عبر الأشهر بدل أن يكون رقمًا مطلقًا.»',
                    self::CONSULTANT,
                    'open',
                    null,
                ],
            ],
        ];
    }
}
