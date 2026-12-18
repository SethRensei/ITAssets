<?php

namespace App\Service;

use App\Entity\Assignment;
use App\Entity\ConnectedApps;
use App\Entity\User;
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
        if (!$email instanceof TemplatedEmail) {
            $size = strlen($email->toString());

            if ($size > self::MAX_SIZE_BYTES) {
                throw new \RuntimeException(sprintf(
                    'Message trop volumineux : %s MB (max 20 MB)',
                    round($size / 1024 / 1024, 2)
                ));
            }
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

        $this->send($email);
    }

    public function sendApplicationAccessGranted(User $user, ConnectedApps $application): void
    {
        if (!$user->getEmail()) {
            throw new \RuntimeException('The user has no email address.');
        }

        $email = (new TemplatedEmail())
            ->from($this->appMail)
            ->to($user->getEmail())
            ->subject('Access Granted - '.$application->getName())
            ->htmlTemplate('emails/application_access_granted.html.twig')
            ->context([
                'user' => $user,
                'application' => $application,
            ]);

        $this->send($email);
    }
}
