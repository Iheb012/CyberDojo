<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Soumission;
use App\Form\SubmissionFilterType;
use App\Repository\ChallengeRepository;
use App\Repository\SoumissionRepository;
use App\Service\FlagChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/soumissions')]
#[IsGranted('ROLE_ADMIN')]
final class SubmissionAdminController extends AbstractController
{
    #[Route('', name: 'admin_submission_index', methods: ['GET'])]
    public function index(Request $request, SoumissionRepository $soumissions, ChallengeRepository $challenges): Response
    {
        $choices = [];
        foreach ($challenges->findBy([], ['titre' => 'ASC']) as $challenge) {
            $choices[$challenge->getTitre()] = $challenge->getId();
        }

        $form = $this->createForm(SubmissionFilterType::class, null, ['challenges' => $choices]);
        $form->handleRequest($request);
        $pseudo = null;
        $challengeId = null;
        if ($form->isSubmitted() && $form->isValid()) {
            $pseudo = trim((string) $form->get('pseudo')->getData());
            $selected = $form->get('challenge')->getData();
            $challengeId = is_numeric($selected) ? (int) $selected : null;
        }

        return $this->render('admin/submission/index.html.twig', [
            'form' => $form,
            'submissions' => $soumissions->search($pseudo !== '' ? $pseudo : null, $challengeId),
        ]);
    }

    #[Route('/{id}/annuler', name: 'admin_submission_revoke', methods: ['POST'])]
    public function revoke(Soumission $soumission, Request $request, FlagChecker $checker): Response
    {
        if (!$this->isCsrfTokenValid('revoke'.$soumission->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $checker->revoke($soumission->getUtilisateur(), $soumission->getChallenge());
        $this->addFlash('success', 'Résolution annulée et points retirés.');

        return $this->redirectToRoute('admin_submission_index');
    }

    #[Route('/{id}/supprimer', name: 'admin_submission_delete', methods: ['POST'])]
    public function delete(Soumission $soumission, Request $request, FlagChecker $checker, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-submission'.$soumission->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($soumission->isCorrecte() && !$soumission->isAnnulee()) {
            $checker->revoke($soumission->getUtilisateur(), $soumission->getChallenge());
        }

        $em->remove($soumission);
        $em->flush();
        $this->addFlash('success', 'Soumission supprimée.');

        return $this->redirectToRoute('admin_submission_index');
    }
}
