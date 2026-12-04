<?php

namespace App\Controller\Ctf;

use App\Dto\CtfDraft;
use App\Dto\DefiDraft;
use App\Entity\Ctf;
use App\Entity\User;
use App\Exception\CtfException;
use App\Form\Ctf\CtfDraftType;
use App\Repository\CtfParticipationRepository;
use App\Repository\CtfRepository;
use App\Security\Voter\CtfVoter;
use App\Service\Ctf\CtfBuilder;
use App\Service\Ctf\CtfProgression;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** « Mes missions » : catalogue, entrée dans une mission et construction d'une CTF. */
#[IsGranted('ROLE_USER')]
#[Route('/ctf/missions')]
final class MissionController extends AbstractController
{
    #[Route('', name: 'app_ctf_missions', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] User $user, CtfRepository $ctfs, CtfParticipationRepository $participations): Response
    {
        $poste = $request->query->getInt('poste');

        return $this->render('ctf/missions.html.twig', [
            'section' => 'missions',
            'poste_attribue' => $poste >= 1 && $poste <= 4 ? $poste : null,
            'missions' => $ctfs->findPubliees(),
            'participations' => $participations->indexeesParCtf($user),
            'peut_construire' => $this->isGranted(CtfVoter::CONSTRUIRE),
        ]);
    }

    #[Route('/construire', name: 'app_ctf_construire', methods: ['GET', 'POST'])]
    #[IsGranted(CtfVoter::CONSTRUIRE, message: 'Terminez une mission pour débloquer la construction de CTF.')]
    public function construire(Request $request, #[CurrentUser] User $user, CtfBuilder $builder): Response
    {
        $draft = new CtfDraft();
        $draft->defis = [new DefiDraft()];
        $form = $this->createForm(CtfDraftType::class, $draft);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ctf = $builder->publier($user, $draft);
            $this->addFlash('succes', \sprintf('Mission « %s » publiée (%d pts).', $ctf->getTitre(), $ctf->totalPoints()));

            return $this->redirectToRoute('app_ctf_missions');
        }

        return $this->render('ctf/construire.html.twig', ['section' => 'missions', 'form' => $form]);
    }

    #[Route('/{id<\d+>}/entrer', name: 'app_ctf_entrer', methods: ['POST'])]
    #[IsGranted(CtfVoter::JOUER, subject: 'ctf')]
    public function entrer(Ctf $ctf, Request $request, #[CurrentUser] User $user, CtfProgression $progression): Response
    {
        if (!$this->isCsrfTokenValid('ctf_entrer', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        try {
            $participation = $progression->demarrer($user, $ctf);
        } catch (CtfException $e) {
            $this->addFlash('erreur', $e->getMessage());

            return $this->redirectToRoute('app_ctf_missions');
        }

        // L'arène ne s'ouvre que sur l'ordinateur attribué : on annonce son numéro.
        return $this->redirectToRoute('app_ctf_missions', ['poste' => $participation->getPoste()]);
    }
}
