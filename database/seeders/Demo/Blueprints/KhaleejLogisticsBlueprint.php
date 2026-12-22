<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Blueprints;

use Database\Seeders\Demo\ClientBlueprint;

/**
 * شركة الخليج للخدمات اللوجستيّة — a third-party logistics operator: fleet, warehousing, last mile.
 *
 * The story is one warehouse. Dammam's safety observations rise while PPE compliance falls to 68%,
 * a forklift incident in June costs 26 lost hours and is not reported inside 24 hours, goods-damage
 * peaks in the same month, inventory accuracy drops to 96.05%, and on-time delivery in the Eastern
 * region bottoms at 85.7% — with customer complaints tracking it one month behind.
 */
final class KhaleejLogisticsBlueprint implements ClientBlueprint
{
    private const WAREHOUSES = ['مستودع الرياض', 'مستودع الدمّام', 'مستودع جدة'];

    private const ZONES = ['الرياض', 'المنطقة الشرقيّة', 'جدة ومكّة', 'المنطقة الشماليّة'];

    private const CONSULTANT = 'م. نوف الشمري';

    public function definition(): array
    {
        return [
            'slug' => 'khaleej',
            'name' => 'شركة الخليج للخدمات اللوجستيّة',
            'sector' => 'النقل والتخزين والتوزيع',
            'primary_standard' => 'ISO 9001:2015',
            'activated_at' => '2026-01-15',
            'consultant' => [self::CONSULTANT, 'nouf@qms.test'],

            'management_systems' => [
                'QMS' => [
                    'ISO 9001:2015',
                    'نظام إدارة الجودة (ISO 9001:2015)',
                    'يغطّي أداء التسليم، ودقّة الجرد، وسلامة البضائع أثناء المناولة، ومعالجة شكاوى العملاء.',
                ],
                'OHS' => [
                    'ISO 45001:2018',
                    'نظام السلامة والصحّة المهنيّة (ISO 45001:2018)',
                    'يغطّي تفتيش مواقع المستودعات، وسلامة معدّات المناولة والأسطول، وسجلّ الحوادث وأشباه الحوادث.',
                ],
            ],

            'departments' => [
                'FLT' => ['النقل والأسطول', 48],
                'WHS' => ['المستودعات والمناولة', 37],
                'HSE' => ['السلامة والصحّة المهنيّة', 5],
                'CSR' => ['خدمة العملاء والتشغيل', 12],
            ],

            'users' => [
                'admin' => ['صالح الرشودي', 'saleh@khaleej.test', 'admin', ['FLT', 'WHS', 'HSE', 'CSR']],
                'ops' => ['نايف القرني', 'naif@khaleej.test', 'manager', ['FLT', 'CSR']],
                'warehouse' => ['شذى السليمان', 'shatha@khaleej.test', 'manager', ['WHS', 'HSE']],
                'auditor' => ['تركي الشهراني', 'turki@khaleej.test', 'auditor', ['FLT', 'WHS', 'HSE', 'CSR']],
                'dispatch' => ['مشعل الزهراني', 'mishal@khaleej.test', 'contributor', ['FLT', 'CSR']],
                'store' => ['ريما الحربي', 'rima@khaleej.test', 'contributor', ['WHS', 'HSE']],
            ],

            'managers' => ['FLT' => 'ops', 'CSR' => 'ops', 'WHS' => 'warehouse', 'HSE' => 'warehouse'],

            'processes' => [
                'P1' => ['ضبط عمليّات النقل والتسليم', 'QMS', 'FLT'],
                'P2' => ['إدارة المستودعات ودقّة الجرد', 'QMS', 'WHS'],
                'P3' => ['سلامة المواقع والأسطول', 'OHS', 'HSE'],
                'P4' => ['إدارة شكاوى العملاء', 'QMS', 'CSR'],
            ],

            'activities' => [
                'A1.1' => ['تقرير أداء التسليم الشهريّ', 'P1'],
                'A2.1' => ['الجرد الدوريّ للمستودع', 'P2'],
                'A2.2' => ['سجلّ تلف البضائع أثناء المناولة', 'P2'],
                'A3.1' => ['جولة تفتيش السلامة', 'P3'],
                'A3.2' => ['سجلّ حوادث الأسطول وأشباه الحوادث', 'P3'],
                'A4.1' => ['معالجة شكاوى العملاء', 'P4'],
            ],

            'fields' => [
                'A1.1' => [
                    ['نطاق التشغيل', 'route_zone', 'dropdown', true, true, true, ['allowed_values' => self::ZONES]],
                    ['إجماليّ الشحنات', 'shipments_total', 'number', true, true, true, ['min' => 1, 'max' => 100000]],
                    ['المُسلَّمة في موعدها', 'delivered_on_time', 'number', true, true, true, ['min' => 0, 'max' => 100000]],
                    ['محاولات التسليم الفاشلة', 'failed_deliveries', 'number', true, true, true, ['min' => 0, 'max' => 100000]],
                    ['متوسّط زمن العبور (ساعة)', 'avg_transit_hours', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                ],
                'A2.1' => [
                    ['المستودع', 'warehouse', 'dropdown', true, true, true, ['allowed_values' => self::WAREHOUSES]],
                    ['بنود الجرد المفحوصة', 'lines_counted', 'number', true, true, true, ['min' => 1, 'max' => 100000]],
                    ['البنود ذات الفروقات', 'lines_variance', 'number', true, true, true, ['min' => 0, 'max' => 100000]],
                    ['قيمة الفروقات (ريال)', 'variance_value_sar', 'number', true, true, true, ['min' => 0, 'max' => 9000000]],
                    ['كشف الجرد', 'count_sheet', 'file', false, false, false, []],
                ],
                'A2.2' => [
                    ['المستودع', 'warehouse', 'dropdown', true, true, true, ['allowed_values' => self::WAREHOUSES]],
                    ['المنصّات المُناوَلة', 'handled_pallets', 'number', true, true, true, ['min' => 1, 'max' => 200000]],
                    ['المنصّات المتضرّرة', 'damaged_pallets', 'number', true, true, true, ['min' => 0, 'max' => 200000]],
                    ['سبب التلف', 'damage_cause', 'dropdown', true, true, true, ['allowed_values' => ['مناولة خاطئة', 'تكديس غير آمن', 'عيب تغليف', 'حادث رافعة شوكيّة']]],
                    ['قيمة التلف (ريال)', 'damage_value_sar', 'number', true, true, true, ['min' => 0, 'max' => 9000000]],
                ],
                'A3.1' => [
                    ['منطقة التفتيش', 'inspection_zone', 'dropdown', true, true, true, ['allowed_values' => ['ساحة الشحن', 'منطقة الرفوف', 'ورشة الصيانة', 'بوّابة الدخول']]],
                    ['الملاحظات المرصودة', 'observations_raised', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['الملاحظات المغلقة', 'observations_closed', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['مستوى الخطورة', 'risk_level', 'dropdown', true, true, true, ['allowed_values' => ['عالٍ', 'متوسّط', 'منخفض']]],
                    ['التزام معدّات الوقاية (%)', 'ppe_compliance', 'percentage', true, true, true, []],
                ],
                'A3.2' => [
                    ['نوع الحدث', 'event_type', 'dropdown', true, true, true, ['allowed_values' => ['حادث مروريّ', 'شبه حادث', 'حادث رافعة شوكيّة', 'إصابة مناولة']]],
                    ['عدد الأحداث', 'events_count', 'number', true, true, true, ['min' => 0, 'max' => 500]],
                    ['ساعات العمل المفقودة', 'lost_hours', 'number', true, true, true, ['min' => 0, 'max' => 5000]],
                    ['هل أُبلِغ خلال 24 ساعة؟', 'reported_in_24h', 'boolean', true, true, true, []],
                    ['تقرير التحقيق', 'investigation_report', 'file', false, false, false, []],
                ],
                'A4.1' => [
                    ['التصنيف الأكثر تكرارًا', 'complaint_category', 'dropdown', true, true, true, ['allowed_values' => ['تأخّر تسليم', 'تلف بضاعة', 'نقص كمّيّة', 'سوء تواصل']]],
                    ['الشكاوى المُستَلمة', 'complaints_received', 'number', true, true, true, ['min' => 1, 'max' => 10000]],
                    ['المغلقة خلال 5 أيّام', 'complaints_closed_5d', 'number', true, true, true, ['min' => 0, 'max' => 10000]],
                    ['الشكاوى المتكرّرة لنفس العميل', 'repeat_complaints', 'number', true, true, true, ['min' => 0, 'max' => 10000]],
                ],
            ],

            'calculated' => [
                ['A1.1', 'الالتزام بمواعيد التسليم', 'otd_rate', '(delivered_on_time / shipments_total) * 100', 'percentage'],
                ['A1.1', 'نسبة محاولات التسليم الفاشلة', 'failed_rate', '(failed_deliveries / shipments_total) * 100', 'percentage'],
                ['A2.1', 'دقّة الجرد', 'inventory_accuracy', '((lines_counted - lines_variance) / lines_counted) * 100', 'percentage'],
                ['A2.2', 'نسبة تلف البضائع', 'damage_rate', '(damaged_pallets / handled_pallets) * 100', 'percentage'],
                ['A3.1', 'نسبة إغلاق ملاحظات السلامة', 'obs_closure_rate', '(observations_closed / observations_raised) * 100', 'percentage'],
                ['A3.2', 'التكلفة التقديريّة لساعات الفقد', 'lost_hour_cost', 'lost_hours * 95', 'currency'],
                ['A4.1', 'إغلاق الشكاوى خلال 5 أيّام', 'complaint_closure_rate', '(complaints_closed_5d / complaints_received) * 100', 'percentage'],
            ],

            'records' => [
                // Eastern-region on-time delivery bottoms at 85.7% in May, then recovers.
                'A1.1' => [
                    ['2026-01-31', 'dispatch', ['route_zone' => 'الرياض', 'shipments_total' => 3820, 'delivered_on_time' => 3648, 'failed_deliveries' => 42, 'avg_transit_hours' => 26.4]],
                    ['2026-02-28', 'dispatch', ['route_zone' => 'المنطقة الشرقيّة', 'shipments_total' => 3410, 'delivered_on_time' => 3226, 'failed_deliveries' => 51, 'avg_transit_hours' => 29.1]],
                    ['2026-03-31', 'dispatch', ['route_zone' => 'المنطقة الشرقيّة', 'shipments_total' => 3690, 'delivered_on_time' => 3378, 'failed_deliveries' => 78, 'avg_transit_hours' => 33.6]],
                    ['2026-04-30', 'dispatch', ['route_zone' => 'المنطقة الشرقيّة', 'shipments_total' => 3540, 'delivered_on_time' => 3116, 'failed_deliveries' => 112, 'avg_transit_hours' => 38.2]],
                    ['2026-05-31', 'dispatch', ['route_zone' => 'المنطقة الشرقيّة', 'shipments_total' => 3610, 'delivered_on_time' => 3092, 'failed_deliveries' => 134, 'avg_transit_hours' => 41.7]],
                    ['2026-06-30', 'dispatch', ['route_zone' => 'الرياض', 'shipments_total' => 3980, 'delivered_on_time' => 3762, 'failed_deliveries' => 63, 'avg_transit_hours' => 27.2]],
                    ['2026-07-31', 'dispatch', ['route_zone' => 'المنطقة الشرقيّة', 'shipments_total' => 3720, 'delivered_on_time' => 3462, 'failed_deliveries' => 71, 'avg_transit_hours' => 31.4]],
                    ['2026-08-25', 'dispatch', ['route_zone' => 'المنطقة الشرقيّة', 'shipments_total' => 3560, 'delivered_on_time' => 3399, 'failed_deliveries' => 44, 'avg_transit_hours' => 27.9]],
                ],
                'A2.1' => [
                    ['2026-01-29', 'store', ['warehouse' => 'مستودع الرياض', 'lines_counted' => 4200, 'lines_variance' => 63, 'variance_value_sar' => 41200], ['count_sheet' => 'كشف جرد مستودع الرياض — يناير 2026']],
                    ['2026-02-26', 'store', ['warehouse' => 'مستودع الدمّام', 'lines_counted' => 3600, 'lines_variance' => 74, 'variance_value_sar' => 58900], ['count_sheet' => 'كشف جرد مستودع الدمّام — فبراير 2026']],
                    ['2026-04-28', 'store', ['warehouse' => 'مستودع الدمّام', 'lines_counted' => 3750, 'lines_variance' => 128, 'variance_value_sar' => 96400], ['count_sheet' => 'كشف جرد مستودع الدمّام — أبريل 2026']],
                    ['2026-05-28', 'store', ['warehouse' => 'مستودع الدمّام', 'lines_counted' => 3820, 'lines_variance' => 151, 'variance_value_sar' => 118600], ['count_sheet' => 'كشف جرد مستودع الدمّام — مايو 2026']],
                    ['2026-07-29', 'store', ['warehouse' => 'مستودع الرياض', 'lines_counted' => 4350, 'lines_variance' => 58, 'variance_value_sar' => 38700], ['count_sheet' => 'كشف جرد مستودع الرياض — يوليو 2026']],
                    ['2026-08-20', 'store', ['warehouse' => 'مستودع الدمّام', 'lines_counted' => 3900, 'lines_variance' => 66, 'variance_value_sar' => 47300], ['count_sheet' => 'كشف جرد مستودع الدمّام — أغسطس 2026']],
                ],
                // Damage peaks in June — the month of the forklift incident.
                'A2.2' => [
                    ['2026-01-31', 'store', ['warehouse' => 'مستودع الرياض', 'handled_pallets' => 2400, 'damaged_pallets' => 9, 'damage_cause' => 'مناولة خاطئة', 'damage_value_sar' => 12400]],
                    ['2026-02-28', 'store', ['warehouse' => 'مستودع الدمّام', 'handled_pallets' => 2100, 'damaged_pallets' => 11, 'damage_cause' => 'عيب تغليف', 'damage_value_sar' => 15800]],
                    ['2026-03-31', 'store', ['warehouse' => 'مستودع الدمّام', 'handled_pallets' => 2250, 'damaged_pallets' => 18, 'damage_cause' => 'تكديس غير آمن', 'damage_value_sar' => 26900]],
                    ['2026-04-30', 'store', ['warehouse' => 'مستودع الدمّام', 'handled_pallets' => 2180, 'damaged_pallets' => 27, 'damage_cause' => 'حادث رافعة شوكيّة', 'damage_value_sar' => 41300]],
                    ['2026-05-31', 'store', ['warehouse' => 'مستودع الدمّام', 'handled_pallets' => 2320, 'damaged_pallets' => 24, 'damage_cause' => 'تكديس غير آمن', 'damage_value_sar' => 35700]],
                    ['2026-06-30', 'store', ['warehouse' => 'مستودع الدمّام', 'handled_pallets' => 2260, 'damaged_pallets' => 31, 'damage_cause' => 'حادث رافعة شوكيّة', 'damage_value_sar' => 52100]],
                    ['2026-07-31', 'store', ['warehouse' => 'مستودع الرياض', 'handled_pallets' => 2480, 'damaged_pallets' => 12, 'damage_cause' => 'مناولة خاطئة', 'damage_value_sar' => 16200]],
                    ['2026-08-25', 'store', ['warehouse' => 'مستودع الدمّام', 'handled_pallets' => 2300, 'damaged_pallets' => 10, 'damage_cause' => 'عيب تغليف', 'damage_value_sar' => 13900]],
                ],
                // PPE compliance slides to 68% in June — the lowest reading of the year.
                'A3.1' => [
                    ['2026-01-27', 'store', ['inspection_zone' => 'ساحة الشحن', 'observations_raised' => 12, 'observations_closed' => 11, 'risk_level' => 'منخفض', 'ppe_compliance' => 94]],
                    ['2026-02-24', 'store', ['inspection_zone' => 'منطقة الرفوف', 'observations_raised' => 15, 'observations_closed' => 13, 'risk_level' => 'متوسّط', 'ppe_compliance' => 91]],
                    ['2026-03-24', 'store', ['inspection_zone' => 'منطقة الرفوف', 'observations_raised' => 19, 'observations_closed' => 14, 'risk_level' => 'متوسّط', 'ppe_compliance' => 86]],
                    ['2026-04-28', 'store', ['inspection_zone' => 'ساحة الشحن', 'observations_raised' => 23, 'observations_closed' => 15, 'risk_level' => 'عالٍ', 'ppe_compliance' => 79]],
                    ['2026-05-26', 'store', ['inspection_zone' => 'منطقة الرفوف', 'observations_raised' => 21, 'observations_closed' => 14, 'risk_level' => 'عالٍ', 'ppe_compliance' => 74]],
                    ['2026-06-23', 'store', ['inspection_zone' => 'ساحة الشحن', 'observations_raised' => 26, 'observations_closed' => 16, 'risk_level' => 'عالٍ', 'ppe_compliance' => 68]],
                    ['2026-07-28', 'store', ['inspection_zone' => 'منطقة الرفوف', 'observations_raised' => 18, 'observations_closed' => 16, 'risk_level' => 'متوسّط', 'ppe_compliance' => 88]],
                    ['2026-08-24', 'store', ['inspection_zone' => 'ساحة الشحن', 'observations_raised' => 14, 'observations_closed' => 13, 'risk_level' => 'منخفض', 'ppe_compliance' => 93]],
                ],
                'A3.2' => [
                    ['2026-01-31', 'store', ['event_type' => 'شبه حادث', 'events_count' => 2, 'lost_hours' => 0, 'reported_in_24h' => true]],
                    ['2026-02-28', 'store', ['event_type' => 'إصابة مناولة', 'events_count' => 1, 'lost_hours' => 4, 'reported_in_24h' => true]],
                    ['2026-03-31', 'store', ['event_type' => 'شبه حادث', 'events_count' => 3, 'lost_hours' => 0, 'reported_in_24h' => true]],
                    ['2026-04-30', 'store', ['event_type' => 'حادث رافعة شوكيّة', 'events_count' => 2, 'lost_hours' => 12, 'reported_in_24h' => true]],
                    ['2026-05-31', 'store', ['event_type' => 'شبه حادث', 'events_count' => 4, 'lost_hours' => 0, 'reported_in_24h' => false]],
                    ['2026-06-30', 'store', ['event_type' => 'حادث رافعة شوكيّة', 'events_count' => 1, 'lost_hours' => 26, 'reported_in_24h' => false], ['investigation_report' => 'تقرير التحقيق في حادث الرافعة الشوكيّة — مستودع الدمّام']],
                    ['2026-07-31', 'store', ['event_type' => 'شبه حادث', 'events_count' => 2, 'lost_hours' => 0, 'reported_in_24h' => true]],
                    ['2026-08-25', 'store', ['event_type' => 'إصابة مناولة', 'events_count' => 1, 'lost_hours' => 3, 'reported_in_24h' => true]],
                ],
                // Complaints track on-time delivery one month behind.
                'A4.1' => [
                    ['2026-01-31', 'dispatch', ['complaint_category' => 'تأخّر تسليم', 'complaints_received' => 31, 'complaints_closed_5d' => 27, 'repeat_complaints' => 4]],
                    ['2026-02-28', 'dispatch', ['complaint_category' => 'تأخّر تسليم', 'complaints_received' => 38, 'complaints_closed_5d' => 31, 'repeat_complaints' => 6]],
                    ['2026-03-31', 'dispatch', ['complaint_category' => 'تأخّر تسليم', 'complaints_received' => 52, 'complaints_closed_5d' => 39, 'repeat_complaints' => 11]],
                    ['2026-04-30', 'dispatch', ['complaint_category' => 'تلف بضاعة', 'complaints_received' => 67, 'complaints_closed_5d' => 44, 'repeat_complaints' => 18]],
                    ['2026-05-31', 'dispatch', ['complaint_category' => 'تأخّر تسليم', 'complaints_received' => 74, 'complaints_closed_5d' => 47, 'repeat_complaints' => 23]],
                    ['2026-06-30', 'dispatch', ['complaint_category' => 'تلف بضاعة', 'complaints_received' => 69, 'complaints_closed_5d' => 48, 'repeat_complaints' => 21]],
                    ['2026-07-31', 'dispatch', ['complaint_category' => 'تأخّر تسليم', 'complaints_received' => 46, 'complaints_closed_5d' => 38, 'repeat_complaints' => 9]],
                    ['2026-08-25', 'dispatch', ['complaint_category' => 'سوء تواصل', 'complaints_received' => 34, 'complaints_closed_5d' => 30, 'repeat_complaints' => 5]],
                ],
            ],

            'schedules' => [
                ['A1.1', 'monthly', '2026-09-30', 4],
                ['A2.1', 'monthly', '2026-09-20', 5],
                ['A2.2', 'monthly', '2026-09-30', 3],
                ['A3.1', 'weekly', '2026-08-31', 1],
                ['A3.2', 'monthly', '2026-09-30', 2],
                ['A4.1', 'monthly', '2026-09-30', 3],
            ],

            'widgets' => [
                'otd_kpi' => ['متوسّط الالتزام بمواعيد التسليم', 'kpi', 'avg', 'all_time', null, [['c', 'A1.1', 'otd_rate']]],
                'otd_trend' => ['الالتزام بمواعيد التسليم شهريًّا', 'line', 'avg', 'monthly', null, [['c', 'A1.1', 'otd_rate']]],
                'inventory_kpi' => ['متوسّط دقّة الجرد', 'kpi', 'avg', 'all_time', null, [['c', 'A2.1', 'inventory_accuracy']]],
                'damage_trend' => ['نسبة تلف البضائع شهريًّا', 'line', 'avg', 'monthly', 'chart-4', [['c', 'A2.2', 'damage_rate']]],
                'damage_mix' => ['أسباب تلف البضائع', 'pie', null, 'all_time', null, [['f', 'A2.2', 'damage_cause']]],
                'ppe_trend' => ['التزام معدّات الوقاية شهريًّا', 'line', 'avg', 'monthly', 'chart-3', [['f', 'A3.1', 'ppe_compliance']]],
                'obs_kpi' => ['متوسّط إغلاق ملاحظات السلامة', 'kpi', 'avg', 'all_time', null, [['c', 'A3.1', 'obs_closure_rate']]],
                'lost_hours_bars' => ['ساعات العمل المفقودة شهريًّا', 'bar', 'sum', 'monthly', 'chart-6', [['f', 'A3.2', 'lost_hours']]],
                'complaint_trend' => ['إغلاق الشكاوى خلال 5 أيّام', 'line', 'avg', 'monthly', null, [['c', 'A4.1', 'complaint_closure_rate']]],
                'complaint_mix' => ['تصنيف شكاوى العملاء', 'pie', null, 'all_time', null, [['f', 'A4.1', 'complaint_category']]],
                // A Table over a file field lists every upload as a download link (widget evidence,
                // Feature B) — a multi-source table would collapse to one row per period instead.
                'count_sheet_table' => ['كشوف الجرد المرفقة', 'table', null, 'all_time', null, [['f', 'A2.1', 'count_sheet']]],
            ],

            'dashboards' => [
                'home' => [
                    ['otd_kpi', 0, 0, 4, 4],
                    ['inventory_kpi', 4, 0, 4, 4],
                    ['obs_kpi', 8, 0, 4, 4],
                    ['otd_trend', 0, 4, 7, 4],
                    ['complaint_mix', 7, 4, 5, 4],
                    ['ppe_trend', 0, 8, 12, 4],
                ],
                'company' => [
                    ['otd_trend', 0, 0, 7, 4],
                    ['otd_kpi', 7, 0, 5, 4],
                    ['damage_trend', 0, 4, 6, 4],
                    ['ppe_trend', 6, 4, 6, 4],
                    ['damage_mix', 0, 8, 5, 4],
                    ['complaint_trend', 5, 8, 7, 4],
                    ['lost_hours_bars', 0, 12, 6, 4],
                    ['inventory_kpi', 6, 12, 6, 4],
                    ['count_sheet_table', 0, 16, 12, 4],
                ],
            ],

            'findings' => [
                'F1' => [
                    'title' => 'حادث رافعة شوكيّة في مستودع الدمّام دون إبلاغ خلال 24 ساعة',
                    'severity' => 'major',
                    'ms' => 'OHS',
                    'department' => 'HSE',
                    'owner' => 'warehouse',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '10.2',
                    'description' => 'وقع حادث رافعة شوكيّة في مستودع الدمّام خلال يونيو 2026 كلّف 26 ساعة عمل مفقودة، ولم يُبلَّغ عنه خلال 24 ساعة كما يوجب الإجراء. سبقته أربعة أشباه حوادث في مايو لم يُبلَّغ عنها أيضًا، وكان التزام معدّات الوقاية في تلك الجولة 68% — الأدنى منذ بدء التسجيل.',
                    'raised_days_ago' => 49,
                    'capa' => [
                        'root_cause' => '1) لماذا وقع الحادث؟ لتصادم رافعة مع منصّة مكدَّسة فوق الارتفاع الآمن. 2) لماذا كان التكديس فوق الحدّ؟ لأنّ المستودع تجاوز طاقته التخزينيّة بنسبة 18% في الربع الثاني. 3) لماذا تجاوز طاقته؟ لأنّ ثلاثة عقود جديدة دخلت دون إعادة تخطيط المساحة. 4) لماذا لم يُبلَّغ خلال 24 ساعة؟ لأنّ الإبلاغ يمرّ عبر مشرف الوردية ورقيًّا ولا بديل عند غيابه. 5) لماذا لم تُرصَد أشباه الحوادث؟ لأنّها لا تُعدّ «حوادث» في ثقافة الموقع فلا يُفتَح لها إجراء. — السبب الجذريّ: تجاوز الطاقة التخزينيّة دون إعادة تخطيط، مع قناة إبلاغ ورقيّة أحاديّة وعدم اعتبار أشباه الحوادث مُدخَلًا استباقيًّا.',
                        'action_plan' => '(1) إعادة تخطيط مساحة مستودع الدمّام وخفض الكثافة إلى الحدّ المصمَّم. (2) وضع علامات الارتفاع الآمن على كلّ الممرّات وتفعيل تدقيق يوميّ. (3) تحويل الإبلاغ عن الحوادث وأشباهها إلى نموذج A3.2 مباشرةً مع تذكير آليّ. (4) اعتبار كلّ شبه حادث بمستوى خطورة «عالٍ» فاتحًا لمخالفة تلقائيًّا. (5) إعادة تدريب 22 من مشغّلي الرافعات وإحاطة سلامة صباحيّة إلزاميّة.',
                        'owner' => 'warehouse',
                        'target_days' => 30,
                    ],
                    'comments' => [
                        ['consultant', self::CONSULTANT, 'أربعة أشباه حوادث في مايو ثمّ حادث فعليّ في يونيو — هذا ليس سوء حظّ، بل إنذار مُهمَل. أوصي بأن يكون شبه الحادث بمستوى «عالٍ» فاتحًا لمخالفة تلقائيًّا، وإلّا فسيتكرّر النمط نفسه في الربع القادم.'],
                        ['org', 'warehouse', 'اكتملت إعادة التخطيط وعلامات الارتفاع الآمن، وارتفع التزام معدّات الوقاية إلى 93% في أغسطس. بقي تدريب مشغّلي الرافعات وتحويل قناة الإبلاغ.'],
                    ],
                ],
                'F2' => [
                    'title' => 'تدنّي دقّة الجرد في مستودع الدمّام',
                    'severity' => 'minor',
                    'ms' => 'QMS',
                    'department' => 'WHS',
                    'owner' => 'warehouse',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.5.4',
                    'description' => 'هبطت دقّة الجرد في مستودع الدمّام من 97.94% في فبراير إلى 96.05% في مايو، وبلغت قيمة الفروقات 118,600 ريال في جرد واحد — أعلى قيمة مسجَّلة. المستودعات الأخرى ظلّت فوق 98.5% في الفترة نفسها.',
                    'raised_days_ago' => 28,
                    'capa' => [
                        'root_cause' => 'مواقع التخزين المؤقّتة التي أُنشئت لاستيعاب العقود الجديدة لم تُسجَّل في نظام إدارة المستودع، فبقيت البضاعة فيها خارج الجرد النظاميّ.',
                        'action_plan' => 'تسجيل كلّ المواقع المؤقّتة في نظام إدارة المستودع · جرد كامل استثنائيّ للمستودع · منع إنشاء موقع تخزين خارج النظام · جرد دوريّ شهريّ بدل ربعيّ لمدّة ثلاثة أشهر · تسوية الفروقات وتوثيق أسبابها.',
                        'owner' => 'warehouse',
                        'target_days' => 21,
                    ],
                    'resolve' => 'implemented',
                    'evidence' => 'تقرير الجرد الاستثنائيّ وتسوية الفروقات — مستودع الدمّام',
                ],
                'F3' => [
                    'title' => 'مخالفة معلوماتيّة — شكاوى متكرّرة لنفس العملاء دون تحليل سبب جذريّ',
                    'severity' => 'info',
                    'ms' => 'QMS',
                    'department' => 'CSR',
                    'owner' => 'ops',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '9.1.2',
                    'description' => 'بلغت الشكاوى المتكرّرة لنفس العملاء 23 شكوى في مايو من أصل 74 (31%)، وتُعالَج كلّ شكوى منفردة دون تحليل سبب جذريّ للعميل المتكرّر. لا أثر تعاقديّ حتّى الآن، لكنّ النمط يستوجب ضبطًا.',
                    'raised_days_ago' => 9,
                ],
                'F4' => [
                    'title' => 'تدنّي الالتزام بمواعيد التسليم في المنطقة الشرقيّة',
                    'severity' => 'major',
                    'ms' => 'QMS',
                    'department' => 'FLT',
                    'owner' => 'ops',
                    'raised_by' => 'auditor',
                    'approver' => 'admin',
                    'clause' => '8.5.1',
                    'description' => 'هبط الالتزام بمواعيد التسليم في المنطقة الشرقيّة من 94.6% في فبراير إلى 85.7% في مايو، وارتفع متوسّط زمن العبور من 29.1 إلى 41.7 ساعة، ومحاولات التسليم الفاشلة من 51 إلى 134. المستوى المتعاقَد عليه مع عميلين رئيسين هو 93%.',
                    'raised_days_ago' => 62,
                    'capa' => [
                        'root_cause' => 'خروج ستّ مركبات من الخدمة لصيانة غير مجدولة في الربع الثاني دون أسطول احتياطيّ، لأنّ الصيانة الوقائيّة كانت تُدار بعدّاد المسافة يدويًّا ولا تُنبِّه قبل الاستحقاق.',
                        'action_plan' => 'جدولة الصيانة الوقائيّة داخل المنصّة بتذكير مسبق · التعاقد على أسطول احتياطيّ بثلاث مركبات · إعادة توزيع خطوط المنطقة الشرقيّة على مركزين بدل مركز واحد · مراجعة أسبوعيّة لمؤشّر الالتزام بعتبة 93% · إشعار استباقيّ للعميلين الرئيسين.',
                        'owner' => 'ops',
                        'target_days' => 30,
                    ],
                    'resolve' => 'closed',
                    'evidence' => 'جدول الصيانة الوقائيّة المعتمد وعقد الأسطول الاحتياطيّ',
                    'comments' => [
                        ['org', 'ops', 'عاد المؤشّر إلى 93.1% في يوليو و95.5% في أغسطس بعد تفعيل الأسطول الاحتياطيّ وجدولة الصيانة. تُغلق المخالفة بناءً على شهرين متتاليين فوق المستوى المتعاقَد عليه.'],
                    ],
                ],
            ],

            'notes' => [
                [
                    'OHS',
                    'مستودع الدمّام يُنتج كلّ مؤشّراتكم السيّئة — عالِجوه كوحدة واحدة',
                    '«خمس إشارات في مستودع واحد وفي الأشهر نفسها: التزام معدّات الوقاية 68% في يونيو، وحادث رافعة بـ26 ساعة فقد، وأعلى نسبة تلف بضائع في السنة (1.37%)، ودقّة جرد 96.05% وهي الأدنى، وأربعة أشباه حوادث في مايو دون إبلاغ. السبب المشترك الظاهر من بياناتكم هو تجاوز الطاقة التخزينيّة بعد العقود الجديدة. أوصي بأن تُعالَج المخالفتان المفتوحتان كإجراء واحد لموقع واحد لا كإجراءين منفصلين، وبإضافة مؤشّر «نسبة الإشغال إلى الطاقة المصمَّمة» كحقل شهريّ — هو المؤشّر الوحيد الناقص لديكم.»',
                    self::CONSULTANT,
                    'acknowledged',
                    'admin',
                ],
                [
                    'QMS',
                    'الشكاوى مؤشّر تابع — راقبوا التسليم واستبقوها بشهر',
                    '«الشكاوى تتبع الالتزام بمواعيد التسليم بشهر واحد بدقّة لافتة: هبوط الالتزام في مارس (91.5%) قابله ارتفاع الشكاوى في أبريل (67)، وأدنى التزام في مايو (85.7%) قابله أعلى عدد شكاوى في الشهر نفسه (74). أوصي بمراجعة أسبوعيّة لمؤشّر otd_rate بعتبة 93% وبإشعار استباقيّ للعميل قبل أن يشتكي — التكلفة صفر والأثر التعاقديّ كبير. كما ألفت النظر إلى أنّ 31% من شكاوى مايو كانت لعملاء متكرّرين؛ خمسة عملاء يستحقّون تحليل سبب جذريّ فرديًّا بدل معالجة 74 شكوى منفردة.»',
                    self::CONSULTANT,
                    'open',
                    null,
                ],
            ],
        ];
    }
}
