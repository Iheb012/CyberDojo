<?php

namespace App\Controller\Ctf;

use App\Entity\Equipe;
use App\Entity\User;
use App\Exception\CtfException;
use App\Form\Ctf\CodeInvitationType;
use App\Form\Ctf\EquipeType;
use App\Repository\EquipeRepository;
use App\Service\Ctf\EquipeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** « Mon équipe » : consulter, créer, rejoindre, inviter et quitter. */
#[IsGranted('ROLE_USER')]
#[Route('/ctf/equipe')]
final class EquipeController extends AbstractController
{
    public function __construct(private readonly EquipeService $service)
    {
    }

    #[Route('', name: 'app_ctf_equipe', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, EquipeRepository $equipes): Response
    {
        return $this->vue($user, $equipes, $this->createForm(EquipeType::class, new Equipe()), $this->createForm(CodeInvitationType::class));
    }

    #[Route('/creer', name: 'app_ctf_equipe_creer', methods: ['POST'])]
    public function creer(Request $request, #[CurrentUser] User $user, EquipeRepository $equipes): Response
    {
        $form = $this->createForm(EquipeType::class, new Equipe());
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $equipe = $this->service->creer($user, $form->getData());
                $this->addFlash('succes', \sprintf('Équipe « %s » créée. Code d’invitation : %s', $equipe->getNom(), $equipe->getCodeInvitation()));

                return $this->redirectToRoute('app_ctf_equipe');
            } catch (CtfException $e) {
                $this->addFlash('erreur', $e->getMessage());

                return $this->redirectToRoute('app_ctf_equipe');
            }
        }

        return $this->vue($user, $equipes, $form, $this->createForm(CodeInvitationType::class), 'creer');
    }

    #[Route('/rejoindre', name: 'app_ctf_equipe_rejoindre_code', methods: ['POST'])]
    public function rejoindreParCode(Request $request, #[CurrentUser] User $user, EquipeRepository $equipes): Response
    {
        $form = $this->createForm(CodeInvitationType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            return $this->agir(fn () => $this->service->rejoindreParCode($user, (string) $form->get('code')->getData()), 'Vous avez rejoint l’équipe.');
        }

        return $this->vue($user, $equipes, $this->createForm(EquipeType::class, new Equipe()), $form, 'rejoindre');
    }

    #[Route('/rejoindre/{id<\d+>}', name: 'app_ctf_equipe_rejoindre', methods: ['POST'])]
    public function rejoindre(Equipe $equipe, Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->verifierCsrf($request, 'ctf_equipe');

        return $this->agir(fn () => $this->service->rejoindre($user, $equipe), \sprintf('Vous avez rejoint « %s ».', $equipe->getNom()));
    }

    #[Route('/quitter', name: 'app_ctf_equipe_quitter', methods: ['POST'])]
    public function quitter(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->verifierCsrf($request, 'ctf_equipe');

        return $this->agir(fn () => $this->service->quitter($user), 'Vous avez quitté l’équipe.');
    }

    #[Route('/code', name: 'app_ctf_equipe_code', methods: ['POST'])]
    public function regenererCode(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->verifierCsrf($request, 'ctf_equipe');
        $equipe = $this->service->equipeDe($user);
        if (null === $equipe) {
            $this->addFlash('erreur', 'Vous n’êtes dans aucune équipe.');

            return $this->redirectToRoute('app_ctf_equipe');
        }

        return $this->agir(function () use ($user, $equipe): void {
            $this->service->regenererCode($user, $equipe);
        }, 'Nouveau code d’invitation généré.');
    }

    private function vue(User $user, EquipeRepository $equipes, $formCreer, $formCode, ?string $ouvrir = null): Response
    {
        $equipe = $this->service->equipeDe($user);

        return $this->render('ctf/equipe.html.twig', [
            'section' => 'equipe',
            'equipe' => $equipe,
            'rang_equipe' => null === $equipe ? null : $equipes->rang($equipe),
            'moi' => $user,
            'ouvertes' => $equipes->findOuvertes(),
            'form_creer' => $formCreer,
            'form_code' => $formCode,
            'ouvrir' => $ouvrir,
        ]);
    }

    private function agir(callable $action, string $succes): RedirectResponse
    {
        try {
            $action();
            $this->addFlash('succes', $succes);
        } catch (CtfException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('app_ctf_equipe');
    }

    private function verifierCsrf(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
