<?php

namespace App\Controller\Ctf;

use App\Entity\User;
use App\Form\Ctf\ProfilCtfType;
use App\Service\Ctf\ProfilCtfService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** « Mon bureau » : profil du joueur, statistiques, badges. */
#[IsGranted('ROLE_USER')]
final class BureauController extends AbstractController
{
    #[Route('/ctf', name: 'app_ctf_bureau', methods: ['GET', 'POST'])]
    public function index(Request $request, #[CurrentUser] User $user, ProfilCtfService $service): Response
    {
        $profil = $service->pour($user);
        $form = $this->createForm(ProfilCtfType::class, $profil);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $service->enregistrer($profil, $form->get('photo')->getData(), (bool) $form->get('retirerPhoto')->getData());
            $this->addFlash('succes', 'Profil mis à jour.');

            return $this->redirectToRoute('app_ctf_bureau');
        }

        return $this->render('ctf/bureau.html.twig', [
            'section' => 'bureau',
            'profil' => $profil,
            'stats' => $service->statistiques($user),
            'form' => $form,
            'edition' => $form->isSubmitted(), // rouvre la fenêtre de modification si le formulaire est invalide
        ]);
    }
}
