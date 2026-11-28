<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\CtfEligibility;
use App\Tests\CtfTestCase;

final class CtfEligibilityTest extends CtfTestCase
{
    public function testEligibleUserHasCompletedEveryCourseAndChallenge(): void
    {
        /** @var CtfEligibility $eligibility */
        $eligibility = static::getContainer()->get(CtfEligibility::class);
        /** @var User $eligible */
        $eligible = $this->user('elite@cyberdojo.local');

        self::assertTrue($eligibility->peutCreer($eligible));
        self::assertSame([], $eligibility->raisonsManquantes($eligible));

        $progression = $eligibility->progression($eligible);
        self::assertSame($progression['total'], $progression['terminees']);
        self::assertSame(100, $progression['pourcentage']);
    }

    public function testMemberWithoutCertificatesCannotCreateCtf(): void
    {
        /** @var CtfEligibility $eligibility */
        $eligibility = static::getContainer()->get(CtfEligibility::class);
        /** @var User $member */
        $member = $this->user('member@cyberdojo.local');

        self::assertFalse($eligibility->peutCreer($member));

        $raisons = $eligibility->raisonsManquantes($member);
        self::assertNotEmpty($raisons);
        self::assertStringContainsString('Certificat manquant', implode(' ', $raisons));
        self::assertStringContainsString('Challenge non résolu', implode(' ', $raisons));
        self::assertLessThan(100, $eligibility->progression($member)['pourcentage']);
    }
}
