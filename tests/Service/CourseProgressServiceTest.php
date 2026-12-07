<?php

namespace App\Tests\Service;

use App\Entity\Challenge;
use App\Entity\Course;
use App\Entity\Module;
use App\Entity\User;
use App\Service\CourseProgressService;
use App\Service\ProgressService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class CourseProgressServiceTest extends TestCase
{
    private function service(): CourseProgressService
    {
        $progress = (new \ReflectionClass(ProgressService::class))->newInstanceWithoutConstructor();

        return new CourseProgressService($this->createMock(EntityManagerInterface::class), $progress);
    }

    private function withId(object $entity, int $id): object
    {
        (new \ReflectionProperty($entity, 'id'))->setValue($entity, $id);

        return $entity;
    }

    /** @return array{0: Course, 1: list<Module>} a course of three modules, in teaching order */
    private function course(): array
    {
        $course = new Course();
        $modules = [];
        foreach ([1, 2, 3] as $i) {
            $module = $this->withId((new Module())->setTitre("M$i")->setOrdre($i), $i);
            $module->setCourse($course);
            $course->getModules()->add($module);
            $modules[] = $module;
        }

        return [$course, $modules];
    }

    private function challenge(Module $module, int $id): Challenge
    {
        $challenge = $this->withId((new Challenge())->setModule($module), $id);
        $module->getChallenges()->add($challenge);

        return $challenge;
    }

    public function testModulesOpenOneAfterTheOther(): void
    {
        [, [$m1, $m2, $m3]] = $this->course();
        $service = $this->service();
        $user = new User();

        self::assertTrue($service->isModuleUnlocked($user, $m1, []));
        self::assertFalse($service->isModuleUnlocked($user, $m2, []));
        self::assertTrue($service->isModuleUnlocked($user, $m2, [1 => true]));
        self::assertFalse($service->isModuleUnlocked($user, $m3, [1 => true]));
    }

    public function testStatesFollowTheCourseOrder(): void
    {
        [, [$m1, $m2]] = $this->course();
        $service = $this->service();
        $user = new User();
        $this->challenge($m1, 10);

        self::assertSame(CourseProgressService::AVAILABLE, $service->moduleStatus($user, $m1, [], [], [])['state']);
        self::assertSame(CourseProgressService::LOCKED, $service->moduleStatus($user, $m2, [], [], [])['state']);
        self::assertSame(1, $service->moduleStatus($user, $m1, [], [], [])['challengesTotal']);
        // Reading module 1 opens module 2.
        self::assertSame(CourseProgressService::AVAILABLE, $service->moduleStatus($user, $m2, [1 => true], [], [])['state']);
    }

    public function testChallengeWithoutModuleIsNeverGated(): void
    {
        self::assertTrue($this->service()->isChallengeAvailable(new User(), new Challenge()));
    }

    public function testModuleIsDoneOnlyWhenReadAndEverythingSolved(): void
    {
        [, [$m1]] = $this->course();
        $service = $this->service();
        $user = new User();
        $this->challenge($m1, 10);

        // Read but the challenge is not solved yet.
        $status = $service->moduleStatus($user, $m1, [1 => true], [], []);
        self::assertSame(CourseProgressService::AVAILABLE, $status['state']);
        self::assertTrue($status['completed']);
        self::assertSame(0, $status['challengesSolved']);

        // Challenge solved, no lab: the module is done.
        self::assertSame(CourseProgressService::DONE, $service->moduleStatus($user, $m1, [1 => true], [10 => true], [])['state']);

        // Challenge solved but the module was never marked as read: not done.
        self::assertSame(CourseProgressService::AVAILABLE, $service->moduleStatus($user, $m1, [], [10 => true], [])['state']);
    }

    public function testPhaseDrivesWhatTheRoomShows(): void
    {
        $base = ['state' => 'disponible', 'completed' => false, 'challengesTotal' => 2, 'challengesSolved' => 0, 'labsTotal' => 1, 'labsSolved' => 0];

        self::assertSame('verrouille', CourseProgressService::phase(['state' => 'verrouille'] + $base));
        self::assertSame('lire', CourseProgressService::phase($base));
        self::assertSame('defis', CourseProgressService::phase(['completed' => true] + $base));
        self::assertSame('defis', CourseProgressService::phase(['completed' => true, 'challengesSolved' => 1] + $base));
        self::assertSame('lab', CourseProgressService::phase(['completed' => true, 'challengesSolved' => 2] + $base));
        self::assertSame('fini', CourseProgressService::phase(['completed' => true, 'challengesSolved' => 2, 'labsSolved' => 1] + $base));
        // A module without challenge or lab is done as soon as it is read.
        self::assertSame('fini', CourseProgressService::phase(['completed' => true, 'challengesTotal' => 0, 'labsTotal' => 0] + $base));
    }
}
