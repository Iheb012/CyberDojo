<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Badge;
use App\Enum\BadgeConditionType;
use App\Form\BadgeType;
use App\Repository\BadgeRepository;
use App\Service\SecureUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/badges')]
#[IsGranted('ROLE_ADMIN')]
final class BadgeAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BadgeRepository $badges,
        private readonly SecureUploadService $uploads,
    ) {
    }

    #[Route('', name: 'admin_badge_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/badge/index.html.twig', [
            'badges' => $this->badges->findAllOrdered(),
        ]);
    }

    #[Route('/nouveau', name: 'admin_badge_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $badge = new Badge();

        return $this->handle($request, $badge, 'Nouveau badge', true);
    }

    #[Route('/{id}/modifier', name: 'admin_badge_edit', methods: ['GET', 'POST'])]
    public function edit(Badge $badge, Request $request): Response
    {
        return $this->handle($request, $badge, 'Modifier le badge', false);
    }

    #[Route('/{id}/supprimer', name: 'admin_badge_delete', methods: ['POST'])]
    public function delete(Badge $badge, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete-badge'.$badge->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $this->uploads->deleteBadgeImage($badge->getImage());
        $this->em->remove($badge);
        $this->em->flush();
        $this->addFlash('success', 'Badge supprimé.');

        return $this->redirectToRoute('admin_badge_index');
    }

    private function handle(Request $request, Badge $badge, string $title, bool $isNew): Response
    {
        $form = $this->createForm(BadgeType::class, $badge);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($badge->getConditionType() === BadgeConditionType::Points && ($badge->getSeuilPoints() === null)) {
                $form->get('seuilPoints')->addError(new FormError('Indique un seuil de points.'));
            } else {
                if ($badge->getConditionType() === BadgeConditionType::FirstBlood) {
                    $badge->setSeuilPoints(null);
                }
                $file = $form->get('imageFile')->getData();
                if ($file instanceof UploadedFile) {
                    $this->uploads->deleteBadgeImage($badge->getImage());
                    try {
                        $badge->setImage($this->uploads->storeBadgeImage($file));
                    } catch (\RuntimeException $exception) {
                        $form->get('imageFile')->addError(new FormError($exception->getMessage()));

                        return $this->render('admin/badge/form.html.twig', [
                            'form' => $form,
                            'title' => $title,
                            'badge' => $badge,
                        ]);
                    }
                }
                if ($isNew) {
                    $this->em->persist($badge);
                }
                $this->em->flush();
                $this->addFlash('success', 'Badge enregistré.');

                return $this->redirectToRoute('admin_badge_index');
            }
        }

        return $this->render('admin/badge/form.html.twig', [
            'form' => $form,
            'title' => $title,
            'badge' => $badge,
        ]);
    }
}
