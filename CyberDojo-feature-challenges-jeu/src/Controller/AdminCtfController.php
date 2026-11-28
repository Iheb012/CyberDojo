<?php

namespace App\Controller;

use App\Entity\Challenge;
use App\Entity\Cours;
use App\Entity\Ctf;
use App\Entity\InvitationEquipe;
use App\Enum\StatutInvitation;
use App\Form\CtfType;
use App\Repository\CertificatRepository;
use App\Repository\ChallengeRepository;
use App\Repository\CoursRepository;
use App\Repository\CtfRepository;
use App\Repository\InvitationEquipeRepository;
use App\Repository\ParticipationCtfRepository;
use App\Repository\UserRepository;
use App\Service\CtfEligibility;
use App\Service\InvitationDelivery;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Console d'administration CTF : pilotage des missions, des agents, des
 * invitations et des conditions d'attribution des certificats.
 *
 * Aucune attribution manuelle de certificat n'est proposée : ils sont délivrés
 * uniquement par validation réelle des modules ou des épreuves.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminCtfController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CtfRepository $ctfs,
        private readonly UserRepository $users,
        private readonly CertificatRepository $certificats,
        private readonly InvitationEquipeRepository $invitations,
        private readonly ParticipationCtfRepository $participations,
        private readonly CoursRepository $cours,
        private readonly ChallengeRepository $challenges,
        private readonly CtfEligibility $eligibility,
        private readonly InvitationDelivery $delivery,
        private readonly CsrfTokenManagerInterface $csrf,
    ) {
    }

    #[Route('/admin/ctf', name: 'app_admin_ctf')]
    public function index(): Response
    {
        $invitations = $this->invitations->findBy([], ['expireLe' => 'DESC']);
        $parCtf = [];
        $csrfInvitations = [];
        foreach ($invitations as $invitation) {
            $ctfId = $invitation->getCtf()?->getId();
            if ($ctfId !== null) {
                $parCtf[$ctfId][] = $invitation;
            }
            $id = $invitation->getId();
            if ($id !== null) {
                $csrfInvitations[$id] = [
                    'renvoyer' => $this->generateCsrf('admin-invitation-renvoyer-'.$id),
                    'revoquer' => $this->generateCsrf('admin-invitation-revoquer-'.$id),
                ];
            }
        }

        $ctfs = [];
        foreach ($this->ctfs->findBy([], ['createdAt' => 'DESC']) as $ctf) {
            $liste = $parCtf[$ctf->getId()] ?? [];
            $envois = ['attente' => 0, 'envoye' => 0, 'echec' => 0];
            foreach ($liste as $invitation) {
                if ($invitation->getStatutEnvoi() === 'envoye') {
                    ++$envois['envoye'];
                } elseif ($invitation->getStatutEnvoi() === 'echec') {
                    ++$envois['echec'];
                } else {
                    ++$envois['attente'];
                }
            }
            $ctfs[] = [
                'ctf' => $ctf,
                'challenges' => $ctf->getChallenges()->count(),
                'equipes' => $ctf->getEquipes()->count(),
                'participations' => $ctf->getParticipations()->count(),
                'certificats' => $ctf->getCertificats()->count(),
                'invitations' => $liste,
                'envois' => $envois,
                'csrfActivation' => $this->generateCsrf('admin-ctf-activation-'.$ctf->getId()),
            ];
        }

        $agents = [];
        foreach ($this->users->findBy([], ['pseudo' => 'ASC']) as $agent) {
            $agents[] = [
                'user' => $agent,
                'progression' => $this->eligibility->progression($agent),
                'certificats' => count($this->certificats->findForUser($agent)),
                'participations' => count($this->participations->findBy(['user' => $agent])),
            ];
        }

        $csrfCours = [];
        foreach ($this->cours->findBy([], ['ordre' => 'ASC']) as $coursItem) {
            $csrfCours[$coursItem->getId()] = $this->generateCsrf('admin-cours-publication-'.$coursItem->getId());
        }
        $csrfChallenges = [];
        foreach ($this->challenges->findBy([], ['id' => 'ASC']) as $challenge) {
            $csrfChallenges[$challenge->getId()] = $this->generateCsrf('admin-challenge-activation-'.$challenge->getId());
        }

        return $this->render('admin/ctf.html.twig', [
            'ctfs' => $ctfs,
            'agents' => $agents,
            'certificats' => $this->certificats->findBy([], ['delivreLe' => 'DESC'], 100),
            'cours' => $this->cours->findBy([], ['ordre' => 'ASC']),
            'challenges' => $this->challenges->findBy([], ['id' => 'ASC']),
            'invitations' => $invitations,
            'csrfInvitations' => $csrfInvitations,
            'csrfCours' => $csrfCours,
            'csrfChallenges' => $csrfChallenges,
        ]);
    }

    #[Route('/admin/ctf/{slug}/modifier', name: 'app_admin_ctf_edit', methods: ['GET', 'POST'])]
    public function edit(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, Request $request): Response
    {
        $form = $this->createForm(CtfType::class, $ctf);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var list<Challenge> $challenges */
            $challenges = $form->get('challenges')->getData() ?? [];
            foreach ($ctf->getChallenges()->toArray() as $challenge) {
                if (!in_array($challenge, $challenges, true)) {
                    $ctf->getChallenges()->removeElement($challenge);
                    $challenge->setCtf(null);
                }
            }
            foreach ($challenges as $challenge) {
                $ctf->addChallenge($challenge);
            }

            $this->em->flush();
            $this->addFlash('success', sprintf('Mission « %s » mise à jour.', $ctf->getTitre()));

            return $this->redirectToRoute('app_admin_ctf');
        }

        return $this->render('admin/ctf_edit.html.twig', [
            'ctf' => $ctf,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/ctf/{slug}/activation', name: 'app_admin_ctf_toggle', methods: ['POST'])]
    public function toggleCtf(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('admin-ctf-activation-'.$ctf->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
        }

        $ctf->setActif(!$ctf->isActif());
        $this->em->flush();
        $this->addFlash('success', $ctf->isActif()
            ? sprintf('Mission « %s » activée.', $ctf->getTitre())
            : sprintf('Mission « %s » désactivée.', $ctf->getTitre()));

        return $this->redirectToRoute('app_admin_ctf');
    }

    #[Route('/admin/ctf/invitation/{invitation<\d+>}/renvoyer', name: 'app_admin_invitation_resend', methods: ['POST'])]
    public function resendInvitation(#[MapEntity] InvitationEquipe $invitation, Request $request): Response
    {
        $id = $invitation->getId();
        if (!$this->isCsrfTokenValid('admin-invitation-renvoyer-'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
        }
        if ($invitation->getStatut() !== StatutInvitation::EnAttente) {
            $this->addFlash('warning', 'Cette invitation a déjà été traitée.');

            return $this->redirectToRoute('app_admin_ctf');
        }
        if ($invitation->getExpireLe() <= new \DateTimeImmutable()) {
            $invitation->setExpireLe(new \DateTimeImmutable('+7 days'));
        }

        if ($this->delivery->envoyer($invitation)) {
            $this->addFlash('success', sprintf('Invitation renvoyée à %s.', $invitation->getEmail()));
        } else {
            $this->addFlash('error', sprintf(
                'L’envoi à %s n’a pas abouti. Réessayez depuis la liste des invitations.',
                $invitation->getEmail(),
            ));
        }

        return $this->redirectToRoute('app_admin_ctf');
    }

    #[Route('/admin/ctf/invitation/{invitation<\d+>}/revoquer', name: 'app_admin_invitation_revoke', methods: ['POST'])]
    public function revokeInvitation(#[MapEntity] InvitationEquipe $invitation, Request $request): Response
    {
        $id = $invitation->getId();
        if (!$this->isCsrfTokenValid('admin-invitation-revoquer-'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
        }

        $invitation->annuler();
        $this->em->flush();
        $this->addFlash('success', sprintf('Invitation de %s révoquée.', $invitation->getEmail()));

        return $this->redirectToRoute('app_admin_ctf');
    }

    #[Route('/admin/cours/{cours<\d+>}/publication', name: 'app_admin_cours_publish', methods: ['POST'])]
    public function toggleCours(#[MapEntity] Cours $cours, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('admin-cours-publication-'.$cours->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
        }

        $cours->setPublie(!$cours->isPublie());
        $this->em->flush();
        $this->addFlash('success', $cours->isPublie()
            ? sprintf('Cours « %s » publié.', $cours->getTitre())
            : sprintf('Cours « %s » masqué.', $cours->getTitre()));

        return $this->redirectToRoute('app_admin_ctf');
    }

    #[Route('/admin/challenges/{challenge<\d+>}/activation', name: 'app_admin_challenge_activate', methods: ['POST'])]
    public function toggleChallenge(#[MapEntity] Challenge $challenge, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('admin-challenge-activation-'.$challenge->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
        }

        $challenge->setActif(!$challenge->isActif());
        $this->em->flush();
        $this->addFlash('success', $challenge->isActif()
            ? sprintf('Épreuve « %s » activée.', $challenge->getTitre())
            : sprintf('Épreuve « %s » désactivée.', $challenge->getTitre()));

        return $this->redirectToRoute('app_admin_ctf');
    }

    private function generateCsrf(string $id): string
    {
        return $this->csrf->getToken($id)->getValue();
    }
}
