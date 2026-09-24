<?php

namespace App\Command;

use App\Service\AssignmentReminderService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:assignments-reminders',
    description: 'Envoie les rappels de retour des équipements',
)]
class AssignmentsRemindersCommand
{
    public function __construct(
        private readonly AssignmentReminderService $assignmentReminderService,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
    ): int {
        $io->section('Traitement des rappels de retour');

        $this->assignmentReminderService->process();

        $io->success('Le traitement des rappels est terminé.');

        return Command::SUCCESS;
    }
}
