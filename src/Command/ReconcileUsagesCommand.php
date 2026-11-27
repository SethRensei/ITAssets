<?php

namespace App\Command;

use App\Repository\SimCardRepository;
use App\Service\UsageReconciliationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:usage:reconcile', description: 'Links unmatched usages to reconcilable (ATR) SIMs')]
final class ReconcileUsagesCommand extends Command
{
    public function __construct(
        private SimCardRepository $sims,
        private UsageReconciliationService $reconciler,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $summary = $this->reconciler->reconcileSims(
            $this->sims->createReconcilableQueryBuilder('s')->getQuery()->getResult()
        );

        $io->success(sprintf('%d liées, %d conflits, %d ambiguës.', $summary['linked'], $summary['conflicts'], $summary['ambiguous']));
        foreach (array_slice($summary['messages'], 0, 20) as $message) {
            $io->writeln(' - ' . $message);
        }

        return Command::SUCCESS;
    }
}