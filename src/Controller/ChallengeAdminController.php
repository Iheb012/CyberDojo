<?php

namespace App\Controller;

use App\Entity\Challenge;
use App\Entity\Module;
use App\Entity\Soumission;
use App\Form\ChallengeType;
use App\Repository\ChallengeRepository;
use App\Service\FlagChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Admin screens of the challenges (everything under /admin: ROLE_ADMIN). */
#[IsGranted('ROLE_ADMIN')]
final class ChallengeAdminController extends AbstractController
{
    #[Route('/admin/challenges', name: 'app_admin_challenge_index', methods: ['GET'])]
    public function index(ChallengeRepository $challenges): Response
    {
        return $this->render('challenge_admin/index.html.twig', [
            'challenges' => $challenges->findBy([], ['id' => 'ASC']),
        ]);
    }

    #[Route('/admin/challenges/ajouter', name: 'app_admin_challenge_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, FlagChecker $flags): Response
    {
        $challenge = new Challenge();
        $moduleId = $request->query->getInt('module');
        if ($moduleId > 0 && ($module = $entityManager->find(Module::class, $moduleId)) instanceof Module) {
            $challenge->setModule($module);
        }

        return $this->handle($challenge, $request, $entityManager, $flags, 'Le défi a été créé.');
    }

    #[Route('/admin/challenges/{id<\d+>}/modifier', name: 'app_admin_challenge_edit', methods: ['GET', 'POST'])]
    public function edit(Challenge $challenge, Request $request, EntityManagerInterface $entityManager, FlagChecker $flags): Response
    {
        return $this->handle($challenge, $request, $entityManager, $flags, 'Le défi a été mis à jour.');
    }

    /** A challenge somebody already submitted a flag for is deactivated, not deleted: the history stays. */
    #[Route('/admin/challenges/{id<\d+>}/supprimer', name: 'app_admin_challenge_delete', methods: ['POST'])]
    public function delete(Challenge $challenge, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_challenge_'.$challenge->getId(), (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_admin_challenge_index');
        }

        $submissions = (int) $entityManager->createQuery('SELECT COUNT(s.id) FROM '.Soumission::class.' s WHERE s.challenge = :c')
            ->setParameter('c', $challenge)->getSingleScalarResult();
        if ($submissions > 0) {
            $challenge->setActif(false);
            $this->addFlash('success', sprintf('Défi désactivé (%d tentative(s) enregistrée(s) : il n\'est pas supprimé).', $submissions));
        } else {
            $entityManager->remove($challenge);
            $this->addFlash('success', 'Le défi a été supprimé.');
        }
        $entityManager->flush();

        return $this->redirectToRoute('app_admin_challenge_index');
    }

    private function handle(Challenge $challenge, Request $request, EntityManagerInterface $entityManager, FlagChecker $flags, string $message): Response
    {
        $form = $this->createForm(ChallengeType::class, $challenge);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $flag = trim((string) $form->get('flag')->getData());
            if ('' !== $flag) {
                $challenge->setFlagHash($flags->hash($flag));
            }
            if (null !== $challenge->getModule()) {
                // A module-linked challenge opens in the course window: its slot belongs to the module.
                $challenge->setSalle(null)->setSlot(null);
            }
            if ('' === trim((string) $challenge->getIndice())) {
                $challenge->setIndice(null)->setCoutIndice(0);
            }

            $entityManager->persist($challenge);
            $entityManager->flush();
            $this->addFlash('success', $message);

            return $this->redirectToRoute('app_admin_challenge_index');
        }

        return $this->render('challenge_admin/form.html.twig', ['challenge' => $challenge, 'form' => $form]);
    }
}
