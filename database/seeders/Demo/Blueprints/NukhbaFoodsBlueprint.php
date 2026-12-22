<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Blueprints;

use Database\Seeders\Demo\ClientBlueprint;

/**
 * شركة نخبة الغذاء للصناعات الغذائيّة — a dairy and juice plant running ISO 22000 over ISO 9001.
 *
 * The story: a hot summer pushes cold-room 2 out of tolerance, hygiene swab failures rise on the
 * line that took a new shift, and in July the pasteurizer runs at 68.4 °C against a required 72 °C
 * — which shows up two weeks later as the only out-of-spec microbiological result of the year.
 * A CCP deviation, its downstream consequence, and the paperwork gap that let both through.
 */
final class NukhbaFoodsBlueprint implements ClientBlueprint
{
    private const LINES = ['خطّ التعبئة 1', 'خطّ التعبئة 2'];

    private const SWAB_AREAS = ['خطّ التعبئة 1', 'خطّ التعبئة 2', 'غرفة البسترة', 'مستودع المواد الخام'];

    private const CONSULTANT = 'د. سلمى العنزي';

    public function definition(): array
    {
        return [
            'slug' => 'nukhba',
            'name' => 'شركة نخبة الغذاء للصناعات الغذائيّة',
            'sector' => 'تصنيع منتجات الألبان والعصائر',
            'primary_standard' => 'ISO 22000:2018',
            'activated_at' => '2026-01-12',
            'consultant' => [self::CONSULTANT, 'salma@qms.test'],

            'management_systems' => [
                'FSMS' => [
                    'ISO 22000:2018',
                    'نظام إدارة سلامة الغذاء (ISO 22000:2018)',
                    'يغطّي نقاط التحكّم الحرجة، وسلسلة التبريد، وبرامج النظافة والتعقيم، وصلاحيّة المياه والمواد المُلامسة.',
                ],
                'QMS' => [
                    'ISO 9001:2015',
                    'نظام إدارة الجودة (ISO 9001:2015)',
                    'يغطّي فحص المنتج النهائيّ، وأوزان العبوات وإحكام الإغلاق، ومطابقة المواصفة الميكروبيولوجيّة.',
                ],
            ],

            'departments' => [
                'PRD' => ['الإنتاج والتعبئة', 12],
                'QC' => ['مراقبة الجودة والمختبر', 5],
                'HYG' => ['سلامة الغذاء والنظافة', 4],
                'WHS' => ['المستودعات وسلسلة التبريد', 6],
            ],

            'users' => [
                'admin' => ['ياسر العمودي', 'yasser@nukhba.test', 'admin', ['PRD', 'QC', 'HYG', 'WHS']],
                'quality' => ['ريم الفهد', 'reem@nukhba.test', 'manager', ['QC', 'PRD']],
                'safety' => ['خالد الناصر', 'khaled@nukhba.test', 'manager', ['HYG', 'WHS']],
                'auditor' => ['لمياء السبيعي', 'lamia@nukhba.test', 'auditor', ['PRD', 'QC', 'HYG', 'WHS']],
                'lab' => ['أنس البلوي', 'anas@nukhba.test', 'contributor', ['QC', 'PRD']],
                'store' => ['هيا المطيري', 'haya@nukhba.test', 'contributor', ['WHS', 'HYG']],
            ],

            'managers' => ['PRD' => 'quality', 'QC' => 'quality', 'HYG' => 'safety', 'WHS' => 'safety'],

            'processes' => [
                'P1' => ['ضبط نقاط التحكّم الحرجة (HACCP)', 'FSMS', 'HYG'],
                'P2' => ['مراقبة سلسلة التبريد', 'FSMS', 'WHS'],
                'P3' => ['فحص المنتج النهائيّ', 'QMS', 'QC'],
                'P4' => ['برنامج النظافة والتعقيم', 'FSMS', 'PRD'],
            ],

            'activities' => [
                'A1.1' => ['سجلّ نقطة التحكّم الحرجة — البسترة', 'P1'],
                'A1.2' => ['فحص المياه والمواد المُلامسة', 'P1'],
                'A2.1' => ['رصد حرارة غرف التبريد', 'P2'],
                'A3.1' => ['التحليل الميكروبيولوجيّ للمنتج النهائيّ', 'P3'],
                'A3.2' => ['فحص أوزان العبوات وإحكام الإغلاق', 'P3'],
                'A4.1' => ['التحقّق من فاعليّة التعقيم (Swab Test)', 'P4'],
            ],

            'fields' => [
                'A1.1' => [
                    ['رمز التشغيلة', 'batch_code', 'text', true, true, true, []],
                    ['حرارة البسترة المقاسة (°م)', 'pasteur_temp', 'number', true, true, true, ['min' => 0, 'max' => 120]],
                    ['الحرارة المطلوبة (°م)', 'required_temp', 'number', true, true, true, ['min' => 0, 'max' => 120]],
                    ['زمن الاحتجاز (ثانية)', 'hold_seconds', 'number', true, true, true, ['min' => 0, 'max' => 600]],
                    ['حالة نقطة التحكّم', 'ccp_status', 'dropdown', true, true, true, ['allowed_values' => ['تحت السيطرة', 'انحراف']]],
                    ['شريط تسجيل الحرارة', 'chart_record', 'file', false, false, false, []],
                ],
                'A1.2' => [
                    ['نقطة أخذ العيّنة', 'sample_point', 'dropdown', true, true, true, ['allowed_values' => ['نقطة الإمداد الرئيسة', 'خطّ التعبئة 1', 'خطّ التعبئة 2', 'غرفة الغسيل']]],
                    ['الأس الهيدروجينيّ (pH)', 'ph_value', 'number', true, true, true, ['min' => 0, 'max' => 14]],
                    ['الكلور المتبقّي (جزء بالمليون)', 'chlorine_ppm', 'number', true, true, true, ['min' => 0, 'max' => 10]],
                    ['النتيجة', 'water_result', 'dropdown', true, true, true, ['allowed_values' => ['مطابق', 'غير مطابق']]],
                ],
                'A2.1' => [
                    ['الغرفة', 'cold_room', 'dropdown', true, true, true, ['allowed_values' => ['غرفة التبريد 1', 'غرفة التبريد 2', 'غرفة التجميد']]],
                    ['متوسّط الحرارة (°م)', 'avg_temp', 'number', true, true, true, ['min' => -30, 'max' => 15]],
                    ['أعلى حرارة مسجَّلة (°م)', 'max_temp', 'number', true, true, true, ['min' => -30, 'max' => 25]],
                    ['عدد القراءات', 'readings_count', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['عدد التجاوزات', 'excursions', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                ],
                'A3.1' => [
                    ['رمز العيّنة', 'sample_ref', 'text', true, true, true, []],
                    ['العدد الكلّيّ للمستعمرات (CFU/جم)', 'tpc_cfu', 'number', true, true, true, ['min' => 0, 'max' => 500000]],
                    ['القولونيّات (CFU/جم)', 'coliform_cfu', 'number', true, true, true, ['min' => 0, 'max' => 50000]],
                    ['حدّ المواصفة (CFU/جم)', 'spec_limit', 'number', true, true, true, ['min' => 1, 'max' => 500000]],
                    ['النتيجة', 'micro_result', 'dropdown', true, true, true, ['allowed_values' => ['مطابق', 'غير مطابق']]],
                    ['تقرير المختبر', 'lab_report', 'file', false, false, false, []],
                ],
                'A3.2' => [
                    ['خطّ التعبئة', 'line_id', 'dropdown', true, true, true, ['allowed_values' => self::LINES]],
                    ['عدد العبوات المفحوصة', 'sampled_packs', 'number', true, true, true, ['min' => 0, 'max' => 2000]],
                    ['عبوات ناقصة الوزن', 'underweight_packs', 'number', true, true, true, ['min' => 0, 'max' => 2000]],
                    ['عيوب إحكام الإغلاق', 'seal_defects', 'number', true, true, true, ['min' => 0, 'max' => 2000]],
                ],
                'A4.1' => [
                    ['منطقة المسح', 'swab_area', 'dropdown', true, true, true, ['allowed_values' => self::SWAB_AREAS]],
                    ['عدد المسحات', 'swabs_taken', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['المسحات الفاشلة', 'swabs_failed', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['هل لزمت إعادة الغسيل؟', 'rewash_required', 'boolean', false, true, true, []],
                ],
            ],

            'calculated' => [
                ['A1.1', 'التزام نقطة التحكّم الحرجة', 'ccp_compliance', 'IF(pasteur_temp >= required_temp, 100, 0)', 'percentage'],
                ['A1.1', 'هامش الأمان الحراريّ (°م)', 'temp_margin', 'pasteur_temp - required_temp', 'number'],
                ['A2.1', 'التزام سلسلة التبريد', 'cold_chain_compliance', '((readings_count - excursions) / readings_count) * 100', 'percentage'],
                ['A3.1', 'نسبة الاقتراب من حدّ المواصفة', 'micro_margin', '(tpc_cfu / spec_limit) * 100', 'percentage'],
                ['A3.2', 'مردود التعبئة السليمة', 'pack_yield', '((sampled_packs - underweight_packs - seal_defects) / sampled_packs) * 100', 'percentage'],
                ['A4.1', 'معدّل نجاح مسحات التعقيم', 'hygiene_pass_rate', '((swabs_taken - swabs_failed) / swabs_taken) * 100', 'percentage'],
                ['A4.1', 'تكلفة إعادة الغسيل التقديريّة', 'rewash_cost', 'swabs_failed * 120', 'currency'],
            ],

            'records' => [
                // The pasteurizer drifts in June and fails outright on 19 July at 68.4 °C.
                'A1.1' => [
                    ['2026-01-16', 'lab', ['batch_code' => 'PZ-2601', 'pasteur_temp' => 73.4, 'required_temp' => 72, 'hold_seconds' => 16, 'ccp_status' => 'تحت السيطرة'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2601']],
                    ['2026-02-13', 'lab', ['batch_code' => 'PZ-2602', 'pasteur_temp' => 73.1, 'required_temp' => 72, 'hold_seconds' => 16, 'ccp_status' => 'تحت السيطرة'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2602']],
                    ['2026-03-13', 'lab', ['batch_code' => 'PZ-2603', 'pasteur_temp' => 72.8, 'required_temp' => 72, 'hold_seconds' => 15, 'ccp_status' => 'تحت السيطرة'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2603']],
                    ['2026-04-17', 'lab', ['batch_code' => 'PZ-2604', 'pasteur_temp' => 73.6, 'required_temp' => 72, 'hold_seconds' => 17, 'ccp_status' => 'تحت السيطرة'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2604']],
                    ['2026-05-15', 'lab', ['batch_code' => 'PZ-2605', 'pasteur_temp' => 72.2, 'required_temp' => 72, 'hold_seconds' => 15, 'ccp_status' => 'تحت السيطرة'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2605']],
                    ['2026-06-12', 'lab', ['batch_code' => 'PZ-2606', 'pasteur_temp' => 71.1, 'required_temp' => 72, 'hold_seconds' => 13, 'ccp_status' => 'انحراف'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2606']],
                    ['2026-07-19', 'lab', ['batch_code' => 'PZ-2607', 'pasteur_temp' => 68.4, 'required_temp' => 72, 'hold_seconds' => 11, 'ccp_status' => 'انحراف'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2607']],
                    ['2026-08-14', 'lab', ['batch_code' => 'PZ-2608', 'pasteur_temp' => 73.2, 'required_temp' => 72, 'hold_seconds' => 16, 'ccp_status' => 'تحت السيطرة'], ['chart_record' => 'شريط تسجيل حرارة البسترة — التشغيلة PZ-2608']],
                ],
                'A1.2' => [
                    ['2026-02-10', 'store', ['sample_point' => 'نقطة الإمداد الرئيسة', 'ph_value' => 7.2, 'chlorine_ppm' => 0.6, 'water_result' => 'مطابق']],
                    ['2026-03-10', 'store', ['sample_point' => 'خطّ التعبئة 1', 'ph_value' => 7.1, 'chlorine_ppm' => 0.5, 'water_result' => 'مطابق']],
                    ['2026-04-14', 'store', ['sample_point' => 'خطّ التعبئة 2', 'ph_value' => 6.9, 'chlorine_ppm' => 0.3, 'water_result' => 'مطابق']],
                    ['2026-05-12', 'store', ['sample_point' => 'غرفة الغسيل', 'ph_value' => 7.4, 'chlorine_ppm' => 0.15, 'water_result' => 'غير مطابق']],
                    ['2026-06-16', 'store', ['sample_point' => 'نقطة الإمداد الرئيسة', 'ph_value' => 7.0, 'chlorine_ppm' => 0.5, 'water_result' => 'مطابق']],
                    ['2026-08-11', 'store', ['sample_point' => 'خطّ التعبئة 1', 'ph_value' => 7.2, 'chlorine_ppm' => 0.6, 'water_result' => 'مطابق']],
                ],
                // Cold room 2 degrades through the summer and peaks at 21 excursions in June.
                'A2.1' => [
                    ['2026-01-31', 'store', ['cold_room' => 'غرفة التبريد 1', 'avg_temp' => 3.2, 'max_temp' => 5.1, 'readings_count' => 720, 'excursions' => 2]],
                    ['2026-02-28', 'store', ['cold_room' => 'غرفة التبريد 1', 'avg_temp' => 3.1, 'max_temp' => 4.8, 'readings_count' => 672, 'excursions' => 1]],
                    ['2026-03-31', 'store', ['cold_room' => 'غرفة التبريد 2', 'avg_temp' => 3.6, 'max_temp' => 6.2, 'readings_count' => 720, 'excursions' => 4]],
                    ['2026-04-30', 'store', ['cold_room' => 'غرفة التبريد 2', 'avg_temp' => 3.9, 'max_temp' => 6.9, 'readings_count' => 696, 'excursions' => 7]],
                    ['2026-05-31', 'store', ['cold_room' => 'غرفة التبريد 2', 'avg_temp' => 4.4, 'max_temp' => 8.1, 'readings_count' => 720, 'excursions' => 12]],
                    ['2026-06-30', 'store', ['cold_room' => 'غرفة التبريد 2', 'avg_temp' => 5.2, 'max_temp' => 9.6, 'readings_count' => 696, 'excursions' => 21]],
                    ['2026-07-31', 'store', ['cold_room' => 'غرفة التبريد 2', 'avg_temp' => 4.1, 'max_temp' => 7.2, 'readings_count' => 720, 'excursions' => 9]],
                    ['2026-08-25', 'store', ['cold_room' => 'غرفة التبريد 1', 'avg_temp' => 3.3, 'max_temp' => 5.0, 'readings_count' => 600, 'excursions' => 2]],
                ],
                // The only out-of-spec result of the year lands two weeks after the CCP deviation.
                'A3.1' => [
                    ['2026-01-22', 'lab', ['sample_ref' => 'MB-2601', 'tpc_cfu' => 1800, 'coliform_cfu' => 0, 'spec_limit' => 10000, 'micro_result' => 'مطابق']],
                    ['2026-02-19', 'lab', ['sample_ref' => 'MB-2602', 'tpc_cfu' => 2100, 'coliform_cfu' => 0, 'spec_limit' => 10000, 'micro_result' => 'مطابق']],
                    ['2026-03-19', 'lab', ['sample_ref' => 'MB-2603', 'tpc_cfu' => 2400, 'coliform_cfu' => 0, 'spec_limit' => 10000, 'micro_result' => 'مطابق']],
                    ['2026-04-23', 'lab', ['sample_ref' => 'MB-2604', 'tpc_cfu' => 3100, 'coliform_cfu' => 0, 'spec_limit' => 10000, 'micro_result' => 'مطابق']],
                    ['2026-05-21', 'lab', ['sample_ref' => 'MB-2605', 'tpc_cfu' => 4200, 'coliform_cfu' => 1, 'spec_limit' => 10000, 'micro_result' => 'مطابق']],
                    ['2026-06-18', 'lab', ['sample_ref' => 'MB-2606', 'tpc_cfu' => 6800, 'coliform_cfu' => 3, 'spec_limit' => 10000, 'micro_result' => 'مطابق']],
                    ['2026-07-23', 'lab', ['sample_ref' => 'MB-2607', 'tpc_cfu' => 11400, 'coliform_cfu' => 12, 'spec_limit' => 10000, 'micro_result' => 'غير مطابق'], ['lab_report' => 'تقرير التحليل الميكروبيولوجيّ — العيّنة MB-2607']],
                    ['2026-08-20', 'lab', ['sample_ref' => 'MB-2608', 'tpc_cfu' => 3600, 'coliform_cfu' => 0, 'spec_limit' => 10000, 'micro_result' => 'مطابق']],
                ],
                'A3.2' => [
                    ['2026-02-24', 'lab', ['line_id' => 'خطّ التعبئة 1', 'sampled_packs' => 200, 'underweight_packs' => 4, 'seal_defects' => 2]],
                    ['2026-03-24', 'lab', ['line_id' => 'خطّ التعبئة 1', 'sampled_packs' => 200, 'underweight_packs' => 3, 'seal_defects' => 1]],
                    ['2026-04-28', 'lab', ['line_id' => 'خطّ التعبئة 2', 'sampled_packs' => 240, 'underweight_packs' => 9, 'seal_defects' => 6]],
                    ['2026-05-26', 'lab', ['line_id' => 'خطّ التعبئة 2', 'sampled_packs' => 240, 'underweight_packs' => 7, 'seal_defects' => 4]],
                    ['2026-06-23', 'lab', ['line_id' => 'خطّ التعبئة 1', 'sampled_packs' => 200, 'underweight_packs' => 3, 'seal_defects' => 2]],
                    ['2026-08-19', 'lab', ['line_id' => 'خطّ التعبئة 2', 'sampled_packs' => 260, 'underweight_packs' => 4, 'seal_defects' => 2]],
                ],
                // Swab failures spike on line 2 in Q2 — the new shift — then recover after retraining.
                'A4.1' => [
                    ['2026-01-27', 'store', ['swab_area' => 'خطّ التعبئة 1', 'swabs_taken' => 40, 'swabs_failed' => 1, 'rewash_required' => false]],
                    ['2026-02-24', 'store', ['swab_area' => 'غرفة البسترة', 'swabs_taken' => 40, 'swabs_failed' => 2, 'rewash_required' => false]],
                    ['2026-03-24', 'store', ['swab_area' => 'خطّ التعبئة 2', 'swabs_taken' => 40, 'swabs_failed' => 5, 'rewash_required' => true]],
                    ['2026-04-28', 'store', ['swab_area' => 'خطّ التعبئة 2', 'swabs_taken' => 40, 'swabs_failed' => 8, 'rewash_required' => true]],
                    ['2026-05-26', 'store', ['swab_area' => 'غرفة البسترة', 'swabs_taken' => 40, 'swabs_failed' => 7, 'rewash_required' => true]],
                    ['2026-06-23', 'store', ['swab_area' => 'خطّ التعبئة 1', 'swabs_taken' => 40, 'swabs_failed' => 3, 'rewash_required' => false]],
                    ['2026-07-28', 'store', ['swab_area' => 'خطّ التعبئة 2', 'swabs_taken' => 44, 'swabs_failed' => 2, 'rewash_required' => false]],
                    ['2026-08-24', 'store', ['swab_area' => 'غرفة البسترة', 'swabs_taken' => 44, 'swabs_failed' => 1, 'rewash_required' => false]],
                ],
            ],

            'schedules' => [
                ['A1.1', 'weekly', '2026-09-01', 1],
                ['A1.2', 'monthly', '2026-09-09', 3],
                ['A2.1', 'weekly', '2026-08-31', 1],
                ['A3.1', 'monthly', '2026-09-17', 4],
                ['A3.2', 'monthly', '2026-09-22', 3],
                ['A4.1', 'weekly', '2026-09-02', 1],
            ],

            'widgets' => [
                'ccp_kpi' => ['متوسّط الالتزام بنقطة التحكّم الحرجة', 'kpi', 'avg', 'all_time', null, [['c', 'A1.1', 'ccp_compliance']]],
                'pasteur_trend' => ['حرارة البسترة شهريًّا', 'line', 'avg', 'monthly', null, [['f', 'A1.1', 'pasteur_temp']]],
                'ccp_mix' => ['حالة نقطة التحكّم الحرجة', 'pie', null, 'all_time', 'chart-6', [['f', 'A1.1', 'ccp_status']]],
                'cold_trend' => ['التزام سلسلة التبريد شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A2.1', 'cold_chain_compliance']]],
                'excursion_bars' => ['تجاوزات الحرارة شهريًّا', 'bar', 'sum', 'monthly', 'chart-4', [['f', 'A2.1', 'excursions']]],
                'micro_trend' => ['الاقتراب من حدّ المواصفة شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A3.1', 'micro_margin']]],
                'micro_mix' => ['نتيجة التحليل الميكروبيولوجيّ', 'pie', null, 'all_time', null, [['f', 'A3.1', 'micro_result']]],
                'pack_kpi' => ['متوسّط مردود التعبئة', 'kpi', 'avg', 'all_time', null, [['c', 'A3.2', 'pack_yield']]],
                'hygiene_trend' => ['معدّل نجاح مسحات التعقيم شهريًّا', 'line', 'avg', 'monthly', 'chart-3', [['c', 'A4.1', 'hygiene_pass_rate']]],
                // A Table over a file field lists every upload as a download link (widget evidence,
                // Feature B) — a multi-source table would collapse to one row per period instead.
                'chart_table' => ['أشرطة تسجيل حرارة البسترة', 'table', null, 'all_time', null, [['f', 'A1.1', 'chart_record']]],
            ],

            'dashboards' => [
                'home' => [
                    ['ccp_kpi', 0, 0, 4, 4],
                    ['pack_kpi', 4, 0, 4, 4],
                    ['ccp_mix', 8, 0, 4, 4],
                    ['cold_trend', 0, 4, 7, 4],
                    ['micro_mix', 7, 4, 5, 4],
                    ['hygiene_trend', 0, 8, 12, 4],
                ],
                'company' => [
                    ['pasteur_trend', 0, 0, 7, 4],
                    ['ccp_kpi', 7, 0, 5, 4],
                    ['cold_trend', 0, 4, 6, 4],
                    ['excursion_bars', 6, 4, 6, 4],
                    ['micro_trend', 0, 8, 7, 4],
                    ['micro_mix', 7, 8, 5, 4],
                    ['hygiene_trend', 0, 12, 7, 4],
                    ['pack_kpi', 7, 12, 5, 4],
                    ['chart_table', 0, 16, 12, 4],
                ],
            ],

            'findings' => [
                'F1' => [
                    'title' => 'انحراف نقطة التحكّم الحرجة في البسترة — التشغيلة PZ-2607',
                    'severity' => 'major',
                    'ms' => 'FSMS',
                    'department' => 'HYG',
                    'owner' => 'safety',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.5.4',
                    'description' => 'سجّلت التشغيلة PZ-2607 بتاريخ 2026-07-19 حرارة بسترة 68.4 °م مقابل 72 °م مطلوبة، وزمن احتجاز 11 ثانية مقابل 15. الانحراف لم يُوقِف الخطّ ولم يُفتَح له إجراء في حينه، وظهر أثره في العيّنة MB-2607 بعدد كلّيّ للمستعمرات 11,400 CFU/جم فوق حدّ المواصفة 10,000.',
                    'raised_days_ago' => 38,
                    'capa' => [
                        'root_cause' => '1) لماذا انخفضت حرارة البسترة؟ لأنّ صمّام تحويل التدفّق لم يعمل عند هبوط الحرارة. 2) لماذا لم يعمل؟ لأنّ حسّاس الحرارة كان خارج المعايرة بـ 3.4 °م. 3) لماذا خرج عن المعايرة؟ لأنّ آخر معايرة تمّت قبل 14 شهرًا. 4) لماذا تأخّرت؟ لأنّ جدول المعايرة يُدار في ملفّ خارجيّ لا ينبّه أحدًا. 5) لماذا لم يُرصَد الانحراف يدويًّا؟ لأنّ سجلّ نقطة التحكّم يُراجَع أسبوعيًّا لا يوميًّا. — السبب الجذريّ: حسّاس حرارة خارج المعايرة، مع جدول معايرة غير مُدار داخل النظام ومراجعة أسبوعيّة لسجلّ حرجٍ يوميّ.',
                        'action_plan' => '(1) حجز وإتلاف التشغيلة PZ-2607 بالكامل وتوثيق الإتلاف. (2) معايرة حسّاسات الحرارة الثلاثة واختبار صمّام التحويل. (3) نقل جدول معايرة الأجهزة إلى جدولة الأنشطة داخل المنصّة بتذكير مسبق 7 أيّام. (4) رفع تكرار سجلّ A1.1 من أسبوعيّ إلى يوميّ. (5) إعادة تدريب مشغّلي البسترة الأربعة على إجراء الانحراف.',
                        'owner' => 'safety',
                        'target_days' => 25,
                    ],
                    'comments' => [
                        ['consultant', self::CONSULTANT, 'الانحراف بحدّ ذاته يحدث؛ ما يستدعي الانتباه أنّه مرّ أسبوعين دون فتح إجراء. أوصي أن يكون فتح المخالفة تلقائيًّا عند أيّ قيمة «انحراف» في حقل ccp_status، لا قرارًا بشريًّا.'],
                        ['org', 'safety', 'تمّ إتلاف التشغيلة وتوثيقه، ومعايرة الحسّاسات الثلاثة. بقي رفع تكرار السجلّ إلى يوميّ وإعادة التدريب.'],
                    ],
                ],
                'F2' => [
                    'title' => 'تجاوزات متكرّرة لحرارة غرفة التبريد 2',
                    'severity' => 'major',
                    'ms' => 'FSMS',
                    'department' => 'WHS',
                    'owner' => 'safety',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.9.2',
                    'description' => 'ارتفعت تجاوزات الحرارة في غرفة التبريد 2 من 4 تجاوزات في مارس إلى 21 في يونيو، وبلغ أعلى قياس 9.6 °م مقابل حدّ أعلى 6 °م. نسبة الالتزام هبطت إلى 97.0% وهي الأدنى منذ بدء التسجيل.',
                    'raised_days_ago' => 24,
                    'capa' => [
                        'root_cause' => 'وحدة التكثيف تعمل بسعة أقلّ من المطلوب في ذروة الصيف بعد إضافة رفّين للتخزين دون إعادة حساب الحمل الحراريّ للغرفة.',
                        'action_plan' => 'إعادة حساب الحمل الحراريّ للغرفة · صيانة وحدة التكثيف واستبدال المكثّف · تقليل كثافة التخزين إلى الحدّ المصمَّم · إنذار آليّ عند تجاوز 6 °م لأكثر من 15 دقيقة · مراجعة يوميّة لسجلّ A2.1 في أشهر الصيف.',
                        'owner' => 'safety',
                        'target_days' => 18,
                    ],
                    'resolve' => 'implemented',
                    'evidence' => 'تقرير صيانة وحدة التكثيف وإعادة حساب الحمل الحراريّ',
                ],
                'F3' => [
                    'title' => 'مخالفة معلوماتيّة — سجلّات تدريب HACCP للوردية الجديدة غير مكتملة',
                    'severity' => 'info',
                    'ms' => 'FSMS',
                    'department' => 'PRD',
                    'owner' => 'quality',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '7.2',
                    'description' => 'الوردية المسائيّة التي بدأت في مارس 2026 تضمّ 9 عاملين، وُثِّق تدريب 5 منهم فقط على خطّة HACCP. لا أثر مباشر على سلامة المنتج حتّى الآن، لكنّه فارق توثيقيّ سيُرصَد في المراجعة الخارجيّة.',
                    'raised_days_ago' => 10,
                ],
                'F4' => [
                    'title' => 'انخفاض معدّل نجاح مسحات التعقيم على خطّ التعبئة 2',
                    'severity' => 'minor',
                    'ms' => 'FSMS',
                    'department' => 'PRD',
                    'owner' => 'quality',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.2',
                    'description' => 'هبط معدّل نجاح مسحات التعقيم على خطّ التعبئة 2 من 92.5% في مارس إلى 80.0% في أبريل، ولزمت إعادة الغسيل في ثلاثة أشهر متتالية. الانخفاض يتزامن مع بدء الوردية المسائيّة الجديدة.',
                    'raised_days_ago' => 70,
                    'capa' => [
                        'root_cause' => 'إجراء التعقيم يحدّد التركيز والزمن لكنّه لا يحدّد ترتيب الخطوات ولا زمن الشطف بين المرحلتين؛ الوردية الجديدة طبّقت ترتيبًا مختلفًا أضعف فاعليّة المطهّر.',
                        'action_plan' => 'تحديث إجراء التعقيم SOP-HYG-02 بترتيب الخطوات وأزمنة الشطف · تدريب عمليّ لوردية المساء (9 عاملين) · رفع المسح من شهريّ إلى أسبوعيّ لثمانية أسابيع · لوحة تعليمات مصوّرة على الخطّ.',
                        'owner' => 'quality',
                        'target_days' => 45,
                    ],
                    'resolve' => 'closed',
                    'evidence' => 'إجراء التعقيم المحدَّث SOP-HYG-02 وسجلّ التدريب العمليّ',
                    'comments' => [
                        ['org', 'quality', 'ارتفع المعدّل إلى 95.5% في يوليو و97.7% في أغسطس بعد التدريب وتحديث الإجراء. تُغلق المخالفة بناءً على نتيجتين متتاليتين فوق العتبة.'],
                    ],
                ],
            ],

            'notes' => [
                [
                    'FSMS',
                    'اجعل فتح المخالفة عند انحراف نقطة التحكّم الحرجة آليًّا لا تقديريًّا',
                    '«المسار واضح ومُوثَّق بالكامل داخل بياناتكم: انحراف البسترة في 2026-07-19 (68.4 °م مقابل 72)، ثمّ العيّنة MB-2607 بعدها بأربعة أيّام عند 11,400 CFU/جم فوق حدّ 10,000. الفجوة ليست في القياس — القياس عمل بدقّة — بل في أنّ أسبوعين مرّا قبل فتح إجراء. أوصي بقاعدة صريحة: أيّ تسجيل بقيمة «انحراف» في ccp_status يفتح مخالفة كبرى في اليوم نفسه، وأن يُرفع تكرار السجلّ إلى يوميّ. المؤشّران ccp_compliance وmicro_margin موجودان لديكم ويكفيان للمراقبة دون أيّ حقل جديد.»',
                    self::CONSULTANT,
                    'acknowledged',
                    'admin',
                ],
                [
                    'QMS',
                    'الصيف حِمل معروف مسبقًا — عالِجه بخطّة موسميّة لا بردّ فعل',
                    '«تجاوزات غرفة التبريد 2 تتصاعد بانتظام من مارس إلى يونيو (4 ← 7 ← 12 ← 21)، وهو نمط موسميّ متوقَّع لا مفاجأة. أوصي بخطّة صيفيّة ثابتة تبدأ في مارس: صيانة وقائيّة لوحدات التكثيف، وتقليل كثافة التخزين، ورفع تكرار المراجعة إلى يوميّ بين مايو وسبتمبر. كما ألفت النظر إلى أنّ عيّنة المياه في غرفة الغسيل بتاريخ 2026-05-12 جاءت غير مطابقة (كلور متبقٍّ 0.15 جزء بالمليون) ولم يُفتَح لها إجراء — وهي بند مستقلّ يستحقّ الضبط.»',
                    self::CONSULTANT,
                    'open',
                    null,
                ],
            ],
        ];
    }
}
