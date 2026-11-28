<?php

namespace App\Controller;

use App\Entity\Certificat;
use App\Entity\User;
use App\Security\Voter\CtfVoter;
use App\Service\CertificatPdfGenerator;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CertificatController extends AbstractController
{
    public function __construct(
        private readonly CertificatPdfGenerator $pdf,
        private readonly string $projectDir,
    ) {
    }

    #[Route('/certificats/{code}', name: 'app_certificat_show')]
    public function show(#[MapEntity(mapping: ['code' => 'code'])] Certificat $certificat): Response
    {
        $this->verifierAcces($certificat);

        return $this->render('certificat/show.html.twig', ['certificat' => $certificat]);
    }

    #[Route('/certificats/{code}/pdf', name: 'app_certificat_pdf')]
    public function pdf(#[MapEntity(mapping: ['code' => 'code'])] Certificat $certificat): Response
    {
        $this->verifierAcces($certificat);

        $contenu = $this->pdf->contenu($certificat, $this->projectDir);

        return new Response($contenu, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="%s.pdf"', $certificat->getCode()),
        ]);
    }

    private function verifierAcces(Certificat $certificat): void
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if ($user === null) {
            throw $this->createAccessDeniedException('Connectez-vous pour consulter ce certificat.');
        }

        $equipe = $certificat->getEquipe();
        if ($equipe !== null) {
            // Certificat d'équipe : membres de l'équipe, administrateurs ou agents autorisés sur la CTF.
            if ($equipe->contient($user) || $user->estAdmin()) {
                return;
            }
            if ($certificat->getCtf() !== null) {
                $this->denyAccessUnlessGranted(CtfVoter::VIEW, $certificat->getCtf());

                return;
            }

            throw $this->createAccessDeniedException('Ce certificat d\'équipe ne vous est pas accessible.');
        }

        // Certificat individuel (cours ou CTF solo) : destinataire ou administrateur uniquement.
        if (!$user->estAdmin() && $certificat->getDestinataire() !== $user) {
            throw $this->createAccessDeniedException('Ce certificat ne vous appartient pas.');
        }
    }
}
