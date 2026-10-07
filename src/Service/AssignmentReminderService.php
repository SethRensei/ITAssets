<?php

namespace App\Service;

use App\Entity\Assignment;
use App\Repository\AssignmentRepository;
use Doctrine\ORM\EntityManagerInterface;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;


final class AssignmentReminderService
{
    public function __construct(
        private readonly AssignmentRepository $assignmentRepository,
        private readonly MailerService $mailerService,
        private readonly EntityManagerInterface $entityManager,
        private readonly string $appMail,
        private readonly string $appMailCc,

    ) {
    }

    public function process(): void
    {
        $assignments = $this->assignmentRepository->findDueRecoveryAlerts();

        foreach ($assignments as $assignment) {
            $plannedReturnAt = $assignment->getPlannedReturnAt();
            $returnedAt = $assignment->getReturnedAt();
            if ($returnedAt !== null || $plannedReturnAt === null) {
                continue;
            }

            $today = new \DateTimeImmutable('today');
            $difference = $today->diff($plannedReturnAt);
            $statusDifference = $difference->invert;
            $reminderType = $this->resolveReminderType($difference, $statusDifference);

            if ($reminderType !== null) {
                $this->sendReminder($assignment, $difference, $statusDifference, $reminderType);
            }
        }
    }

    private function resolveReminderType(\DateInterval $difference, int $statusDifference): ?string
    {
        if ($statusDifference === 0 && $difference->days === 7) {
            return 'week';
        }

        if ($statusDifference === 0 && $difference->days === 3) {
            return 'three_days';
        }

        if ($statusDifference === 0 && $difference->days === 0) {
            return 'today';
        }

        if ($statusDifference === 1 && $difference->days % 3 === 0) {
            return 'overdue';
        }

        return null;
    }

    private function sendReminder(Assignment $assignment, \DateInterval $difference, int $statusDifference, string $reminderType): void
    {
        $alertReturn = $assignment->getRecoveryAlertSentAt();
        $today = new \DateTimeImmutable('today');
        if ($alertReturn !== null && $alertReturn->format('Y-m-d') === $today->format('Y-m-d')) {
            return;
        }

        $ccRecipients = $this->getCcRecipients();

        $email = (new TemplatedEmail())
            ->from($this->appMail)
            ->to($assignment->getRecipientEmail());

        if ($ccRecipients !== []) {
            $email = $email->cc(...$ccRecipients);
        }

        $email = $email
            ->subject($this->buildSubject($reminderType))
            ->htmlTemplate('emails/assignment_recovery_alert.html.twig')
            ->context([
                'assignment' => $assignment,
                'difference' => $difference,
                'statusDifference' => $statusDifference,
                'reminderType' => $reminderType,
            ]);

        $this->mailerService->send($email);

        $assignment->setRecoveryAlertSentAt($today);

        $this->entityManager->flush();
    }

    private function buildSubject(string $reminderType): string
    {
        return match ($reminderType) {
            'week' => 'Rappel : retour de l’équipement prévu dans 7 jours',
            'three_days' => 'Rappel : retour de l’équipement prévu dans 3 jours',
            'today' => 'Rappel : retour de l’équipement aujourd’hui',
            'overdue' => 'Rappel : retour de l’équipement en retard',
            default => 'Rappel : retour de l’équipement',
        };
    }

    private function getCcRecipients(): array
    {
        if ($this->appMailCc === '') {
            return [];
        }

        return array_values(array_filter(
            array_map(
                static fn (string $email): string => trim($email),
                preg_split('/[;,]/', $this->appMailCc) ?: []
            ),
            static fn (string $email): bool => $email !== ''
        ));
    }
}