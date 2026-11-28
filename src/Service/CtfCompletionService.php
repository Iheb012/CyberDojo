<?php

namespace App\Service;

use App\Entity\Certificat;
use App\Entity\Challenge;
use App\Entity\Ctf;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use App\Enum\StatutParticipation;
use App\Enum\TypeCertificat;
use App\Repository\CertificatRepository;
use App\Repository\ChallengeRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Déclenche la délivrance du certificat lorsque toutes les épreuves d'une CTF sont terminées. */
final class CtfCompletionService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ChallengeRepository $challenges,
        private readonly CertificatRepository $certificats,
        private readonly CertificatPdfGenerator $pdf,
        private readonly string $projectDir,
    ) {
    }

    public function synchroniser(ParticipationCtf $participation): bool
    {
        $ctf = $participation->getCtf();
        if ($ctf === null || $participation->getStatut() === StatutParticipation::Terminee) {
            return false;
        }

        $defis = $this->challenges->findByCtf($ctf);
        if ($defis === []) {
            return false;
        }

        // Une équipe ne peut être certifiée qu'à partir de 2 participants.
        $equipe = $participation->getEquipe();
        if ($equipe !== null && !$equipe->estComplet($ctf)) {
            return false;
        }

        foreach ($defis as $defi) {
            if (!$this->estResolu($participation, $defi)) {
                return false;
            }
        }

        $score = array_sum(array_map(static fn (Challenge $defi): int => $defi->getPoints(), $defis));
        $participation->terminer($score);

        $certificat = $this->certificatExistant($participation, $ctf) ?? $this->creerCertificat($participation, $ctf);
        $fichier = 'certificats/'.$certificat->getCode().'.pdf';
        $certificat->setFichierPdf($fichier);
        $this->pdf->ecrire($certificat, $this->projectDir.'/public/'.$fichier);
        $this->em->flush();

        return true;
    }

    public function estResolu(ParticipationCtf $participation, Challenge $challenge): bool
    {
        if ($participation->aResolu($challenge)) {
            return true;
        }

        $equipe = $participation->getEquipe();
        if ($equipe !== null) {
            foreach ($equipe->getMembres() as $membre) {
                if ($this->aSoumissionCorrecte($membre, $challenge)) {
                    return true;
                }
            }

            return false;
        }

        $user = $participation->getUser();

        return $user !== null && $this->aSoumissionCorrecte($user, $challenge);
    }

    private function aSoumissionCorrecte(User $user, Challenge $challenge): bool
    {
        return $this->em->getRepository(\App\Entity\Soumission::class)->count([
            'user' => $user,
            'challenge' => $challenge,
            'correct' => true,
        ]) > 0;
    }

    private function certificatExistant(ParticipationCtf $participation, Ctf $ctf): ?Certificat
    {
        if ($participation->getEquipe() !== null) {
            return $this->certificats->findForCtfEquipe($participation->getEquipe(), $ctf);
        }
        if ($participation->getUser() !== null) {
            return $this->certificats->findForCtfSolo($participation->getUser(), $ctf);
        }

        return null;
    }

    private function creerCertificat(ParticipationCtf $participation, Ctf $ctf): Certificat
    {
        $certificat = (new Certificat())
            ->setType(TypeCertificat::Ctf)
            ->setCode($this->genererCode($ctf))
            ->setNomAffiche($this->nomAffiche($participation))
            ->setCtf($ctf)
            ->setEquipe($participation->getEquipe())
            ->setDestinataire($participation->getUser())
            ->setFichierPdf(null);

        $this->em->persist($certificat);

        return $certificat;
    }

    private function nomAffiche(ParticipationCtf $participation): string
    {
        $equipe = $participation->getEquipe();
        if ($equipe !== null) {
            $noms = $equipe->getNomsMembres();

            return $equipe->getNom().' — '.implode(', ', $noms);
        }

        return $participation->getNomParticipant();
    }

    private function genererCode(Ctf $ctf): string
    {
        $prefixe = mb_strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($ctf->getSlug(), 0, 8)) ?: 'CTF');

        return sprintf('CD-%s-%s', $prefixe, strtoupper(bin2hex(random_bytes(4))));
    }
}
