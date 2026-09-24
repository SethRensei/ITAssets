<?php

namespace App\Service;

use App\Entity\Assignment;
use App\Enum\DeliveryMode;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

final class MailerService
{
    private const MAX_SIZE_BYTES = 20 * 1024 * 1024; // 20 MB

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly string $appMail
    ) {
    }

    public function send(Email $email): void
    {
        // Vérification taille avant envoi
        try {
            $size = strlen($email->toString());

            if ($size > self::MAX_SIZE_BYTES) {
                throw new \RuntimeException(sprintf(
                    'Message trop volumineux : %s MB (max 20 MB)',
                    round($size / 1024 / 1024, 2)
                ));
            }
        } catch (\Throwable $e) {
            // Ignorer pour les TemplatedEmail
        }

        $this->mailer->send($email);
    }

    public function sendAssignmentNotification(
        Assignment $assignment
    ): void {

        $link = $this->urlGenerator->generate(
            'app_assign_asset_confirm',
            [
                'token' => $assignment->getValidToken(),
            ],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $trackingHtml = '';

        if (
            $assignment->getDeliveryMode() === DeliveryMode::SHIPPING
            && $assignment->getConfirmIpAddress()
        ) {
            $trackingHtml = sprintf(
                '<p><strong>Tracking :</strong> %s</p>',
                $assignment->getConfirmIpAddress()
            );
        }

        $email = (new TemplatedEmail())
            ->from($this->appMail)
            ->to($assignment->getRecipientEmail())
            ->subject('Attribution d\'un équipement')
            ->htmlTemplate(
                'emails/assignment_notification.html.twig'
            )
            ->context(
                [
                    'assignment' => $assignment,
                    'confirmationLink' => $link,
                ]
            );

        $this->mailer->send($email);
    }

    public function sendRecoveryAlert(Assignment $assignment): void
    {
        $plannedReturnAt = $assignment->getPlannedReturnAt();

        if (
            $plannedReturnAt === null
            || $assignment->getReturnedAt() !== null
            || $assignment->getRecipientEmail() === null
            || trim($assignment->getRecipientEmail()) === ''
        ) {
            throw new \InvalidArgumentException('A recovery alert requires an active assignment with a planned return date.');
        }

        $email = (new TemplatedEmail())
            ->from($this->appMail)
            ->to($assignment->getRecipientEmail())
            ->subject('Rappel de récupération d’un équipement')
            ->htmlTemplate('emails/assignment_recovery_alert.html.twig')
            ->context([
                'assignment' => $assignment,
                'plannedReturnAt' => $plannedReturnAt,
            ]);

        $this->mailer->send($email);
    }
}
