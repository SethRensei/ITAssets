<?php

namespace App\Service; 

use App\Entity\{Asset, Assignment, MonthlyUsage, SimCard};
use App\Enum\{AssetState, SimStatutEnum, SimSituation, ReconciliationStatus, LineType};
use App\Repository\{MonthlyUsageRepository, SimCardRepository};
use App\Service\{LineTypeResolverService, UsageReportService};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class DashboardService
{
    private const STATUS_IGNORED = 'rejected';
    private const STATUS_PENDING = 'inexistent';
    private const MONTHS = ['Jan', 'Fév', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];

    //private const SUPPLIER_COLORS = ['MTN' => '#FFCC08', 'AIRTEL' => '#D40000'];
    private const SUPPLIER_COLORS = ['MTN' => '#FFD600', 'AIRTEL' => '#D50000']; //couleur foncée
    private const FALLBACK_COLORS = ['#2a78d6', '#1baf7a', '#6250d6', '#e87ba4'];

// Statuts SIM sans jaune ni rouge, réservés aux opérateurs
    private const SIM_STATUS_COLORS = ['active' => '#1baf7a', 'inactive' => '#b4b2a9', 'suspended' => '#6250d6', 'lost' => '#D40000', 'terminated' => '#ffa500',];
    private const DEPARTMENT_COLORS = [
        '#2563EB', // bleu
        '#10B981', // vert
        '#F59E0B', // orange
        '#EF4444', // rouge
        '#8B5CF6', // violet
        '#06B6D4', // cyan
        '#EC4899', // rose
        '#84CC16', // lime
        '#F97316', // orange foncé
        '#64748B', // gris bleuté
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private MonthlyUsageRepository $usages,
        private UsageReportService $repartition,
        private CacheInterface $cache,
        private SimCardRepository $sims,
        private UsageReportService $lineTypeReport,
        private LineTypeResolverService $lineTypes,
    ) {}

    public function getData(int $year, string $order = 'alpha'): array
    {
        $data = $this->cache->get(sprintf('dashboard_%d' ,$year), function (ItemInterface $item) use ($year) {
            $item->expiresAfter(600); // 10 min ; invalide après chaque import (voir plus bas)
            return $this->compute($year);
        });
        $data['activity'] = $this->recentActivity();

        //return $data;
        return $this->applyOperatorOrder($data, $order);
    }

    /**
     * Reorders the operators of the cost chart and table. 'mtn' puts MTN first, 'alpha' sorts by name.
     */
    private function applyOperatorOrder(array $data, string $order): array
    {
        $rank = static fn(string $name): array => [$order === 'mtn' && !str_contains(strtoupper($name), 'MTN'), $name];

        uksort($data['cost_by_type']['operators'], fn(string $a, string $b) => $rank($a) <=> $rank($b));

        // Series follow the table order; the sort is stable, so "Cellulaires" stays before "PABX"
        $position = array_flip(array_keys($data['cost_by_type']['operators']));
        usort($data['monthly'], fn(array $a, array $b) => ($position[$a['stack'] ?? ''] ?? 99) <=> ($position[$b['stack'] ?? ''] ?? 99));

        return $data;
    }

    /**
     * Number of SIMs by line type, classified from the SIM phone number.
     *
     * @return array{mobile: int, pabx: int}
     */
    private function simsByLineType(): array
    {
        $counts = [LineType::MOBILE->value => 0, LineType::PABX->value => 0];

        $phones = $this->em->createQueryBuilder()
            ->select('s.phone')
            ->from(SimCard::class, 's')
            ->getQuery()
            ->getSingleColumnResult();

        foreach ($phones as $phone) {
            $counts[$this->lineTypes->resolve($phone)->value]++;
        }

        return $counts;
    }

    private function compute(int $year): array
    {
        $from = new \DateTimeImmutable("$year-01-01");
        $to = new \DateTimeImmutable("$year-12-31");

    // ---========== Coûts mensuels par opérateur avec classification par type de ligne PABX/Cellulaire
        $report = $this->lineTypeReport->generateReport($year);
        $cost = $this->buildCostChart($report);
        $yearByType = $cost['by_type']['totals'];  // ['mobile' => ..., 'pabx' => ..., 'total' => ...]
        $monthTotals = $report['monthly_totals'];
        //dd($report);
        $situation = [];
        foreach (SimSituation::cases() as $case) {
            $situation[$case->value] = [
                'label' => $case->getLabel(),
                'hint' => $case->getHint(),
                'count' => $this->sims->countBySituation($case, $from, $to),
            ];
        }
        $situationChart = ['labels' => [], 'values' => [], 'keys' => []];
        foreach ([SimSituation::ASSIGNED, SimSituation::UNASSIGNED,
            SimSituation::UNASSIGNED_WITH_USAGE,
            SimSituation::INACTIVE_WITH_USAGE,
            SimSituation::ASSIGNED_INACTIVE, ] as $case) 
        {
            $situationChart['labels'][] = $case->getLabel();
            $situationChart['values'][] = $situation[$case->value]['count'];
            $situationChart['keys'][] = $case->value;
            $situationChart['colors'][] = $case->badgeColor();
        }
        //Delete
        $series = [];
        $monthTotals = array_fill(1, 12, 0.0);
        foreach ($this->usages->totalsBySupplierAndMonth($from, $to, self::STATUS_IGNORED) as $r) {
            $m = (int) $this->toDate($r['period'])->format('n');
            $total = (float) $r['total'];
            $series[$r['supplier']] ??= array_fill(1, 12, 0.0);
            $series[$r['supplier']][$m] += $total;
            $monthTotals[$m] += $total;
        }

        $latest = $this->toDate($this->usages->latestPeriod($from, $to));
        $latestMonth = $latest ? (int) $latest->format('n') : null;
        $lastCost = $latestMonth ? $monthTotals[$latestMonth] : 0.0;
        $prevCost = ($latestMonth && $latestMonth > 1) ? $monthTotals[$latestMonth - 1] : null;
        $trend = ($prevCost && $prevCost > 0) ? ($lastCost - $prevCost) / $prevCost * 100 : null;

        // ---========== Parc SIM ===========
        $simsByStatus = $this->simsByStatus();
        $activeLabel = $this->enumLabel(SimStatutEnum::ACTIVE);
        $unactiveLabel = $this->enumLabel(SimStatutEnum::INACTIVE);
        $simsByLineType = $this->simsByLineType(); 

        // --- ===== Départements (même calcul que le rapport) =========
        $table = $this->repartition->generatePivotTableForAllocation($year);
        $departments = $table['departments'];
        $unassigned = $departments['Non affecté']['yearly_total'] ?? 0.0;
        unset($departments['Non affecté']);
        uasort($departments, fn($a, $b) => $b['yearly_total'] <=> $a['yearly_total']);
        $topDepartments = array_slice(array_map(fn($d) => round($d['yearly_total']), $departments), 0, 12, true);

        // --- ========== Parc matériel ================
        $totalAssets = $this->em->getRepository(Asset::class)->count([]);
        $assignedAssets = $this->countAssignedAssets();
        $age = $this->assetAgeBuckets();

       /** =================== Dans carte Dernier Mois
        * ===== afficher le mois précédent et le + consommateur de l'année : added le 10.11.26
        */
        $bestMonth = null;
        $bestAmount = 0.0;
        $previousMonthCost = 0.0;
        $previousMonthLabel = null;
        $monthsWithUsage = [];

        foreach ($monthTotals as $month=>$amount)
        {
            if ($amount > $bestAmount) {
                $bestAmount = $amount;
                $bestMonth = $month;
            }

            if($amount > 0){
                $monthsWithUsage[$month] = $amount;
            }
        }
        
        if (count($monthsWithUsage) >= 2){
            
            $months = array_keys($monthsWithUsage);
            sort($months);

            //$lastMonth = end($months);
            $previousMonth = $months[count($months) - 2];

            $previousMonthCost = $monthTotals[$previousMonth];
            $previousMonthLabel = $previousMonth ? self::MONTHS[$previousMonth -1] : null;
           
        }
       $data['best_month'] = [
            'label' => $bestMonth ? self::MONTHS[$bestMonth -1] : null,
            'amount' => $bestAmount,
        ] ;

       $data['previous_month'] = [
            'label' => $previousMonthLabel,
            'amount' => $previousMonthCost,
        ];

        return [
            'year' => $year,
            'latest' => $latest?->format('Y-m-d'),
            'months' => self::MONTHS,
            'kpis' => [
                'total_sims' => array_sum($simsByStatus),
                'mobile_sims' => $simsByLineType['mobile'],
                'pabx_sims' => $simsByLineType['pabx'],
                'active_sims' => $simsByStatus[$activeLabel] ?? 0,
                'unactive_sims' =>$simsByStatus[$unactiveLabel]?? 0,
                'stock_sims' => $this->countStockSims(),
                'assigned_sims' => $situation['assigned']['count'],
                // 'assigned_sims' => $this->countAssignedSims(),
                'last_cost' => $lastCost,
                'trend' => $trend,
                //'year_cost' => array_sum($monthTotals),
                'year_cost' => $yearByType['total'],
                'sideInfo' => [
                    'mobile' => $yearByType['mobile'],
                    'pabx' => $yearByType['pabx'],],
                'year_cost_mobile' => $yearByType['mobile'],
                'year_cost_pabx' => $yearByType['pabx'],
                'previous_month' => $data['previous_month'],
                'best_month' => $data['best_month'],
            ],
            'monthly' => $cost['datasets'],
            'cost_by_type' => $cost['by_type'],
            'situation' => $situation,
            'situation_chart' => $situationChart,
            // 'monthly' => array_map(
            //     fn($supplier, $values) => ['label' => $supplier, 'data' => array_map('round', array_values($values)),
            //          'backgroundColor' => $this->supplierColor($supplier),],
            //     array_keys($series),
            //     $series
            // ),
            'sims_by_status' => $this->series($simsByStatus)+ ['colors' => $this->simStatusColors(array_keys($simsByStatus))],
             //'top_departments' => $this->series($topDepartments),
            //  'top_departments' => [
            //     'labels' => array_keys($topDepartments),
            //     'datasets' => [[
            //         'label' => 'Coût annuel',
            //         'data' => array_values($topDepartments),
            //         'backgroundColor' => '#2a78d6',
            //     ]],
            // ],
            'top_departments' => $this->series($topDepartments, 'Coût annuel'),
            'top_extra' => $latest ? $this->usages->topExtraCost($latest, self::STATUS_IGNORED) : [],
            'top_consumers' => $latest ? ['period' => $latest, 'rows' => $this->topConsumers($latest)] : null,
            'alerts' => [
                'pending_usages' => $this->usages->count(['reconciliationStatus' => 'self::STATUS_PENDING']),
                'pending_sim_confirmations' => $this->countPendingConfirmations('simCard'),
                'inconsistent_sims' => $this->countInconsistentSims(),
                'idle_sims' => $situation['active_without_usage']['count'],
                // 'idle_sims' => $latest ? $this->countIdleSims($latest) : 0,
                'unassigned_cost' => $unassigned,
                'unknown_numbers' => $this->countUnknownNumbers(),
                'duplicate_sims' => $this->countDuplicateSims(),
            ],
            'assets' => [
                'kpis' => [
                    'total' => $totalAssets,
                    'assigned' => $assignedAssets,
                    'unassigned' => $totalAssets - $assignedAssets,
                    'old' => $age['> 5 ans'],
                ],
                'by_state' => $this->series($this->assetsByState()),
                'by_status' => $this->series($this->assetsGroupedBy('status', 'Sans statut')),
                'by_service' => $this->series($this->assetsGroupedBy('service', 'Sans service', 8)),
                'by_model' => $this->assetsByModel(),
                'age' => $this->series($age),
                'alerts' => [
                    'pending_confirmations' => $this->countPendingConfirmations('asset'),
                    'no_service' => $this->countAssetsMissing('service'),
                    'no_serial' => $this->countAssetsMissing('serial_number'),
                    'no_location' => $this->countAssetsMissing('location'),
                    'no_acquired_at' => $this->countAssetsMissing('acquired_at'),
                ],
            ],
        ];
    }

    /**
     * Génère le graphique empilé (opérateur × type de ligne) à partir du rapport des types de lignes,
     *  garantissant que le tableau de bord et la page du rapport présentent systématiquement les mêmes montants..
     */
    private function buildCostChart(array $report): array
    {
        // Only place that reads the report keys: adapt here if generateReport() names them differently
        $matrix = [];   // operator => line type => month => amount
        foreach ($report['line_types'] as $typeKey => $type) {
            foreach ($type['suppliers'] as $operator => $data) {
                $matrix[$operator][$typeKey] = $data['values'];
            }
        }
        ksort($matrix);

        $datasets = [];
        $byOperator = [];
        $totals = ['mobile' => 0.0, 'pabx' => 0.0, 'total' => 0.0];

        foreach ($matrix as $operator => $types) {
            $color = $this->supplierColor($operator);
            $byOperator[$operator] = ['color' => $color, 'mobile' => 0.0, 'pabx' => 0.0, 'total' => 0.0];

            foreach (LineType::cases() as $case) {
                $values = $types[$case->value] ?? array_fill(1, 12, 0.0);
                $sum = array_sum($values);

                $byOperator[$operator][$case->value] = $sum;
                $byOperator[$operator]['total'] += $sum;
                $totals[$case->value] += $sum;
                $totals['total'] += $sum;

                if ($sum <= 0.0) {
                    continue;
                }

                // Same hue per operator: solid for mobile, lighter for PABX stacked above
                $datasets[] = [
                    'label' => sprintf('%s — %s', $operator, $case->getLabel()),
                    'stack' => $operator,  //une pile par opérateur : barres côte à côte, cellulaires & PABX empilés dedans
                    'data' => array_map(fn(float $v) => (int) round($v), array_values($values)),   // real FCFA, not millions
                    'backgroundColor' => $this->lineTypeColor($operator, $case),
                  //  'backgroundColor' => $case === LineType::PABX ? $this->tint($color, 0.45) : $color,
                    // 'backgroundColor' => $case === LineType::PABX ? $this->tint($color, 0.55) : $color,
                    'borderColor' => '#ffffff',
                    'borderWidth' => 1,
                    'borderRadius' => 3,
                ];
            }
        }

        return ['datasets' => $datasets, 'by_type' => ['operators' => $byOperator, 'totals' => $totals]];
    }
    // private function tint(string $hex, float $ratio): string
    // {
    //     [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');
    //     //$mix = static fn(int $c): int => (int) round($c + (255 - $c) * $ratio);
    //      $mix = static fn(int $c): int => (int) round($c * (1 - $ratio));

    //     return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
    // }
    
    /** Autre manière de définir les couleurs */
   private function lineTypeColor( string $supplier, LineType $type): string 
   {

        $supplier = strtoupper(trim($supplier));

        if (str_contains($supplier, 'MTN')) {
            return match ($type) {
                LineType::MOBILE => '#FFD500', // jaune fort
                LineType::PABX => '#FFFF30',   // jaune foncé
            };
        }

        if (str_contains($supplier, 'AIRTEL')) {
            return match ($type) {
                LineType::MOBILE => '#D50000', // rouge fort
                LineType::PABX => '#ff0000',   // rouge foncé  #8C0000
            };
        }

        return '#6B7280';
    }

    
    /** @return array<string, int> libellé du statut => nombre de SIM */
    private function simsByStatus(): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('s.sim_status AS status', 'COUNT(s.id) AS total')
            ->from(SimCard::class, 's')
            ->groupBy('s.sim_status')
            ->getQuery()->getResult();

        $out = [];
        foreach ($rows as $r) {
            $enum = $r['status'] instanceof SimStatutEnum ? $r['status'] : SimStatutEnum::from($r['status']);
            $out[$this->enumlabel($enum)] = (int) $r['total'];
        }
        return $out;
    }


    /** SIM affectable (selon l'enum ) sans affectation en cours. */
    private function countStockSims(): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(s.id)')
            ->from(SimCard::class, 's')
            ->leftJoin('s.assignments', 'a', 'WITH', 'a.returned_at IS NULL')
            ->andWhere('s.sim_status IN (:statuses)')
            ->andWhere('a.id IS NULL')
            ->setParameter('statuses',  array_map(fn(SimStatutEnum $s) => $s->value, SimStatutEnum::statutsAffectables()))
            ->getQuery()->getSingleScalarResult();
    }

    /** Remises envoyées par lien et non confirmées. $target : 'asset' ou 'simCard'. */
    private function countPendingConfirmations(string $target): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(a.id)')
            ->from(Assignment::class, 'a')
             ->andWhere('a.' . $target . ' IS NOT NULL')   // $target vient du code appelant, jamais de la requête HTTP
            ->andWhere('a.returned_at IS NULL')
            ->andWhere('a.valid_token IS NOT NULL')
            ->andWhere('a.is_confirmed IS NULL OR a.is_confirmed = :no')
            ->setParameter('no', false)
            ->getQuery()->getSingleScalarResult();
    }

    /** SIM perdue ou résiliée qui a encore une affectation ouverte. */
    private function countInconsistentSims(): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(DISTINCT s.id)')
            ->from(SimCard::class, 's')
            ->join('s.assignments', 'a', 'WITH', 'a.returned_at IS NULL')
            ->andWhere('s.sim_status IN (:bad)')
            ->setParameter('bad', [SimStatutEnum::LOST->value, SimStatutEnum::TERMINATED->value])
            ->getQuery()->getSingleScalarResult();
    }

    private function toDate(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        return $value instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($value)
            : new \DateTimeImmutable((string) $value);
    }

