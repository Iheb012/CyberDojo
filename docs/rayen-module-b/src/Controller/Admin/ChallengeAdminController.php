<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Challenge;
use App\Form\ChallengeType;
use App\Repository\ChallengeRepository;
use App\Service\FlagChecker;
use App\Service\SecureUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\AsciiSlugger;

#[Route('/admin/challenges')]
#[IsGranted('ROLE_ADMIN')]
final class ChallengeAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ChallengeRepository $challenges,
        private readonly SecureUploadService $uploads,
        private readonly FlagChecker $flagChecker,
    ) {
    }

    #[Route('', name: 'admin_challenge_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/challenge/index.html.twig', [
            'challenges' => $this->challenges->findBy([], ['creeLe' => 'DESC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_challenge_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $challenge = new Challenge();
        $form = $this->createForm(ChallengeType::class, $challenge, ['flag_required' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plain = trim((string) $form->get('plainFlag')->getData());
            if ($plain === '') {
                $form->get('plainFlag')->addError(new FormError('Le flag est obligatoire.'));
            } else {
                $challenge->setFlagHash($this->hashFlag($plain));
                $this->assignSlug($challenge);
                if (!$this->handleUpload($form->get('pieceJointe')->getData(), $challenge, $form->get('pieceJointe'))) {
                    return $this->render('admin/challenge/form.html.twig', [
                        'form' => $form,
                        'title' => 'Nouveau challenge',
                        'challenge' => $challenge,
                    ]);
                }
                $this->em->persist($challenge);
                $this->em->flush();
                $this->addFlash('success', 'Challenge créé. Le flag a été haché et n\'est plus lisible.');

                return $this->redirectToRoute('admin_challenge_index');
            }
        }

        return $this->render('admin/challenge/form.html.twig', [
            'form' => $form,
            'title' => 'Nouveau challenge',
            'challenge' => $challenge,
        ]);
    }

    #[Route('/{id}', name: 'admin_challenge_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Challenge $challenge): Response
    {
        return $this->render('admin/challenge/show.html.twig', [
            'challenge' => $challenge,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_challenge_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Challenge $challenge, Request $request): Response
    {
        $form = $this->createForm(ChallengeType::class, $challenge);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plain = trim((string) $form->get('plainFlag')->getData());
            if ($plain !== '') {
                $challenge->setFlagHash($this->hashFlag($plain));
            }
            $this->assignSlug($challenge);
            $uploaded = $form->get('pieceJointe')->getData();
            if ($uploaded instanceof UploadedFile) {
                $previous = $challenge->getFichier();
                if (!$this->handleUpload($uploaded, $challenge, $form->get('pieceJointe'))) {
                    return $this->render('admin/challenge/form.html.twig', [
                        'form' => $form,
                        'title' => 'Modifier le challenge',
                        'challenge' => $challenge,
                    ]);
                }
                $this->uploads->deleteChallengeFile($previous);
            }
            $this->em->flush();
            $this->addFlash('success', 'Challenge mis à jour.');

            return $this->redirectToRoute('admin_challenge_index');
        }

        return $this->render('admin/challenge/form.html.twig', [
            'form' => $form,
            'title' => 'Modifier le challenge',
            'challenge' => $challenge,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_challenge_delete', methods: ['POST'])]
    public function delete(Challenge $challenge, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete-challenge'.$challenge->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $this->uploads->deleteChallengeFile($challenge->getFichier());
        $this->em->remove($challenge);
        $this->em->flush();
        $this->addFlash('success', 'Challenge supprimé.');

        return $this->redirectToRoute('admin_challenge_index');
    }

    private function hashFlag(string $plain): string
    {
        return $this->flagChecker->hashFlag($plain);
    }

    private function assignSlug(Challenge $challenge): void
    {
        $base = (new AsciiSlugger())->slug($challenge->getTitre())->lower()->toString();
        $base = $base !== '' ? $base : 'challenge';
        $slug = $base;
        $suffix = 2;
        while (true) {
            $existing = $this->challenges->findOneBy(['slug' => $slug]);
            if (!$existing instanceof Challenge || $existing->getId() === $challenge->getId()) {
                $challenge->setSlug($slug);

                return;
            }
            $slug = $base.'-'.$suffix;
            ++$suffix;
        }
    }

    private function handleUpload(mixed $file, Challenge $challenge, \Symfony\Component\Form\FormInterface $field): bool
    {
        if (!$file instanceof UploadedFile) {
            return true;
        }

        try {
            [$stored, $original] = $this->uploads->storeChallengeFile($file);
        } catch (\RuntimeException $exception) {
            $field->addError(new FormError($exception->getMessage()));

            return false;
        }

        $challenge->setFichier($stored);
        $challenge->setFichierNomOriginal($original);

        return true;
    }
}
