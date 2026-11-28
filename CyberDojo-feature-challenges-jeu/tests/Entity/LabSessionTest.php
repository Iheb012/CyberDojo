<?php

namespace App\Tests\Entity;

use App\Entity\Lab;
use App\Entity\LabSession;
use App\Entity\User;
use App\Enum\StatutSession;
use PHPUnit\Framework\TestCase;

final class LabSessionTest extends TestCase
{
    public function testCapaciteLimiteLesSessionsConfirmees(): void
    {
        $lab = (new Lab())->setNom('Lab Web')->setCapacite(2);
        $premiere = (new LabSession())->setLab($lab)->setUser(new User());
        $deuxieme = (new LabSession())->setLab($lab)->setUser(new User());
        $lab->addSession($premiere)->addSession($deuxieme);

        $premiere->confirmer();
        self::assertSame(1, $lab->sessionsConfirmees());
        self::assertTrue($lab->peutConfirmer());

        $deuxieme->confirmer();
        self::assertSame(2, $lab->sessionsConfirmees());
        self::assertFalse($lab->peutConfirmer());

        $this->expectException(\LogicException::class);
        (new LabSession())->setLab($lab)->setUser(new User())->confirmer();
    }

    public function testNoteUniquementApresLaFinEtEntreZeroEtUn(): void
    {
        $session = (new LabSession())->setLab(new Lab())->setUser(new User());
        $session->confirmer();

        try {
            $session->noter(0.8);
            self::fail('Une session en cours ne doit pas être notée.');
        } catch (\LogicException) {
            self::assertNull($session->getNote());
        }

        $this->expectException(\InvalidArgumentException::class);
        $session->terminer()->noter(1.5);
    }

    public function testSessionTermineePeutEtreNotee(): void
    {
        $session = (new LabSession())->setLab(new Lab())->setUser(new User());
        $session->confirmer()->terminer(0.75);

        self::assertSame(StatutSession::Terminee, $session->getStatut());
        self::assertNotNull($session->getFin());
        self::assertSame(0.75, $session->getNote());
    }
}
