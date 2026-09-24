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
        private readonly string $appMail

    ) {
    }

    public function process(): void
    {
        $assignments = $this->assignmentRepository->findDueRecoveryAlerts();

        foreach ($assignments as $assignment) {
            $plannedReturnAt = $assignment->getPlannedReturnAt();
            $returnedAt = $assignment->getReturnedAt();
            if ($returnedAt !== null) {
                continue;
            }

            $today = new \DateTimeImmutable('today');
            $difference = $today->diff($plannedReturnAt);
            $statusDifference = $difference->invert;



            if ($difference->days === 7 && $statusDifference === 0) {
                $this->sendReminder($assignment, $difference, $statusDifference);
            }
            if ($difference->days === 3 && $statusDifference === 0) {
                $this->sendReminder($assignment, $difference, $statusDifference);
            }
            if ($difference->days === 0 && $statusDifference === 0) {
                $this->sendReminder($assignment, $difference, $statusDifference);
            }
            if ($statusDifference === 1 && $difference->days % 3 === 0) {
                $this->sendReminder($assignment, $difference, $statusDifference);
            }

        }
    }

    private function sendReminder(Assignment $assignment, $difference, $statusDifference): void
    {
        $alertReturn = $assignment->getRecoveryAlertSentAt();
        $today = new \DateTimeImmutable('today');
        if ($alertReturn !== null && $alertReturn->format('Y-m-d') === $today->format('Y-m-d')) {
            return;
        }

        $email = (new TemplatedEmail())
            ->from($this->appMail)
            ->to($assignment->getRecipientEmail())
            ->subject('Reminder: Asset Return Due')
            ->htmlTemplate('emails/assignment_recovery_alert.html.twig')
            ->context([
                'assignment' => $assignment,
                'difference' => $difference,
                'statusDifference' => $statusDifference,
                // 'confirmationLink' => $link,
            ]);

        $this->mailerService->send($email);

        $assignment->setRecoveryAlertSentAt($today);

        $this->entityManager->flush();
    }
}