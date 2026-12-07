<?php

namespace App\Tests\Service;

use App\Entity\Lab;
use App\Entity\LabSession;
use App\Entity\User;
use App\Service\FlagChecker;
use App\Service\LabService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class LabServiceTest extends TestCase
{
    private function service(): LabService
    {
        return new LabService($this->createMock(EntityManagerInterface::class), new FlagChecker(), 'test-secret', 1);
    }

    private function session(int $userId, int $labId, int $sessionId, ?string $scenario = null): LabSession
    {
        $user = new User();
        $lab = (new Lab())->setScenario($scenario);
        foreach ([[$user, $userId], [$lab, $labId]] as [$entity, $id]) {
            $property = new \ReflectionProperty($entity, 'id');
            $property->setValue($entity, $id);
        }
        $session = new LabSession($user, $lab);
        (new \ReflectionProperty($session, 'id'))->setValue($session, $sessionId);

        return $session;
    }

    public function testSessionFlagIsStableAndPerSession(): void
    {
        $service = $this->service();
        $a = $this->session(1, 2, 3);

        self::assertSame($service->sessionFlag($a), $service->sessionFlag($a));
        self::assertMatchesRegularExpression('/^CYBERDOJO\{lab_[0-9a-f]{16}\}$/', $service->sessionFlag($a));
        // Another player, another lab or another attempt gets another flag: a shared flag is useless.
        self::assertNotSame($service->sessionFlag($a), $service->sessionFlag($this->session(9, 2, 3)));
        self::assertNotSame($service->sessionFlag($a), $service->sessionFlag($this->session(1, 8, 3)));
        self::assertNotSame($service->sessionFlag($a), $service->sessionFlag($this->session(1, 2, 4)));
    }

    public function testScenarioReceivesTheSessionFlagAndDefaults(): void
    {
        $service = $this->service();
        $session = $this->session(1, 2, 3, json_encode(['files' => ['/a.txt' => 'x {{FLAG}} y']]));

        $scenario = $service->scenarioFor($session);

        self::assertSame('x '.$service->sessionFlag($session).' y', $scenario['files']['/a.txt']);
        self::assertSame('student', $scenario['user']);
        self::assertSame([], $scenario['commands']);
    }

    public function testBrokenScenarioFallsBackToAnEmptyOne(): void
    {
        $scenario = $this->service()->scenarioFor($this->session(1, 2, 3, '{not json'));

        self::assertSame([], $scenario['files']);
    }
}
