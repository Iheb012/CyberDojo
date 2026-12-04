<?php

namespace App\Controller\Ctf;

use App\Entity\CtfAnnonce;
use App\Entity\CtfFeedback;
use App\Entity\CtfSignalement;
use App\Entity\User;
use App\Enum\CtfTicketStatut;
use App\Form\Ctf\AnnonceType;
use App\Form\Ctf\FeedbackType;
use App\Form\Ctf\SignalementType;
use App\Repository\CtfAnnonceRepository;
use App\Repository\CtfFeedbackRepository;
use App\Repository\CtfRepository;
use App\Repository\CtfSignalementRepository;
use App\Repository\ProfilCtfRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * « Mur des annonces » : trois onglets — Annonces (nouvelles CTF + informations des administrateurs),
 * Report (tickets de signalement de joueurs) et Feedback.
 */
#[IsGranted('ROLE_USER')]
#[Route('/ctf/mur')]
final class MurController extends AbstractController
{
    private const MAX_PAR_JOUR = 5;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProfilCtfRepository $profils,
    ) {
    }

    #[Route('', name: 'app_ctf_mur', methods: ['GET', 'POST'])]
    public function annonces(Request $request, #[CurrentUser] User $user, CtfRepository $ctfs, CtfAnnonceRepository $annonces): Response
    {
        $form = null;
        if ($this->isGranted('ROLE_ADMIN')) {
            $annonce = (new CtfAnnonce())->setAuteur($user);
            $form = $this->createForm(AnnonceType::class, $annonce);
            $form->handleRequest($request);
            if ($form->isSubmitted() && $form->isValid()) {
                $this->entityManager->persist($annonce);
                $this->entityManager->flush();
                $this->addFlash('succes', 'Annonce publiée.');

                return $this->redirectToRoute('app_ctf_mur');
            }
        }

        $fil = [];
        foreach ($ctfs->dernieresPubliees(8) as $ctf) {
            $fil[] = ['date' => $ctf->getPublieLe(), 'type' => 'ctf', 'ctf' => $ctf, 'annonce' => null];
        }
        foreach ($annonces->recentes(8) as $annonce) {
            $fil[] = ['date' => $annonce->getCreatedAt(), 'type' => 'info', 'ctf' => null, 'annonce' => $annonce];
        }
        usort($fil, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);

        return $this->render('ctf/mur_annonces.html.twig', [
            'section' => '',
            'onglet' => 'annonces',
            'fil' => \array_slice($fil, 0, 12),
            'form' => $form?->createView(),
        ], new Response(status: null !== $form && $form->isSubmitted() && !$form->isValid() ? 422 : 200));
    }

    #[Route('/report', name: 'app_ctf_mur_report', methods: ['GET', 'POST'])]
    public function report(Request $request, #[CurrentUser] User $user, CtfSignalementRepository $signalements): Response
    {
        [$cibles, $noms] = $this->joueurs($user);
        $ticket = new CtfSignalement($user);
        $form = $this->createForm(SignalementType::class, $ticket, ['cibles' => $cibles, 'noms' => $noms]);
        $form->handleRequest($request);

        $statut = 200;
        if ($form->isSubmitted() && $form->isValid()) {
            if ($signalements->nombreDepuis($user, new \DateTimeImmutable('-1 day')) >= self::MAX_PAR_JOUR) {
                $this->addFlash('erreur', 'Vous avez déjà envoyé 5 signalements aujourd’hui. Réessayez demain.');
            } else {
                $this->entityManager->persist($ticket);
                $this->entityManager->flush();
                $this->addFlash('succes', 'Signalement envoyé. Un administrateur va l’examiner.');

                return $this->redirectToRoute('app_ctf_mur_report');
            }
        } elseif ($form->isSubmitted()) {
            $statut = 422;
        }

        $admin = $this->isGranted('ROLE_ADMIN');

        return $this->render('ctf/mur_report.html.twig', [
            'section' => '',
            'onglet' => 'report',
            'form' => $form->createView(),
            'tickets' => $admin ? $signalements->recents(30) : $signalements->deLAuteur($user, 10),
            'admin' => $admin,
            'noms' => $this->nomsDe($admin ? $signalements->recents(30) : $signalements->deLAuteur($user, 10)),
        ], new Response(status: $statut));
    }

    #[Route('/report/{id<\d+>}/statut', name: 'app_ctf_mur_report_statut', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function statut(CtfSignalement $ticket, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('ctf_ticket', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $nouveau = CtfTicketStatut::tryFrom((string) $request->request->get('statut'));
        if (null === $nouveau) {
            throw $this->createNotFoundException();
        }
        $ticket->setStatut($nouveau);
        $this->entityManager->flush();
        $this->addFlash('succes', 'Ticket mis à jour.');

        return $this->redirectToRoute('app_ctf_mur_report');
    }

    #[Route('/feedback', name: 'app_ctf_mur_feedback', methods: ['GET', 'POST'])]
    public function feedback(Request $request, #[CurrentUser] User $user, CtfFeedbackRepository $feedbacks): Response
    {
        $retour = new CtfFeedback($user);
        $form = $this->createForm(FeedbackType::class, $retour);
        $form->handleRequest($request);

        $statut = 200;
        if ($form->isSubmitted() && $form->isValid()) {
            if ($feedbacks->nombreDepuis($user, new \DateTimeImmutable('-1 day')) >= self::MAX_PAR_JOUR) {
                $this->addFlash('erreur', 'Vous avez déjà envoyé 5 retours aujourd’hui. Merci, réessayez demain.');
            } else {
                $this->entityManager->persist($retour);
                $this->entityManager->flush();
                $this->addFlash('succes', 'Merci pour votre retour !');

                return $this->redirectToRoute('app_ctf_mur_feedback');
            }
        } elseif ($form->isSubmitted()) {
            $statut = 422;
        }

        $admin = $this->isGranted('ROLE_ADMIN');
        $liste = $admin ? $feedbacks->recents(10) : $feedbacks->deLAuteur($user, 5);

        return $this->render('ctf/mur_feedback.html.twig', [
            'section' => '',
            'onglet' => 'feedback',
            'form' => $form->createView(),
            'retours' => $liste,
            'admin' => $admin,
            'resume' => $admin ? $feedbacks->resume() : null,
            'noms' => $this->nomsDe($liste, 'getAuteur'),
        ], new Response(status: $statut));
    }

    /**
     * Joueurs signalables : ceux qui ont un profil CTF, sauf soi-même.
     *
     * @return array{0: list<User>, 1: array<int, string>}
     */
    private function joueurs(User $moi): array
    {
        $cibles = [];
        $noms = [];
        foreach ($this->profils->findAll() as $profil) {
            $joueur = $profil->getUser();
            if (null === $joueur || $joueur === $moi) {
                continue;
            }
            $cibles[] = $joueur;
            $noms[(int) $joueur->getId()] = $profil->nomComplet();
        }
        usort($cibles, static fn (User $a, User $b): int => strcasecmp($noms[(int) $a->getId()], $noms[(int) $b->getId()]));

        return [$cibles, $noms];
    }

    /**
     * Noms des joueurs cités dans une liste de tickets ou de retours.
     *
     * @param list<CtfSignalement|CtfFeedback> $lignes
     *
     * @return array<int, string>
     */
    private function nomsDe(array $lignes, string $getter = 'getAuteur'): array
    {
        $users = [];
        foreach ($lignes as $ligne) {
            $users[] = $ligne->{$getter}();
            if ($ligne instanceof CtfSignalement && null !== $ligne->getCible()) {
                $users[] = $ligne->getCible();
            }
        }
        $noms = [];
        if ([] !== $users) {
            foreach ($this->profils->findBy(['user' => $users]) as $profil) {
                $noms[(int) $profil->getUser()?->getId()] = $profil->nomComplet();
            }
        }
        foreach ($users as $u) {
            $noms[(int) $u->getId()] ??= strstr((string) $u->getEmail(), '@', true) ?: 'Joueur';
        }

        return $noms;
    }
}