/** ============== FOR ASSETS ================== */
        private function enumLabel(\UnitEnum $enum): string
    {
        foreach (['getLabel', 'label'] as $method) {
            if (method_exists($enum, $method)) {
                return $enum->$method();
            }
        }
        return $enum->name; // repli : nom du cas
    }


    //Nouvelle methode de series pour conformite avec chart_controller.js
    /**
 * @return array{
 *     labels: array,
 *     datasets: array
 * }
 */
    private function series(array $assoc, string $label = 'Valeur'): array 
    {
         
        $colors = [];

          foreach (array_values($assoc) as $index => $value) {
            $colors[] = self::DEPARTMENT_COLORS[
                $index % count(self::DEPARTMENT_COLORS)
            ];
        }
        return [
            'labels' => array_keys($assoc),
            'datasets' => [[
                'label' => $label,
                'data' => array_values($assoc),
                'backgroundColor' => $colors,
                 'borderRadius' => 4,
                'borderWidth' => 0,
            ]],
        ];
    }

    private function assetsByState(): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('a.state AS state', 'COUNT(a.id) AS total')
            ->from(Asset::class, 'a')
            ->groupBy('a.state')
            ->getQuery()->getResult();

        $out = [];
        foreach ($rows as $r) {
            $state = $r['state'] instanceof AssetState ? $r['state'] : AssetState::from($r['state']);
            $out[$this->enumLabel($state)] = (int) $r['total'];
        }
        arsort($out);
        return $out;
    }

    /** @param 'status'|'service' $relation */
    private function assetsGroupedBy(string $relation, string $fallback, int $limit = 0): array
    {
        $field = match ($relation) {
            'status' => 'label',
            'service' => 'name',
            default =>'name',
        };

        $queryBuilder = $this->em->createQueryBuilder()
            ->select("r.$field AS label", 'COUNT(a.id) AS total')
            ->from(Asset::class, 'a');

        if ($relation === 'service') {
            $queryBuilder
                ->leftJoin('a.created_by', 'creator')
                ->leftJoin('creator.service', 'r');
        } else {
            $queryBuilder->leftJoin('a.' . $relation, 'r');
        }

        $rows = $queryBuilder
            ->groupBy("r.id, r.$field")
            ->getQuery()
            ->getResult();

        $out = [];
        foreach ($rows as $r) {
            $label = $r['label'] ?? $fallback;
            $out[$label] = ($out[$label] ?? 0) + (int) $r['total'];
        }
        arsort($out);

        return $limit > 0 ? array_slice($out, 0, $limit, true) : $out;
    }

    private function assetAgeBuckets(): array
    {
        $dates = $this->em->createQueryBuilder()
            ->select('a.acquired_at')
            ->from(Asset::class, 'a')
            ->andWhere('a.acquired_at IS NOT NULL')
            ->getQuery()->getSingleColumnResult();

        $buckets = ['< 1 an' => 0, '1 à 3 ans' => 0, '3 à 5 ans' => 0, '> 5 ans' => 0];
        $today = new \DateTimeImmutable('today');

        foreach ($dates as $date) {
            $date = $date instanceof \DateTimeInterface ? $date : new \DateTimeImmutable((string) $date);
            $years = $date->diff($today)->y;
            $key = match (true) {
                $years < 1 => '< 1 an',
                $years < 3 => '1 à 3 ans',
                $years < 5 => '3 à 5 ans',
                default => '> 5 ans',
            };
            $buckets[$key]++;
        }

        return $buckets;
    }

    private function countAssignedAssets(): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(DISTINCT a.id)')
            ->from(Asset::class, 'a')
            ->join('a.assignments', 'x', 'WITH', 'x.returned_at IS NULL')
            ->getQuery()->getSingleScalarResult();
    }
