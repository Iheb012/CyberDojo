<?php

namespace App\Tests\Entity;

use App\Entity\Lab;
use App\Entity\LabSession;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class LabSessionTest extends TestCase
{
    public function testDeadlineIsFixedByTheLabDuration(): void
    {
        $now = new \DateTimeImmutable('2026-12-07 10:00:00');
        $session = new LabSession(new User(), (new Lab())->setDureeSecondes(600), $now);

        self::assertSame('2026-12-07 10:10:00', $session->getExpiresAt()->format('Y-m-d H:i:s'));
        self::assertTrue($session->isRunning($now->modify('+599 seconds')));
        self::assertFalse($session->isRunning($now->modify('+600 seconds')));
        self::assertSame(600, $session->secondsLeft($now));
        self::assertSame(0, $session->secondsLeft($now->modify('+1 hour')));
    }

    public function testSolvedAndExpiredSessionsAreNotRunning(): void
    {
        $now = new \DateTimeImmutable('2026-12-07 10:00:00');
        $lab = (new Lab())->setDureeSecondes(600);

        $solved = (new LabSession(new User(), $lab, $now))->markSolved($now);
        self::assertSame(LabSession::SOLVED, $solved->getStatus());
        self::assertFalse($solved->isRunning($now));

        // An expired session cannot be flipped back to solved by markExpired.
        $expired = (new LabSession(new User(), $lab, $now))->markExpired($now);
        self::assertSame(LabSession::EXPIRED, $expired->getStatus());
        self::assertSame(LabSession::EXPIRED, $expired->markExpired($now)->getStatus());
    }

    public function testLabDurationHasAFloor(): void
    {
        self::assertSame(60, (new Lab())->setDureeSecondes(5)->getDureeSecondes());
    }
}
