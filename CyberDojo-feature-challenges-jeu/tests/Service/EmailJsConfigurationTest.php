<?php

namespace App\Tests\Service;

use App\Service\EmailJsInvitationSender;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Vérifie que le service lit bien les variables d'environnement EmailJS. */
final class EmailJsConfigurationTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        unset(
            $_ENV['EMAILJS_SERVICE_ID'],
            $_ENV['EMAILJS_TEMPLATE_ID'],
            $_ENV['EMAILJS_PUBLIC_KEY'],
        );
        parent::tearDown();
    }

    public function testSenderIsConfiguredFromEnvironmentVariables(): void
    {
        $_ENV['EMAILJS_SERVICE_ID'] = 'service_test';
        $_ENV['EMAILJS_TEMPLATE_ID'] = 'template_test';
        $_ENV['EMAILJS_PUBLIC_KEY'] = 'public_test';

        self::bootKernel();

        /** @var EmailJsInvitationSender $sender */
        $sender = static::getContainer()->get(EmailJsInvitationSender::class);

        self::assertTrue($sender->estConfigure(), 'Les arguments ne doivent pas être injectés à null par l’autoconfiguration.');
    }
}
