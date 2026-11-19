<?php

namespace App\Tests\Service;

use App\Entity\Assignment;
use App\Enum\DeliveryMode;
use App\Service\MailerService;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class MailerServiceTest extends TestCase
{
    public function testSendDelegatesEmailToMailer(): void
    {
        $email = (new Email())
            ->from('assets@example.test')
            ->to('user@example.test')
            ->subject('Test')
            ->text('Message de test');

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (Email $sentEmail) use ($email): bool {
                self::assertSame($email, $sentEmail);

                return true;
            }));

        $service = new MailerService(
            $mailer,
            $this->createStub(UrlGeneratorInterface::class),
            'assets@example.test',
        );

        $service->send($email);
    }

    public function testOversizedEmailIsRejectedBeforeSending(): void
    {
        $email = new class extends Email {
            public function toString(): string
            {
                return str_repeat('x', 20 * 1024 * 1024 + 1);
            }
        };

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('send');

        $service = new MailerService(
            $mailer,
            $this->createStub(UrlGeneratorInterface::class),
            'assets@example.test',
        );

        try {
            $service->send($email);
            self::fail('An oversized message must not be sent.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('max 20 MB', $exception->getMessage());
        }
    }

    public function testAssignmentNotificationSendsTemplatedEmailWithConfirmationLink(): void
    {
        $assignment = (new Assignment())
            ->setValidToken('confirm-token')
            ->setRecipientEmail('recipient@example.test')
            ->setDeliveryMode(DeliveryMode::ON_SITE);

        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects(self::once())
            ->method('generate')
            ->with(
                'app_assign_asset_confirm',
                ['token' => 'confirm-token'],
                UrlGeneratorInterface::ABSOLUTE_URL,
            )
            ->willReturn('https://assets.example.test/assignment/confirm/confirm-token');

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (TemplatedEmail $email) use ($assignment): bool {
                self::assertSame('recipient@example.test', $email->getTo()[0]->getAddress());
                self::assertSame('Attribution d\'un équipement', $email->getSubject());
                self::assertSame('emails/assignment_notification.html.twig', $email->getHtmlTemplate());
                self::assertSame($assignment, $email->getContext()['assignment']);
                self::assertSame(
                    'https://assets.example.test/assignment/confirm/confirm-token',
                    $email->getContext()['confirmationLink'],
                );

                return true;
            }));

        $service = new MailerService($mailer, $urlGenerator, 'assets@example.test');
        $service->sendAssignmentNotification($assignment);
    }
}
