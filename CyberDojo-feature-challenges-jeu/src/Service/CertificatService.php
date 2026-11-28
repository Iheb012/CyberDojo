<?php

namespace App\Service;

use App\Entity\Certificat;
use App\Entity\Cours;
use App\Entity\Module;
use App\Entity\User;
use App\Enum\TypeCertificat;
use App\Repository\CertificatRepository;
use Doctrine\ORM\EntityManagerInterface;

final class CertificatService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CertificatRepository $certificats,
        private readonly CertificatPdfGenerator $pdf,
        private readonly string $projectDir,
    ) {
    }

    /**
     * Un seul certificat par (User, Cours), conformément aux règles métier.
     * La délivrance exige la validation effective de TOUS les modules du cours :
     * aucun certificat ne peut être attribué par un simple clic ou un appel direct.
     *
     * @param list<int> $modulesValides identifiants des modules validés par l'agent
     */
    public function delivrerPourCours(User $user, Cours $cours, array $modulesValides = []): Certificat
    {
        $modules = $cours->getModulesOrdonnes();
        $attendus = array_map(static fn (Module $module): ?int => $module->getId(), $modules);
        $attendus = array_values(array_filter($attendus, static fn ($id): bool => $id !== null));
        $fournis = array_values(array_unique(array_map('intval', $modulesValides)));
        sort($attendus);
        sort($fournis);

        if ($attendus === [] || $attendus !== $fournis) {
            throw new \LogicException('Tous les modules du cours doivent être validés avant la délivrance du certificat.');
        }

        $existant = $this->certificats->findForCours($user, $cours);
        if ($existant !== null) {
            return $existant;
        }

        $certificat = (new Certificat())
            ->setType(TypeCertificat::Cours)
            ->setCode($this->genererCode('COURS'))
            ->setNomAffiche($user->getPseudo())
            ->setDestinataire($user)
            ->setCours($cours);

        $this->em->persist($certificat);
        $this->em->flush();

        $this->pdf->ecrire($certificat, $this->projectDir.'/public/certificats/'.$certificat->getCode().'.pdf');
        $certificat->setFichierPdf('certificats/'.$certificat->getCode().'.pdf');
        $this->em->flush();

        return $certificat;
    }

    private function genererCode(string $prefixe): string
    {
        return sprintf('CD-%s-%s', $prefixe, strtoupper(bin2hex(random_bytes(4))));
    }
}
