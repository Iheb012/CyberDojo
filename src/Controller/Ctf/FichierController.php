<?php

namespace App\Controller\Ctf;

use App\Entity\CtfFichier;
use App\Service\Ctf\FichierService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Téléchargement d'un document d'épreuve. Le chemin réel reste côté serveur. */
#[IsGranted('ROLE_USER')]
final class FichierController extends AbstractController
{
    #[Route('/ctf/fichier/{id<\d+>}', name: 'app_ctf_fichier', methods: ['GET'])]
    public function telecharger(CtfFichier $fichier, FichierService $fichiers): BinaryFileResponse
    {
        $chemin = $fichiers->chemin($fichier);
        if (!is_file($chemin)) {
            throw $this->createNotFoundException('Document introuvable.');
        }

        $reponse = new BinaryFileResponse($chemin);
        $reponse->headers->set('Content-Type', $fichier->getMime() ?: 'application/octet-stream');
        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $fichier->getNomOriginal());
        $reponse->setPrivate();

        return $reponse;
    }
}
