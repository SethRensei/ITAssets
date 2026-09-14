<?php

namespace App\Service;

use App\Repository\MonthlyUsageRepository;

class UsageReportService
{
    private const MONTH_LABELS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Aug',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dec',
    ];

    public function __construct(
        private MonthlyUsageRepository $repository
    ) {
    }

    /**
     * @return array{
     *     year: int,
     *     month_labels: array<int, string>,
     *     operators: array<string, array{
     *         year: int,
     *         values: array<int, float>,
     *         yearly_total: float
     *     }>,
     *     monthly_totals: array<int, float>,
     *     grand_total: float
     * }
     */
    public function generatePivotTable(int $year): array
    {
        $usages = $this->repository->findUsageForYear($year);

        $operators = [];
        $monthlyTotals = array_fill(1, 12, 0.0);
        $grandTotal = 0.0;

        foreach ($usages as $usage) {

            $operatorName = $usage->getSupplier()?->getName() ?? 'Unknown';

            $month = (int) $usage
                ->getBillingPeriod()
                ->format('n');

            $totalAmount =
                (float) $usage->getBundleCost()
                + (float) $usage->getOtherCost();

            if (!isset($operators[$operatorName])) {
                $operators[$operatorName] = [
                    'year' => $year,
                    'values' => array_fill(1, 12, 0.0),
                    'yearly_total' => 0.0,
                ];
            }

            $operators[$operatorName]['values'][$month] += $totalAmount;
            $operators[$operatorName]['yearly_total'] += $totalAmount;

            $monthlyTotals[$month] += $totalAmount;
            $grandTotal += $totalAmount;
        }

        return [
            'year' => $year,
            'month_labels' => self::MONTH_LABELS,
            'operators' => $operators,
            'monthly_totals' => $monthlyTotals,
            'grand_total' => $grandTotal,
        ];
    }
}