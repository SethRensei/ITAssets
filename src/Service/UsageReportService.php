<?php

namespace App\Service;

use App\Entity\{MonthlyUsage, SimCard};
use App\Enum\{ReconciliationStatus, LineType};
use App\Service\LineTypeResolverService;
use App\Repository\MonthlyUsageRepository;
use Doctrine\ORM\EntityManagerInterface;

class UsageReportService
{
    
    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Fév', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai',6 => 'Juin',
        7 => 'Juillet', 8 => 'Aout', 9 => 'Sept', 10 => 'Oct',11 => 'Nov.', 12 => 'Déc.',
    ];
    private const UNASSIGNED = 'Unassigned';
    public function __construct(private MonthlyUsageRepository $repository, private EntityManagerInterface $em,
        private LineTypeResolverService $resolver, ) {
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

    /** 
     * Rapprochement massif des phone number
    *    skipped== ignorés
    */
    /**
     * @param array<array{usageId: int, simCard: ?SimCard}> $associations
     * @return array{processed: int, skipped: int, refused: int, conflicts: int, messages: string[]}
     */
    public function reconcileBulk(array $associations): array
    {
        $result = ['processed' => 0, 'skipped' => 0, 'refused' => 0, 'conflicts' => 0, 'messages' => []];

        // 1. The usages of the page, in chunks (SQL Server accepts at most 2100 parameters per query)
        $usageIds = array_values(array_unique(array_map(fn(array $a) => (int) $a['usageId'], $associations)));
        $usagesById = [];
        foreach (array_chunk($usageIds, 1000) as $chunk) {
            foreach ($this->repository->findBy(['id' => $chunk]) as $usage) {
                $usagesById[$usage->getId()] = $usage;
            }
        }

        // 2. Months already used by the chosen SIMs
        $simIds = [];
        foreach ($associations as $association) {
            if ($association['simCard']?->getId() !== null) {
                $simIds[$association['simCard']->getId()] = true;
            }
        }
        $used = $this->repository->findUsedSimPeriods(array_keys($simIds));

        // 3. Linking
        foreach ($associations as $association) {

            if (!$association['simCard']) {
                $result['skipped']++;
                continue;
            }
             if (!$association['simCard']->isReconcilable()) {
            $result['refused']++;   // not at ATR status
            continue;
            }

            $usage = $this->em->getRepository(MonthlyUsage::class)->find($association['usageId']) ?? null;

            if (!$usage || $usage->getReconciliationStatus() !== ReconciliationStatus::INEXISTENT) {

                continue;
            }

            $key = $association['simCard']->getId() . '|' . $usage->getBillingPeriod()->format('Y-m');
            if (isset($used[$key])) {
                $result['conflicts']++;
                $result['messages'][] = sprintf(
                    'SIM %s : %s est déjà rapprochée pour %s (ligne %s laissée en attente).',
                    $association['simCard']->getPhone(),
                    $usage->getBillingPeriod()->format('m/Y'),
                    $association['simCard']->getPhone(),
                    $usage->getPhoneNumber()
                );
                continue;
            }

            $usage->setSimCard($association['simCard']);
            $usage->setReconciliationStatus(ReconciliationStatus::MATCHED);
            $used[$key] = true;   // a second line for the same SIM and month in this batch is refused too
            $result['processed']++;
        }
        $this->em->flush();
        return $result;
    }

    /**
 * One decision per phone number, applied to every unmatched month of that number.
 *
 * @param array<array{phone: string, simCard: ?SimCard}> $associations
 *
 * @return array{numbers: int, linked: int, skipped: int, refused: int, conflicts: int, messages: string[]}
 */
public function reconcilePhones(array $associations): array
{
    $result = ['numbers' => 0, 'linked' => 0, 'skipped' => 0, 'refused' => 0, 'conflicts' => 0, 'messages' => []];

    // 1. Keep only valid decisions: a SIM was chosen and it is at ATR status
    $choices = [];   // normalized number => SIM
    foreach ($associations as $association) {
        $simCard = $association['simCard'];

        if (!$simCard) {
            $result['skipped']++;
            continue;
        }
        if (!$simCard->isReconcilable()) {
            $result['refused']++;
            continue;
        }

        $choices[LineTypeResolverService::normalize($association['phone'])] = $simCard;
    }
    if ($choices === []) {
        return $result;
    }

    // 2. EVERY unmatched month of these numbers, not only the months shown on the page
    $usages = $this->repository->findInexistentByPhones(array_map('strval', array_keys($choices)));

    // 3. Months already used by the chosen SIMs: one usage per SIM and per month
    $used = $this->repository->findUsedSimPeriods(
        array_values(array_unique(array_map(fn(SimCard $s) => $s->getId(), $choices)))
    );

    // Oldest month first: deterministic if two numbers target the same SIM
    usort($usages, fn(MonthlyUsage $a, MonthlyUsage $b) => $a->getBillingPeriod() <=> $b->getBillingPeriod());

    $linkedNumbers = [];
    foreach ($usages as $usage) {
        $phone = LineTypeResolverService::normalize($usage->getPhoneNumber());
        $simCard = $choices[$phone] ?? null;
        if (!$simCard) {
            continue;
        }

        $key = $simCard->getId() . '|' . $usage->getBillingPeriod()->format('Y-m');
        if (isset($used[$key])) {
            $result['conflicts']++;
            $result['messages'][] = sprintf(
                'SIM %s : %s est déjà rapprochée, le numéro %s reste en attente pour ce mois.',
                $simCard->getPhone(),
                $usage->getBillingPeriod()->format('m/Y'),
                $usage->getPhoneNumber()
            );
            continue;
        }

        $usage->setSimCard($simCard);
        $usage->setReconciliationStatus(ReconciliationStatus::MATCHED);
        $used[$key] = true;
        $linkedNumbers[$phone] = true;
        $result['linked']++;
    }

    $result['numbers'] = count($linkedNumbers);
    $this->em->flush();

    return $result;
}

    /**Service  repartition des coûts par département 
        calcul au proata */ 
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
/**
 * Méthodes de repartition par type de lignes : cellulaires/PABX 
*/
    public function generateReport(int $year): array
    {
        
        $from = new \DateTimeImmutable("$year-01-01");
        $to = new \DateTimeImmutable("$year-12-31");

        $lineTypes = [];

        foreach (LineType::cases() as $case) 
        {
            $lineTypes[$case->value] = [
                'label' => $case->getLabel(),
                'values' => array_fill(1, 12, 0.0),
                'yearly_total' => 0.0,
                'suppliers' => [],
                'phone_numbers' => [],
            ];
        }

        $monthlyTotals = array_fill(1, 12, 0.0);
        $unmatched = [ 'values' => array_fill(1, 12, 0.0), 'yearly_total' => 0.0, ];
        $grandTotal = 0.0;

        foreach ($this->repository->findCostRows($from, $to,  'reconciliationStatus::REJECTED') as $row)
         {

            $month = (int) $this->toDate($row['period'] )->format('n');
            $amount = (float) $row['bundle']+ (float) $row['extra'];

            $phoneNumber = $row['sim_phone'] ?? $row['raw_phone'];
            $lineType = $this->resolver->resolve($phoneNumber)->value;

            $supplier = $row['supplier'] ?? 'Unknown Supplier';

            $lineTypes[$lineType]['values'][$month] += $amount;
            $lineTypes[$lineType]['yearly_total'] += $amount;

            //Remplacer pour avoir le nombre de lignes par opérateur
            $numbers = LineTypeResolverService::normalize($phoneNumber);
            $lineTypes[$lineType]['phone_numbers'][ $numbers] = true;

            $lineTypes[$lineType]['suppliers'][$supplier] ??= [ 'values' => array_fill(1, 12, 0.0), 'yearly_total' => 0.0,  ];
            $lineTypes[$lineType]['suppliers'][$supplier]['values'][$month]+= $amount;
            $lineTypes[$lineType]['suppliers'][$supplier]['yearly_total'] += $amount;
            $lineTypes[$lineType]['suppliers'][$supplier]['phone_numbers'][ $numbers] = true;

            $monthlyTotals[$month] += $amount;

            $grandTotal += $amount;

            if ($row['sim_id'] === null) {
                $unmatched['values'][$month] += $amount;
                $unmatched['yearly_total'] += $amount;
            }
        }

        foreach ($lineTypes as &$lineType) {

            $lineType['line_count'] = count( $lineType['phone_numbers']);
            unset($lineType['phone_numbers']);

            foreach($lineType['suppliers'] as &$supplier)
            {
                $supplier['line_count'] = count($supplier['phone_numbers']);
                unset($supplier['phone_numbers']);
            }
            unset($supplier);

            uasort($lineType['suppliers'], fn(array $a, array $b) => $b['yearly_total'] <=>$a['yearly_total']);
        }

        unset($lineType);
        $shares = $this->distributeShares(array_map(fn(array $lineType) => $lineType['yearly_total'], $lineTypes));
        
        foreach ($lineTypes as $key => &$lineType) 
        {
            $lineType['share'] = $shares[$key] / 10;
        }

        unset($lineType);

        return [
            'year' => $year,
            'month_labels' => self::MONTH_LABELS,
            'line_types' => $lineTypes,
            'monthly_totals' => $monthlyTotals,
            'grand_total' => $grandTotal,
            'unmatched' => $unmatched,
            'share_total' => array_sum($shares) / 10,   // somme des parts, donc 100,0
            'total_lines' => array_sum( array_column($lineTypes, 'line_count') ),
        ];
    }

    private function toDate(mixed $value): \DateTimeImmutable 
    {
        return $value instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($value)
            : new \DateTimeImmutable((string) $value);
    }

    /**
     * Parts en dixièmes de pourcent, arrondies pour totaliser exactement 1000 (100.0%).
     * @param array<string, float> $totals
     * @return array<string, int>
     */
    private function distributeShares(array $totals): array
    {
        $grandTotal = array_sum($totals);

        if ($grandTotal <= 0) 
        {
            return array_fill_keys(array_keys($totals), 0);
        }

        $shares = [];
        $remainders = [];

        foreach ($totals as $key => $amount)
         {
            $rawValue = ($amount / $grandTotal) * 1000;
            $shares[$key] = (int) floor($rawValue);

            $remainders[$key] = $rawValue - $shares[$key];
        }

        $remainingUnits = 1000 - array_sum($shares);
        arsort($remainders);

        foreach (array_keys($remainders) as $key) {

            if ($remainingUnits-- <= 0) {
                break;
            }

            $shares[$key]++;
        }

         return $shares;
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