/** =========== Des nouvelles méthodes ==========  */
    private function countAssetsMissing(string $field): int
    {
        if ($field === 'service') {
            return (int) $this->em->createQueryBuilder()
                ->select('COUNT(a.id)')
                ->from(Asset::class, 'a')
                ->leftJoin('a.created_by', 'creator')
                ->leftJoin('creator.service', 'service')
                ->andWhere('service.id IS NULL')
                ->getQuery()
                ->getSingleScalarResult();
        }

        return $this->em->getRepository(Asset::class)->count([$field => null]);
    }

    private function supplierColor(string $name): string
    {
        $key = strtoupper(trim($name));
        foreach (self::SUPPLIER_COLORS as $needle => $color) {
            if (str_contains($key, $needle)) {   // "MTN CONGO", "Airtel Congo"…
                return $color;
            }
        }
        return self::FALLBACK_COLORS[crc32($key) % count(self::FALLBACK_COLORS)];
    }

    private function simStatusColors(array $labels): array
    {
        $byLabel = [];
        foreach (SimStatutEnum::cases() as $case) {
            $byLabel[$this->enumLabel($case)] = self::SIM_STATUS_COLORS[$case->value] ?? '#fac83e';
        }
        return array_map(fn(string $l) => $byLabel[$l] ?? '#fac83e', $labels);
    }

    /** Numéros distincts absents du parc (une consommation = un numéro × un mois). */
    private function countUnknownNumbers(): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(DISTINCT u.phoneNumber)')
            ->from(MonthlyUsage::class, 'u')
            ->andWhere('u.reconciliationStatus = :s')
            ->setParameter('s', self::STATUS_PENDING)
            ->getQuery()->getSingleScalarResult();
    }

    /** Numéros qui existent plusieurs fois dans le parc une fois normalisés. */
    private function countDuplicateSims(): int
    {
        $phones = $this->em->createQueryBuilder()
            ->select('s.phone')->from(SimCard::class, 's')
            ->getQuery()->getSingleColumnResult();

        $counts = [];
        foreach ($phones as $phone) {
            $digits = preg_replace('/\D/', '', (string) $phone);
            if ($digits === '') {
                continue;
            }
            $key = str_pad(substr($digits, -9), 9, '0', STR_PAD_LEFT);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return count(array_filter($counts, fn(int $c) => $c > 1));
    }

    private function assetsByModel(int $top = 5): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('m.name AS label', 'COUNT(DISTINCT a.id) AS total', 'COUNT(DISTINCT x.id) AS assigned')
            ->from(Asset::class, 'a')
            ->leftJoin('a.model', 'm')
            ->leftJoin('a.assignments', 'x', 'WITH', 'x.returned_at IS NULL')
            ->groupBy('m.id, m.name')
            ->getQuery()->getResult();

        usort($rows, fn($a, $b) => (int) $b['total'] <=> (int) $a['total']);

        $head = array_slice($rows, 0, $top);
        $tail = array_slice($rows, $top);
        if ($tail) {
            $head[] = [
                'label' => 'Autres modèles',
                'total' => array_sum(array_map('intval', array_column($tail, 'total'))),
                'assigned' => array_sum(array_map('intval', array_column($tail, 'assigned'))),
            ];
        }

        return [
            'labels' => array_map(fn($r) => $r['label'] ?? 'Sans modèle', $head),
            'assigned' => array_map(fn($r) => (int) $r['assigned'], $head),
            'available' => array_map(fn($r) => (int) $r['total'] - (int) $r['assigned'], $head),
        ];
    }

    private function topConsumers(\DateTimeImmutable $period): array
    {
        $fetch = function (string $field) use ($period): array {

          return  $this->em->createQueryBuilder()
            ->select('u.id AS id', 'sc.id AS sim_id', 'sc.phone AS phone', 's.name AS supplier',
                    'u.offerName AS offer', 'u.bundleCost AS bundle', 'u.otherCost AS extra')
            ->addSelect('(' . MonthlyUsageRepository::total('u') . ') AS HIDDEN total_calc')
            ->from(MonthlyUsage::class, 'u')
            ->join('u.simCard', 'sc')
            ->join('u.supplier', 's')
            ->andWhere('u.billingPeriod = :period')
            ->andWhere('u.reconciliationStatus = :ok')
            ->setParameter('period', $period)
            ->setParameter('ok', ReconciliationStatus::MATCHED)
            ->orderBy($field, 'DESC')
            ->setMaxResults(10)
             ->getQuery()
             ->getArrayResult();
        };

        $rows = [];
        foreach ([...$fetch('u.otherCost'), ...$fetch('total_calc')] as $r) {
            $rows[$r['id']] = $r;
        }
        if (!$rows) {
            return [];
        }

        $simIds = array_values(array_unique(array_column($rows, 'sim_id')));
        $start = $period->modify('first day of this month')->setTime(0, 0);
        $end = $period->modify('last day of this month')->setTime(23, 59, 59);

        // Porteur du mois : l'affectation qui occupe le plus de jours
        $assignments = $this->em->createQueryBuilder()
            ->select('a')->from(Assignment::class, 'a')
            ->andWhere('IDENTITY(a.simCard) IN (:ids)')
            ->andWhere('a.assigned_at <= :end')
            ->andWhere('a.returned_at IS NULL OR a.returned_at >= :start')
            ->setParameter('ids', $simIds)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()->getResult();

        $holders = [];
        foreach ($assignments as $assignment)
         {
            $simId = $assignment->getSimCard()->getId();
            $days = $this->overlapDays($assignment, $start, $end);
            if ($days > ($holders[$simId]['days'] ?? 0)) {
                $holders[$simId] = ['days' => $days, 'assignment' => $assignment,];
            }
        }

        // Total du mois précédent, pour l'évolution
        $previous = [];
        $previousRows = $this->em->createQueryBuilder()
            ->select('IDENTITY(u.simCard) AS sim_id', 'u.otherCost AS bundle', 'u.bundleCost  AS extra')
            ->from(MonthlyUsage::class, 'u')
            ->andWhere('u.billingPeriod = :previousPeriod')
            ->andWhere('u.reconciliationStatus = :ok')
            ->andWhere('IDENTITY(u.simCard) IN (:ids)')
            ->setParameter('previousPeriod', $period->modify('first day of previous month'))
            ->setParameter('ok', ReconciliationStatus::MATCHED)
            ->setParameter('ids', $simIds)
            ->getQuery()->getArrayResult();

        foreach ($previousRows as $p) {
            $previous[(int) $p['sim_id']] = (float) $p['bundle'] + (float) $p['extra'];
        }

        return array_values(array_map(function (array $r) use ($holders, $previous): array {
            $holder = $holders[$r['sim_id']]['assignment'] ?? null;
            $bundle = (float) $r['bundle'];
            $extra = (float) $r['extra'];
            $total = $bundle + $extra;
            $previousTotal = $previous[$r['sim_id']] ?? null;
            
            return [
                'phone' => $r['phone'],
                'offer' => $r['offer'],
                'user' => $holder?->getAssignedTo() ?? 'Unassigned',
                'department' => $holder?->getDepartment() ?: '—',
                'supplier' => $r['supplier'],
                'color' => $this->supplierColor($r['supplier']),
                'bundle' => (float) $r['bundle'],
                'extra' => (float) $r['extra'],
                'total' => $total,
                'delta' => ($previousTotal && $previousTotal > 0) ? round(($total - $previousTotal) / $previousTotal * 100, 1) : null,
            ];
        }, $rows));
    }

    private function overlapDays(Assignment $a, \DateTimeImmutable $start, \DateTimeImmutable $end): int
    {
        $from = max($a->getAssignedAt(), $start);
        $to = $a->getReturnedAt() ? min($a->getReturnedAt(), $end) : $end;

        return $from > $to ? 0 : (int) $from->diff($to)->days + 1;
    }

    /** ========= Activités récentes =========== */
    public function recentActivity(int $limit = 8): array
    {
        $events = [];

        foreach ($this->em->getRepository(Assignment::class)->findBy([], ['created_at' => 'DESC'], 5) as $a) 
        {
            $what = $a->getSimCard()
                ? 'SIM ' . $a->getSimCard()->getPhone() . ' affectée à'
                : ($a->getAsset()?->getName() ?? 'Asset') . ' remis à';
            $events[] = $this->event('fa-user',
                sprintf('%s %s%s', $what, $a->getAssignedTo(), $a->getDepartment() ? ' (' . $a->getDepartment() . ')' : ''),
                $a->getCreatedBy()?->getUserIdentifier() ?? '—',
                $a->getCreatedAt());
        }

        $returned = $this->em->createQueryBuilder()
            ->select('a')->from(Assignment::class, 'a')
            ->andWhere('a.returned_at IS NOT NULL')
            ->orderBy('a.returned_at', 'DESC')
            ->setMaxResults(4)
            ->getQuery()->getResult();

        foreach ($returned as $a) {
            $what = $a->getSimCard() ? 'SIM ' . $a->getSimCard()->getPhone() : ($a->getAsset()?->getName() ?? 'Asset');
            $events[] = $this->event('fa-rotate-left',
                sprintf('Retour de %s · %s', $what, $a->getAssignedTo()),
                $a->getDepartment() ?: '—',
                $a->getReturnedAt(), true);   // le retour n'a qu'une date, pas d'heure
        }

        foreach ($this->em->getRepository(SimCard::class)->findBy([], ['created_at' => 'DESC'], 3) as $s) {
            $events[] = $this->event('fa-plus', 'Nouvelle SIM ' . $s->getPhone() . ' enregistrée',
                $s->getCreatedBy()?->getUserIdentifier() ?? '—', $s->getCreatedAt());
        }

        foreach ($this->em->getRepository(Asset::class)->findBy([], ['created_at' => 'DESC'], 3) as $x) {
            $events[] = $this->event('fa-laptop',
                sprintf('Nouvel asset %s%s', $x->getName(), $x->getTag() ? ' (' . $x->getTag() . ')' : ''),
                $x->getCreatedBy()?->getUserIdentifier() ?? '—', $x->getCreatedAt());
        }

        usort($events, fn($a, $b) => $b['at'] <=> $a['at']);

        return array_slice($events, 0, $limit);
    }

    private function event(string $icon, string $title, string $meta, \DateTimeImmutable $at, bool $dateOnly = false): array
    {
        return ['icon' => $icon, 'title' => $title, 'meta' => $meta, 'at' => $at, 'ago' => $this->ago($at, $dateOnly)];
    }

    private function ago(\DateTimeImmutable $date, bool $dateOnly = false): string
    {
        $now = new \DateTimeImmutable();
        $days = (int) $date->setTime(0, 0)->diff($now->setTime(0, 0))->days;

        if (!$dateOnly && $days === 0) {
            $s = max(0, $now->getTimestamp() - $date->getTimestamp());
            return match (true) {
                $s < 60 => "à l'instant",
                $s < 3600 => 'il y a ' . intdiv($s, 60) . ' min',
                default => 'il y a ' . intdiv($s, 3600) . ' h',
            };
        }

        $time = $dateOnly ? '' : ' · ' . $date->format('H:i');

        return match (true) {
            $days === 0 => "aujourd'hui",
            $days === 1 => 'hier' . $time,
            $days < 7 => 'il y a ' . $days . ' jours',
            default => 'le ' . $date->format('d/m/Y'),
        };
    }
}