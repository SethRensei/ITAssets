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
    private const UNASSIGNED = 'Unassigned';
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

    /* Tableau croisé département × mois. */
    public function generatePivotTable(int $year): array
    {
        $usages = $this->repository->findUsageForYear($year);
        $operators = [];
        $monthlyTotals = array_fill(1, 12, 0.0);
        $grandTotal = 0.0;

        foreach ($usages as $usage) {

            $operatorName = $usage->getSupplier()?->getName() ?? 'Unassigned';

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

    /* Add le 16/10/2026  */

    private function allocateByAssignments(int $year): \Generator
    {
        foreach ($this->repository->findUsageWithAssignmentForYear($year) as $usage )
         {

            $simCard = $usage->getSimCard();
            $billingPeriod = $usage->getBillingPeriod();
            $totalAmount = (float) $usage->getBundleCost() + (float) $usage->getOtherCost();;

            foreach ($this->calculateProratedAllocation($simCard, $billingPeriod) as $part) 
            {

                yield [
                    'department' => $part['department'],
                    'user' => $part['user'],
                    'month' => (int) $billingPeriod->format('n'),
                    'sim_id' => $simCard->getId(),
                    'phone' => $simCard->getPhone(),
                    'amount' => $totalAmount * $part['ratio'],
                ];
            }
        }
    }

    /** Détail d'un département : consommation mensuelle par utilisateur. */
    public function generateDepartmentDetails(int $year, string $department): array 
    {
        $users = [];
        $monthlyTotals = array_fill(1, 12, 0.0);
        $grandTotal = 0.0;

        foreach ($this->allocateByAssignments($year) as $allocation)
         {

            if ($allocation['department'] !== $department) {
                continue;
            }

            $user = $allocation['user'];
            $month = $allocation['month'];
            $simId = $allocation['sim_id'];
            //$amount = $allocation['amount'];

            $users[$user] ??= [
                'sim_cards' => [],
                'values' => array_fill(1, 12, 0.0),
                'yearly_total' => 0.0,
            ];
            $users[$user]['sim_cards'][$simId] ??= [
                'phone' => $allocation['phone'],
                'values' => array_fill(1, 12, 0.0),
                'yearly_total' => 0.0,
            ];

        //Montant de la SIM
            $users[$user]['sim_cards'][$simId]['values'][$month] += $allocation['amount'];
            $users[$user]['sim_cards'][$simId]['yearly_total'] += $allocation['amount'];
        //Sous-total de l'utilisateur
            $users[$user]['values'][$month] += $allocation['amount'];
            $users[$user]['yearly_total'] += $allocation['amount'];

            // $users[$user]['sim_cards'][$allocation['sim_id']] = true;
            // $users[$user]['sim_phones'] [$allocation['sim_phone']] = true;
            $monthlyTotals[$month] += $allocation['amount'];
            $grandTotal += $allocation['amount'];
        }
    //Numéros triés au sein de chaque utilisateur
        foreach ($users as &$data) {
            uasort($data['sim_cards'], fn(array $a, array $b) => strcmp($a['phone'], $b['phone']));
            // $data['sim_count'] = count($data['sim_cards']);
            // $data['sim_phones'] = array_keys($data['sim_phones']);
            // unset($data['sim_cards']);
        }

        unset($data);
        // Plus gros consommateurs en premier
        uasort($users, fn(array $a, array $b) => $b['yearly_total'] <=> $a['yearly_total'] );

        return [
            'year' => $year,
            'department' => $department,
            'month_labels' => self::MONTH_LABELS,
            'users' => $users,
            'monthly_totals' => $monthlyTotals,
            'grand_total' => $grandTotal,
        ];
    }

    
    /* END */

    private function addAmount(array &$departments, string $departmentName, int $month, float $amount): void
    {
        if (!isset($departments[$departmentName])) {
            $departments[$departmentName] = [
                'values' => array_fill(1, 12, 0.0),
                'yearly_total' => 0.0,
            ];
        }

        $departments[$departmentName]['values'][$month] += $amount;
        $departments[$departmentName]['yearly_total'] += $amount;
    }
    /* Modifié le 16.10.2026*/
    /**
     * @return array<array{department: string, user:string, ratio: float}>
     */
    private function calculateProratedAllocation(SimCard $simCard, \DateTimeImmutable $billingPeriod ): array
     {
         $monthStart = $billingPeriod->modify('first day of this month') ->setTime(0, 0);
        $monthEnd = $billingPeriod ->modify('last day of this month') ->setTime(23, 59, 59);
        $totalDays = (int) $monthStart ->diff($monthEnd) ->days + 1;
        
        $daysByDepartment = []; // "département|utilisateur" => ['department', 'user', 'days']
        
        foreach ($simCard->getAssignments() as $assignment)
         {
            $assignedAt =$assignment->getAssignedAt()?? $monthStart;
            $assignmentStart = max($assignedAt, $monthStart);
            $assignmentEnd = $assignment->getReturnedAt() ? min($assignment->getReturnedAt(), $monthEnd): $monthEnd;
             
            if ($assignmentStart > $assignmentEnd) {
                continue;
            }
            $department = trim( (string) $assignment->getDepartment());
            $department =  $department !== '' ? $department : self::UNASSIGNED;

            $user = trim((string) $assignment->getAssignedTo());
            $user = $user !== '' ? $user : self::UNASSIGNED;
            
            $key = $department . '|' . $user;
            $daysByDepartment[$key] ??= ['department' => $department, 'user' => $user, 'days' => 0,];
            $daysByDepartment[$key]['days'] += (int) $assignmentStart->diff($assignmentEnd)->days + 1;
        }
        // Jours du mois sans affectation : le coût correspondant reste « Non affecté »
             $assignedDays = array_sum(array_column($daysByDepartment, 'days'));
               if ($assignedDays < $totalDays) {

            $key =self::UNASSIGNED . '|' .self::UNASSIGNED;

            $daysByDepartment[$key] ??= ['department' => self::UNASSIGNED,
                'user' => self::UNASSIGNED,
                'days' => 0,
            ];
            $daysByDepartment[$key]['days'] += $totalDays - $assignedDays;
            $assignedDays = $totalDays;
        }
        // Si des affectations se chevauchent, on normalise pour ne jamais dépasser 100 %
            $base = max($totalDays, $assignedDays );

           //$departmentName = $assignment?->getDepartment()?? 'Non affecté';
        //     $departmentName = $assignment?->getDepartment() ?? 'Unassigned';
        //     if(!isset($daysByDepartment[$departmentName])){
        //         $daysByDepartment[$departmentName] = 0;
        //     }
            
        //     $daysByDepartment[$departmentName] +=  $days;
        // }
        
        // if (empty($daysByDepartment)) {
        //     return [];
        // }

        // $allocations = [];
        // foreach ($daysByDepartment as $departmentName => $days)
        //  {
        //     $allocations[] = [
        //         'department' => $departmentName,
        //         'ratio' => $days / $totalDays,
        //     ];
        // }
        
        return array_map(
            static fn(array $item) => [
                'department' => $item['department'],
                'user' => $item['user'],
                'ratio' => $item['days'] / $base,
            ],
            array_values($daysByDepartment)
        );
    } 
}