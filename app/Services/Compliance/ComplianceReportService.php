<?php

namespace App\Services\Compliance;

use App\Models\AppSetting;
use App\Models\ComplianceOrder;
use App\Models\Grievance;
use Carbon\Carbon;

class ComplianceReportService
{
    public function generateMonthlyReport(int $month, int $year): array
    {
        $timezone = AppSetting::get('business_timezone') ?: 'Asia/Kolkata';
        $appTimezone = config('app.timezone', 'UTC');

        $localStart = Carbon::create($year, $month, 1, 0, 0, 0, $timezone)->startOfDay();
        $localEnd = $localStart->copy()->endOfMonth();

        $startBound = $localStart->copy()->setTimezone($appTimezone);
        $endBound = $localEnd->copy()->setTimezone($appTimezone);

        $localStartDate = $localStart->toDateString();
        $localEndDate = $localEnd->toDateString();

        // Row 1: Grievances/appeals pending at the beginning of the month
        $openingQuery = Grievance::query()
            ->where('created_at', '<', $startBound)
            ->where(function ($q) use ($startBound) {
                $q->whereNull('disposed_at')
                    ->orWhere('disposed_at', '>=', $startBound);
            });
        $openingPending = (clone $openingQuery)->count();

        // Row 2: Grievances/appeals received during the month
        $receivedQuery = Grievance::query()
            ->whereBetween('created_at', [$startBound, $endBound]);
        $receivedInMonth = (clone $receivedQuery)->count();

        // Row 3: Grievances/appeals disposed out of (1) above
        $disposedFromOpening = (clone $openingQuery)
            ->whereIn('status', Grievance::DISPOSED_STATUSES)
            ->whereBetween('disposed_at', [$startBound, $endBound])
            ->count();

        // Row 4: Grievances/appeals disposed out of (2) above
        $disposedFromReceived = (clone $receivedQuery)
            ->whereIn('status', Grievance::DISPOSED_STATUSES)
            ->whereBetween('disposed_at', [$startBound, $endBound])
            ->count();

        // Row 5: Grievances/appeals pending at the end of the month
        $closingPending = Grievance::query()
            ->where('created_at', '<=', $endBound)
            ->where(function ($q) use ($endBound) {
                $q->whereNull('disposed_at')
                    ->orWhere('disposed_at', '>', $endBound)
                    ->orWhereNotIn('status', Grievance::DISPOSED_STATUSES);
            })
            ->count();

        // Row 6(a): Classification of Grievances Disposed in this month
        $disposedInMonthBase = Grievance::query()
            ->whereIn('status', Grievance::DISPOSED_STATUSES)
            ->whereBetween('disposed_at', [$startBound, $endBound]);

        $ethicsAgreed = (clone $disposedInMonthBase)
            ->where('ethics_classification', 'agreed_action_taken')
            ->count();

        $ethicsNotAgreed = (clone $disposedInMonthBase)
            ->where('ethics_classification', 'not_agreed')
            ->count();

        $ethicsOtherAction = (clone $disposedInMonthBase)
            ->where('ethics_classification', 'other_action')
            ->count();

        $ethicsTotal = $ethicsAgreed + $ethicsNotAgreed + $ethicsOtherAction;

        // Row 7: Orders, Directions & Advisories Received from Central Govt and Self-Regulatory Bodies
        $ordersReceived = ComplianceOrder::query()
            ->whereBetween('received_date', [$localStartDate, $localEndDate])
            ->count();

        $ordersComplied = ComplianceOrder::query()
            ->where('status', 'complied')
            ->whereBetween('complied_date', [$localStartDate, $localEndDate])
            ->count();

        $rows = [
            [
                's_no' => '1',
                'label' => 'Grievances/appeals pending at the beginning of the month',
                'count' => $openingPending,
                'is_heading' => false,
                'source_note' => 'Submitted before month start and still unresolved at start boundary.',
            ],
            [
                's_no' => '2',
                'label' => 'Grievances/appeals received during the month',
                'count' => $receivedInMonth,
                'is_heading' => false,
                'source_note' => 'Submitted within the reporting month boundaries.',
            ],
            [
                's_no' => '3',
                'label' => 'Grievances/appeals disposed out of (1) above',
                'count' => $disposedFromOpening,
                'is_heading' => false,
                'source_note' => 'Opening backlog grievances reaching a disposed status during this month.',
            ],
            [
                's_no' => '4',
                'label' => 'Grievances/appeals disposed out of (2) above',
                'count' => $disposedFromReceived,
                'is_heading' => false,
                'source_note' => 'Same-month grievances reaching a disposed status during this month.',
            ],
            [
                's_no' => '5',
                'label' => 'Grievances/appeals pending at the end of the month',
                'count' => $closingPending,
                'is_heading' => false,
                'source_note' => 'Grievances received on or before month end still unresolved at month end.',
            ],
            [
                's_no' => '6',
                'label' => 'Classification Of Grievances Disposed',
                'count' => null,
                'is_heading' => true,
                'source_note' => 'Mutually exclusive Code of Ethics classification for disposed grievances.',
            ],
            [
                's_no' => '6(a)',
                'label' => 'Grievances/appeals related to Code of Ethics',
                'count' => $ethicsTotal,
                'is_heading' => false,
                'source_note' => 'Sum of (i), (ii), and (iii) below.',
            ],
            [
                's_no' => '—',
                'label' => '(i) Agreed to by the publisher and action taken',
                'count' => $ethicsAgreed,
                'is_heading' => false,
                'source_note' => 'Disposed grievances classified as agreed_action_taken.',
            ],
            [
                's_no' => '—',
                'label' => '(ii) Not agreed to by the publisher',
                'count' => $ethicsNotAgreed,
                'is_heading' => false,
                'source_note' => 'Disposed grievances classified as not_agreed.',
            ],
            [
                's_no' => '—',
                'label' => '(iii) Any other action taken',
                'count' => $ethicsOtherAction,
                'is_heading' => false,
                'source_note' => 'Disposed grievances classified as other_action.',
            ],
            [
                's_no' => '7',
                'label' => 'Orders, Directions and Advisories Received from Central Government and Self Regulatory Bodies',
                'count' => $ordersReceived,
                'is_heading' => false,
                'source_note' => 'Total official orders/directions/advisories received in the month.',
            ],
            [
                's_no' => '7(a)',
                'label' => 'Number of orders, directions and advisories received',
                'count' => $ordersReceived,
                'is_heading' => false,
                'source_note' => 'Records in compliance_orders with received_date in reporting month.',
            ],
            [
                's_no' => '7(b)',
                'label' => 'Orders, directions and advisories complied to',
                'count' => $ordersComplied,
                'is_heading' => false,
                'source_note' => 'Records in compliance_orders marked complied within reporting month.',
            ],
        ];

        return [
            'project_name' => AppSetting::get('platform_name') ?: 'Aasthavani',
            'company_legal_name' => AppSetting::get('company_legal_name') ?: 'PARTH INFOTECH',
            'month' => $month,
            'year' => $year,
            'month_label' => $localStart->format('F Y'),
            'timezone' => $timezone,
            'rows' => $rows,
            'summary' => [
                'opening_pending' => $openingPending,
                'received' => $receivedInMonth,
                'disposed_from_opening' => $disposedFromOpening,
                'disposed_from_received' => $disposedFromReceived,
                'closing_pending' => $closingPending,
                'ethics_total' => $ethicsTotal,
                'ethics_agreed' => $ethicsAgreed,
                'ethics_not_agreed' => $ethicsNotAgreed,
                'ethics_other_action' => $ethicsOtherAction,
                'orders_received' => $ordersReceived,
                'orders_complied' => $ordersComplied,
            ],
        ];
    }
}
