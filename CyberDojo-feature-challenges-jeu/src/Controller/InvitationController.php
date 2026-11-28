<?php

namespace App\Controller;

use App\Entity\Ctf;
use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use App\Enum\StatutInvitation;
use App\Enum\StatutParticipation;
use App\Repository\InvitationEquipeRepository;
use App\Repository\ParticipationCtfRepository;
use App\Service\CtfAccessManager;
use App\Service\CtfMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class InvitationController extends AbstractController
{
    private const CSRF_ACCEPT = 'invitation-accept';
    private const CSRF_REFUSE = 'invitation-refuse';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InvitationEquipeRepository $invitations,
        private readonly ParticipationCtfRepository $participations,
        private readonly CtfMailer $mailer,
        private readonly CtfAccessManager $access,
        private readonly Security $security,
        private readonly CsrfTokenManagerInterface $csrf,
    ) {
    }

    /** Lien propre envoyé par courriel : le token est lu dans l'URL, jamais saisi par l'invité. */
    #[Route('/invitation/accept', name: 'app_invitation_accept', methods: ['GET', 'POST'])]
    public function accept(Request $request): Response
    {
        return $this->traiter($request, trim((string) $request->query->get('token', '')));
    }

    /** Ancien lien conservé pour les invitations déjà envoyées. */
    #[Route('/invitation/{token}', name: 'app_invitation_accepter', methods: ['GET', 'POST'])]
    public function accepter(string $token, Request $request): Response
    {
        return $this->traiter($request, trim($token));
    }

    /**
     * Le lien ouvre toujours la fenêtre d'invitation quand le token existe : mission,
     * équipe, échéance et les deux choix. L'identité n'est vérifiée qu'au moment de
     * l'action, pour éviter la page « indisponible » de la capture.
     */
    private function traiter(Request $request, string $token): Response
    {
        if ($token === '') {
            return $this->invitationIndisponible('Ce lien d’invitation est incomplet ou invalide.');
        }

        $invitation = $this->invitations->findOneBy(['token' => $token]);
        if ($invitation === null) {
            return $this->invitationIndisponible('Ce lien d’invitation est introuvable ou n’est plus valide.');
        }

        $ctf = $invitation->getCtf();
        $equipe = $invitation->getEquipe();
        if ($ctf === null || $equipe === null) {
            return $this->invitationIndisponible('Cette invitation n’est plus associée à une mission.');
        }

        $email = mb_strtolower(trim($invitation->getEmail()));
        $maintenant = new \DateTimeImmutable();
        $message = null;

        if ($invitation->getStatut() !== StatutInvitation::EnAttente) {
            $message = sprintf(
                'Cette invitation a déjà été traitée (%s).',
                $invitation->getStatut()->libelle(),
            );
        } elseif ($maintenant > $invitation->getExpireLe()) {
            $invitation->expire();
            $this->em->flush();
            $message = sprintf('Cette invitation a expiré le %s.', $invitation->getExpireLe()->format('d/m/Y H:i'));
        }

        $utilisateur = $this->security->getUser();
        $estExpediteur = $utilisateur instanceof User && $invitation->getInvitedBy() === $utilisateur;

        // Un capitaine ne peut jamais traiter l'invitation qu'il a lui-même envoyée :
        // il ouvre l'espace inviteur (gestion), jamais les boutons d'acceptation.
        if ($estExpediteur) {
            return $this->fenetreInvitation(
                $invitation,
                $ctf,
                $equipe,
                'Le capitaine qui a envoyé cette invitation ne peut ni l’accepter ni la refuser. Elle est réservée au membre invité.',
                true,
                true,
                Response::HTTP_FORBIDDEN,
            );
        }

        $identiteCorrespond = !$utilisateur instanceof User
            || mb_strtolower($utilisateur->getEmail()) === $email;

        if ($request->isMethod('POST')) {
            if (!$identiteCorrespond) {
                $this->addFlash(
                    'warning',
                    'Cette invitation est réservée à l’adresse qui l’a reçue. Connectez-vous avec cette adresse pour accepter ou refuser.',
                );

                return $this->redirectToRoute('app_login');
            }

            if ($message !== null) {
                return $this->fenetreInvitation($invitation, $ctf, $equipe, $message, false, true, Response::HTTP_GONE);
            }

            $csrfId = $this->csrfId($invitation);
            $csrfRefusId = $this->csrfRefusId($invitation);
            $action = (string) $request->request->get('action', 'accepter');
            $tokenAttendu = $action === 'refuser' ? $csrfRefusId : $csrfId;
            if (!$this->isCsrfTokenValid($tokenAttendu, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
            }

            if ($action === 'refuser') {
                return $this->refuser($invitation, $ctf);
            }

            $resultat = $this->accepterAtomicquement($invitation, $email, $utilisateur);
            if (!$resultat['ok']) {
                return $this->fenetreInvitation(
                    $invitation,
                    $ctf,
                    $equipe,
                    (string) $resultat['message'],
                    false,
                    true,
                    Response::HTTP_GONE,
                );
            }

            // Accès limité à cette seule CTF, ouvert après validation de la transaction.
            if (is_string($resultat['guestToken'] ?? null)) {
                $this->access->setGuestToken($ctf, $resultat['guestToken']);
            }

            try {
                $this->mailer->sendAcceptationConfirmation($invitation);
                $this->addFlash('success', 'Invitation acceptée ! Le capitaine a reçu un courriel de confirmation.');
            } catch (\Throwable) {
                $this->addFlash(
                    'warning',
                    'Invitation acceptée. Le courriel de confirmation au capitaine n’a pas pu être envoyé.'
                );
            }

            return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
        }

        return $this->fenetreInvitation(
            $invitation,
            $ctf,
            $equipe,
            $message,
            $estExpediteur,
            $identiteCorrespond,
            $message === null ? Response::HTTP_OK : Response::HTTP_GONE,
        );
    }

    /** Refus atomique : l'invitation n'est plus utilisable et l'invité est invité à se connecter. */
    private function refuser(InvitationEquipe $invitation, Ctf $ctf): Response
    {
        $invitationId = $invitation->getId();
        if ($invitationId === null) {
            return $this->invitationIndisponible('Invitation introuvable.', $ctf, Response::HTTP_GONE);
        }

        /** @var bool $refuse */
        $refuse = $this->em->wrapInTransaction(function () use ($invitationId): bool {
            $fraiche = $this->em->find(InvitationEquipe::class, $invitationId);
            if (!$fraiche instanceof InvitationEquipe || $fraiche->getStatut() !== StatutInvitation::EnAttente) {
                return false;
            }
            $fraiche->refuser();
            $this->em->flush();

            return true;
        });

        if (!$refuse) {
            return $this->invitationIndisponible('Cette invitation a déjà été traitée.', $ctf, Response::HTTP_GONE);
        }

        $this->addFlash(
            'warning',
            'Invitation refusée. Connectez-vous ou créez un compte si vous souhaitez explorer la plateforme CyberDojo.',
        );

        return $this->redirectToRoute('app_login');
    }

    /**
     * @return array{ok: bool, message?: string, guestToken?: string|null}
     */
    private function accepterAtomicquement(
        InvitationEquipe $invitation,
        string $email,
        ?User $utilisateur,
    ): array {
        $invitationId = $invitation->getId();
        if ($invitationId === null) {
            return ['ok' => false, 'message' => 'Invitation introuvable.'];
        }

        /** @var array{ok: bool, message?: string, guestToken?: string|null} $resultat */
        $resultat = $this->em->wrapInTransaction(function () use ($invitationId, $email, $utilisateur): array {
            // Re-lecture par identifiant dans la transaction : une seconde requête
            // ne peut plus accepter une invitation déjà traitée.
            $fraiche = $this->em->find(InvitationEquipe::class, $invitationId);
            if (!$fraiche instanceof InvitationEquipe) {
                return ['ok' => false, 'message' => 'Invitation introuvable.'];
            }
            if ($utilisateur instanceof User && mb_strtolower($utilisateur->getEmail()) !== $email) {
                return ['ok' => false, 'message' => 'Cette invitation est réservée à une autre adresse e-mail.'];
            }
            if ($fraiche->getStatut() !== StatutInvitation::EnAttente) {
                return ['ok' => false, 'message' => sprintf(
                    'Cette invitation a déjà été traitée (%s).',
                    $fraiche->getStatut()->libelle(),
                )];
            }
            if (new \DateTimeImmutable() > $fraiche->getExpireLe()) {
                $fraiche->expire();
                $this->em->flush();

                return ['ok' => false, 'message' => sprintf(
                    'Cette invitation a expiré le %s.',
                    $fraiche->getExpireLe()->format('d/m/Y H:i'),
                )];
            }

            $fraiche->accepter($email);
            $participation = $this->ouCreerParticipation($fraiche, $email);
            $this->em->flush();

            return ['ok' => true, 'guestToken' => $participation->getGuestToken()];
        });

        return $resultat;
    }

    private function ouCreerParticipation(InvitationEquipe $invitation, string $email): ParticipationCtf
    {
        $ctf = $invitation->getCtf();
        $equipe = $invitation->getEquipe();
        if ($ctf === null) {
            throw new \LogicException('Invitation sans CTF.');
        }

        $participation = null;
        foreach ($this->participations->findByEmailInvite($email) as $candidate) {
            if ($candidate->getCtf() === $ctf) {
                $participation = $candidate;
                break;
            }
        }
        if ($participation === null && $equipe !== null) {
            $participation = $this->participations->findForEquipe($equipe, $ctf);
        }
        if ($participation === null) {
            $participation = (new ParticipationCtf())->setGuestToken($this->genererToken());
            $ctf->addParticipation($participation);
            $this->em->persist($participation);
        }

        if ($participation->getGuestToken() === null) {
            $participation->setGuestToken($this->genererToken());
        }

        $participation
            ->setEmailInvite($email)
            ->setEquipe($equipe)
            ->setStatut(StatutParticipation::EnCours);

        $membre = $this->security->getUser();
        if ($membre instanceof User && mb_strtolower($membre->getEmail()) === $email) {
            $participation->setUser($membre);
            $equipe?->addMembre($membre);
        }

        return $participation;
    }

    private function genererToken(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while ($this->participations->findByGuestToken($token) !== null);

        return $token;
    }

    private function csrfId(InvitationEquipe $invitation): string
    {
        return self::CSRF_ACCEPT.'-'.($invitation->getId() ?? 0);
    }

    private function csrfRefusId(InvitationEquipe $invitation): string
    {
        return self::CSRF_REFUSE.'-'.($invitation->getId() ?? 0);
    }

    /** Fenêtre d'invitation : les informations restent visibles même si l'action est bloquée. */
    private function fenetreInvitation(
        InvitationEquipe $invitation,
        Ctf $ctf,
        Equipe $equipe,
        ?string $message,
        bool $estExpediteur,
        bool $identiteCorrespond,
        int $status,
    ): Response {
        $id = $invitation->getId();
        $gestion = $estExpediteur && $id !== null
            ? [
                'renvoyer' => $this->csrf->getToken('ctf-invitation-renvoyer-'.$id)->getValue(),
                'revoquer' => $this->csrf->getToken('ctf-invitation-revoquer-'.$id)->getValue(),
            ]
            : null;

        return $this->render('invitation/accepter.html.twig', [
            'invitation' => $invitation,
            'ctf' => $ctf,
            'equipe' => $equipe,
            'message' => $message,
            'estExpediteur' => $estExpediteur,
            'identiteCorrespond' => $identiteCorrespond,
            'afficherActions' => $message === null && !$estExpediteur,
            'gestion' => $gestion,
            'csrfAccept' => $this->csrf->getToken($this->csrfId($invitation))->getValue(),
            'csrfRefus' => $this->csrf->getToken($this->csrfRefusId($invitation))->getValue(),
        ], new Response('', $status));
    }

    private function invitationIndisponible(
        string $message,
        ?Ctf $ctf = null,
        int $status = Response::HTTP_GONE,
    ): Response {
        return $this->render('invitation/expired.html.twig', [
            'message' => $message,
            'ctf' => $ctf,
        ], new Response('', $status));
    }
}
