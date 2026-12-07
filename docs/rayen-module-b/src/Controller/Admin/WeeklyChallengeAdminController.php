<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\DefiSemaine;
use App\Form\WeeklyChallengeType;
use App\Repository\DefiSemaineRepository;
use App\Service\WeeklyChallengeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/defi')]
#[IsGranted('ROLE_ADMIN')]
final class WeeklyChallengeAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly DefiSemaineRepository $defis,
        private readonly WeeklyChallengeService $weekly,
    ) {
    }

    #[Route('', name: 'admin_weekly_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/weekly/index.html.twig', [
            'current' => $this->weekly->current(),
            'defis' => $this->defis->findRecent(),
        ]);
    }

    #[Route('/nouveau', name: 'admin_weekly_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $defi = new DefiSemaine();
        $form = $this->createForm(WeeklyChallengeType::class, $defi);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($defi->getFin() <= $defi->getDebut()) {
                $form->get('fin')->addError(new FormError('La fin doit être postérieure au début.'));
            } elseif ($this->weekly->overlaps($defi)) {
                $form->addError(new FormError('Cette période chevauche un autre défi.'));
            } else {
                $this->em->persist($defi);
                $this->em->flush();
                $this->addFlash('success', 'Défi de la semaine enregistré. Bonus de 50 % sur la première résolution.');

                return $this->redirectToRoute('admin_weekly_index');
            }
        }

        return $this->render('admin/weekly/form.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_weekly_delete', methods: ['POST'])]
    public function delete(DefiSemaine $defi, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete-weekly'.$defi->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $this->em->remove($defi);
        $this->em->flush();
        $this->addFlash('success', 'Défi retiré. Les points déjà attribués ne sont pas recalculés.');

        return $this->redirectToRoute('admin_weekly_index');
    }
}
