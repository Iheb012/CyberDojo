<?php

namespace App\Tests\Form;

use App\Entity\Challenge;
use App\Entity\Module;
use App\Form\ChallengeType;
use PHPUnit\Framework\TestCase;

final class ChallengeTypeTest extends TestCase
{
    private const ROOMS = ['dojo', 'ctf', 'courses_lobby', 'course_web'];

    private function challenge(string $hash = 'hash'): Challenge
    {
        return (new Challenge())->setFlagHash($hash);
    }

    public function testCourseRoomsAreNotPlaceable(): void
    {
        self::assertSame(['dojo', 'ctf', 'courses_lobby'], ChallengeType::placeableRooms(self::ROOMS));
    }

    public function testNewChallengeNeedsAFlagButAnExistingOneKeepsIt(): void
    {
        self::assertArrayHasKey('flag', ChallengeType::problems($this->challenge(''), '', self::ROOMS));
        self::assertArrayNotHasKey('flag', ChallengeType::problems($this->challenge('existing-hash'), '', self::ROOMS));
        self::assertArrayNotHasKey('flag', ChallengeType::problems($this->challenge(''), 'CYBERDOJO{x}', self::ROOMS));
        self::assertArrayHasKey('flag', ChallengeType::problems($this->challenge(''), ' CYBERDOJO{x}', self::ROOMS));
    }

    public function testAttachmentMustBeALocalPathOrHttps(): void
    {
        foreach (['/uploads/a.zip', 'https://example.test/a.zip'] as $ok) {
            self::assertArrayNotHasKey('fichierJoint', ChallengeType::problems($this->challenge()->setFichierJoint($ok), '', self::ROOMS), $ok);
        }
        foreach (['javascript:alert(1)', 'http://example.test/a', '//evil.test/a', 'a.zip'] as $bad) {
            self::assertArrayHasKey('fichierJoint', ChallengeType::problems($this->challenge()->setFichierJoint($bad), '', self::ROOMS), $bad);
        }
    }

    public function testRoomPlacementRules(): void
    {
        $slotWithoutRoom = $this->challenge()->setSlot('ctf-01');
        self::assertArrayHasKey('salle', ChallengeType::problems($slotWithoutRoom, '', self::ROOMS));

        $courseRoom = $this->challenge()->setSalle('course_web')->setSlot('web-01');
        self::assertArrayHasKey('salle', ChallengeType::problems($courseRoom, '', self::ROOMS));

        $unknown = $this->challenge()->setSalle('nowhere');
        self::assertArrayHasKey('salle', ChallengeType::problems($unknown, '', self::ROOMS));

        $badSlot = $this->challenge()->setSalle('ctf')->setSlot('a b');
        self::assertArrayHasKey('slot', ChallengeType::problems($badSlot, '', self::ROOMS));

        $fine = $this->challenge()->setSalle('ctf')->setSlot('ctf-01');
        self::assertSame([], ChallengeType::problems($fine, '', self::ROOMS));
    }

    public function testRoomRulesAreSkippedForAModuleChallenge(): void
    {
        // A module challenge ignores salle/slot (the controller clears them): nothing to complain about.
        $challenge = $this->challenge()->setModule(new Module())->setSalle('course_web')->setSlot('x y');

        self::assertSame([], ChallengeType::problems($challenge, '', self::ROOMS));
    }
}
