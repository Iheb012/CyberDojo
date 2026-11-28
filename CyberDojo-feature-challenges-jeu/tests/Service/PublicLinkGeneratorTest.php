<?php

namespace App\Tests\Service;

use App\Service\PublicLinkGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** Les liens envoyés par e-mail doivent rester ouvrables depuis un téléphone. */
final class PublicLinkGeneratorTest extends TestCase
{
    public function testPublicUrlMakesTheInvitationLinkAccessibleFromMobile(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator
            ->expects(self::once())
            ->method('generate')
            ->with(
                'app_invitation_accept',
                ['token' => 'abc123'],
                UrlGeneratorInterface::ABSOLUTE_PATH,
            )
            ->willReturn('/invitation/accept?token=abc123');

        $generator = new PublicLinkGenerator($urlGenerator, 'http://192.168.100.33:8000/');

        self::assertSame(
            'http://192.168.100.33:8000/invitation/accept?token=abc123',
            $generator->absolute('app_invitation_accept', ['token' => 'abc123']),
        );
    }

    public function testRequestHostIsUsedWhenNoPublicUrlIsConfigured(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator
            ->expects(self::once())
            ->method('generate')
            ->with('app_invitation_accept', ['token' => 'abc123'], UrlGeneratorInterface::ABSOLUTE_URL)
            ->willReturn('http://localhost/invitation/accept?token=abc123');

        $generator = new PublicLinkGenerator($urlGenerator);

        self::assertSame(
            'http://localhost/invitation/accept?token=abc123',
            $generator->absolute('app_invitation_accept', ['token' => 'abc123']),
        );
    }
}
