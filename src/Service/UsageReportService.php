<?php

namespace App\Service;

use App\Entity\{MonthlyUsage, SimCard};
use App\Enum\ReconciliationStatus;
use App\Repository\MonthlyUsageRepository;
use Doctrine\ORM\EntityManagerInterface;

class UsageReportService
{
    
    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May',6 => 'Jun',
        7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct',11 => 'Nov', 12 => 'Dec',
    ];

    public function __construct(private MonthlyUsageRepository $repository, private EntityManagerInterface $em ) {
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
     *     departments: array<string, array{
    *           values: array<int, float>,
    *           yearly_total: float
    *       }>,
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

            $totalAmount = (float) $usage->getBundleCost()  + (float) $usage->getOtherCost();
            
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

    /*
        Rapprochement massif des phone number
        skipped== ignorés
    */
    /**
     * @param array<array{usageId: int, simCard: ?SimCard}> $associations
     * @return array{processed: int, skipped: int}
     */
    public function reconcileBulk(array $associations): array
    {
        $processed = 0;
        $skipped = 0;

        foreach ($associations as $association) {

            if (!$association['simCard']) {
                $skipped++;
                continue;
            }

            $usage = $this->em->getRepository(MonthlyUsage::class)->find($association['usageId']);

            if (!$usage || $usage->getReconciliationStatus() !== ReconciliationStatus::INEXISTENT) {

                continue;
            }

            $usage->setSimCard($association['simCard']);
            $usage->setReconciliationStatus(ReconciliationStatus::MATCHED);
            $processed++;
        }
        $this->em->flush();
        return ['processed' => $processed, 'skipped' => $skipped,];
    }

    /* Service  repartition des coûts par département 
        calcul au proata
    */

     public function generatePivotTableForAllocation(int $year): array
    {
        $usages = $this->repository->findUsageWithAssignmentForYear($year);

        $departments = [];
        $monthlyTotals = array_fill(1, 12, 0.0);
        $grandTotal = 0.0;

        foreach ($usages as $usage) {

            $simCard = $usage->getSimCard();

            $billingPeriod = $usage->getBillingPeriod();
            

            $month = (int) $billingPeriod->format('n');

            $totalAmount = (float) $usage->getBundleCost() + (float) $usage->getOtherCost();
            $allocations = $this->calculateProratedAllocation($simCard, $billingPeriod);

             if (empty($allocations)) 
            {

                $this->addAmount($departments,'Unassigned', $month, $totalAmount);

                $monthlyTotals[$month] += $totalAmount;
                $grandTotal += $totalAmount;

                continue;
            }

            foreach ($allocations as $allocation) {

                $amount = round($totalAmount * $allocation['ratio'], 2);
                 $this->addAmount($departments, $allocation['department'], $month, $amount); 
                    $monthlyTotals[$month] += $amount;
                $grandTotal += $amount;
            }
        }
        return [
            'year' => $year,
            'month_labels' => self::MONTH_LABELS,
            'departments' => $departments,
            'monthly_totals' => $monthlyTotals,
            'grand_total' => $grandTotal,
        ];
    }

    private function addAmount(
        array &$departments,
        string $departmentName,
        int $month,
        float $amount
    ): void {
        if (!isset($departments[$departmentName])) {
            $departments[$departmentName] = [
                'values' => array_fill(1, 12, 0.0),
                'yearly_total' => 0.0,
            ];
        }

        $departments[$departmentName]['values'][$month] += $amount;
        $departments[$departmentName]['yearly_total'] += $amount;
    }

    /**
     * @return array<array{department: string, ratio: float}>
     */
    private function calculateProratedAllocation(SimCard $simCard, \DateTimeImmutable $billingPeriod ): array
     {
         $monthStart = $billingPeriod->modify('first day of this month') ->setTime(0, 0);

        $monthEnd = $billingPeriod ->modify('last day of this month') ->setTime(23, 59, 59);

        $totalDays = (int) $monthStart ->diff($monthEnd) ->days + 1;
        
        $daysByDepartment = [];
        
        foreach ($simCard->getAssignments() as $assignment) {

            $assignmentStart = max($assignment->getAssignedAt(), $monthStart);
            $assignmentEnd = $assignment->getReturnedAt() ? min($assignment->getReturnedAt(), $monthEnd): $monthEnd;
             if ($assignmentStart > $assignmentEnd) {
                continue;
            }
            
            $days = (int) $assignmentStart ->diff($assignmentEnd)->days + 1;
            
            $departmentName = $assignment?->getDepartment()?? 'Non affecté';

            if(!isset($daysByDepartment[$departmentName])){
                $daysByDepartment[$departmentName] = 0;
            }
            
            $daysByDepartment[$departmentName] +=  $days;
        }
        
        if (empty($daysByDepartment)) {
            return [];
        }

        $allocations = [];
        foreach ($daysByDepartment as $departmentName => $days)
         {
            $allocations[] = [
                'department' => $departmentName,
                'ratio' => $days / $totalDays,
            ];
        }
        
        return $allocations;
    }

    /*Rapprochement massif 
    *skipped== ignorés
    */
    /**
     * @param array<array{usageId: int, simCard: ?SimCard}> $associations
     * @return array{processed: int, skipped: int}
     */
    public function reconcileBulk(array $associations): array
    {
        $processed = 0;
        $skipped = 0;

        foreach ($associations as $association) {

            if (!$association['simCard']) {
                $skipped++;
                continue;
            }

            $usage = $this->em->getRepository(MonthlyUsage::class)->find($association['usageId']);
            if (!$usage || $usage->getReconciliationStatus() !== ReconciliationStatus::INEXISTENT)
             {
                
                continue;
            }
            
            $usage->setSimCard($association['simCard']);
            $usage->setReconciliationStatus(ReconciliationStatus::MATCHED);
            $processed++;
        }
        $this->em->flush();
        return ['processed' => $processed, 'skipped' => $skipped,];
    }

    /* Service  repartition des coûts par département */
    public function generatePivotTableForAllocation(int $year): array
    {
        $usages = $this->repository->findUsageWithAssignmentForYear($year);

        $departments = [];
        $monthlyTotals = array_fill(1, 12, 0.0);
        $grandTotal = 0.0;
        foreach ($usages as $usage) {

            $simCard = $usage->getSimCard();

            $billingPeriod = $usage->getBillingPeriod();
            $month = (int) $billingPeriod->format('n');
            $totalAmount = (float) $usage->getBundleCost() + (float) $usage->getOtherCost();
            $allocations = $this->calculateProratedAllocation($simCard, $billingPeriod);


            if (empty($allocations)) 
            {

                $this->addAmount($departments,'Unassigned', $month, $totalAmount);

                $monthlyTotals[$month] += $totalAmount;
                $grandTotal += $totalAmount;

                continue;
            }

            foreach ($allocations as $allocation) {

                $amount = round($totalAmount * $allocation['ratio'], 2);
                
                
              $this->addAmount($departments, $allocation['department'], $month, $amount); 
           
                $monthlyTotals[$month] += $amount;
                $grandTotal += $amount;
            }
        }
        return [ 'year' => $year,
                'month_labels' => self::MONTH_LABELS,
                'departments' => $departments,
                'monthly_totals' => $monthlyTotals,
                'grand_total' => $grandTotal,
            ];
    }

    private function addAmount(array &$departments, string $departmentName,
        int $month, float $amount): void
     {
        if (!isset($departments[$departmentName]))
        {
            $departments[$departmentName] = [
                'values' => array_fill(1, 12, 0.0),
                'yearly_total' => 0.0,
            ];
        }

        $departments[$departmentName]['values'][$month] += $amount;
        $departments[$departmentName]['yearly_total'] += $amount;
    }

    /**
     * @return array<array{department: string, ratio: float}>
     */
    private function calculateProratedAllocation(SimCard $simCard, \DateTimeImmutable $billingPeriod ): array
     {
        
        $monthStart = $billingPeriod->modify('first day of this month') ->setTime(0, 0);

        $monthEnd = $billingPeriod ->modify('last day of this month') ->setTime(23, 59, 59);

        $totalDays = (int) $monthStart ->diff($monthEnd) ->days + 1;
        
        $daysByDepartment = [];
        
        foreach ($simCard->getAssignments() as $assignment) {

            $assignmentStart = max($assignment->getAssignedAt(), $monthStart);
          
            $assignmentEnd = $assignment->getReturnedAt() ? min($assignment->getReturnedAt(), $monthEnd): $monthEnd;
          
            if ($assignmentStart > $assignmentEnd) {
                continue;
            }
            
            $days = (int) $assignmentStart ->diff($assignmentEnd)->days + 1;
            
            $departmentName = $assignment?->getDepartment()?? 'Non affecté';

            if(!isset($daysByDepartment[$departmentName])){
                $daysByDepartment[$departmentName] = 0;
            }
            
            $daysByDepartment[$departmentName] +=  $days;
        }
        
        if (empty($daysByDepartment)) {
            return [];
        }

        $allocations = [];
        
        foreach ($daysByDepartment as $departmentName => $days)
         {
            $allocations[] = [
                'department' => $departmentName,
                'ratio' => $days / $totalDays,
            ];
        }
        
        return $allocations;
    }

 
}