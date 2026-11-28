<?php

namespace App\Service;

use App\Entity\InvitationEquipe;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Invitations CTF via EmailJS : le résultat du service est vérifié avant tout
 * message de succès. Le transport Symfony local reste utilisé pour la confirmation
 * envoyée au capitaine.
 */
final class CtfMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly EmailJsInvitationSender $emailJs,
        private readonly string $contactEmail = 'dojo@cyberdojo.local',
        private readonly string $emailJsFrom = 'dojo@cyberdojo.local',
    ) {
    }

    /** @throws \Throwable uniquement si EmailJS a confirmé un échec ou est absent */
    public function sendInvitation(InvitationEquipe $invitation): void
    {
        $ctf = $invitation->getCtf();
        $equipe = $invitation->getEquipe();
        $expediteur = $invitation->getInvitedBy();

        if ($ctf === null || $equipe === null || $expediteur === null) {
            throw new \LogicException('Invitation incomplète : impossible d\'envoyer le courriel.');
        }

        $acceptUrl = $this->urlGenerator->generate(
            'app_invitation_accept',
            ['token' => $invitation->getToken()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );
        $registerUrl = $this->urlGenerator->generate(
            'app_register',
            ['email' => $invitation->getEmail()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        // EmailJS : modèle professionnel, template paramétré côté service.
        $this->emailJs->envoyer([
            'to_email' => $invitation->getEmail(),
            'to_name' => $invitation->getEmail(),
            'from_name' => $expediteur->getPseudo(),
            'ctf_name' => $ctf->getTitre(),
            'team_name' => $equipe->getNom(),
            'invitation_message' => sprintf(
                '%s vous invite à rejoindre l’équipe %s pour la CTF « %s ». Cette invitation est limitée à cette seule mission.',
                $expediteur->getPseudo(),
                $equipe->getNom(),
                $ctf->getTitre(),
            ),
            'accept_url' => $acceptUrl,
            'expiration_date' => $invitation->getExpireLe()->format('d/m/Y H:i'),
            'reply_to' => $expediteur->getEmail(),
        ]);

        // Copie locale consultable sur /courrier, avec le même bouton d'acceptation.
        $email = (new TemplatedEmail())
            ->from($this->emailJsFrom)
            ->to($invitation->getEmail())
            ->subject(sprintf('CyberDojo — Invitation à la CTF « %s »', $ctf->getTitre()))
            ->htmlTemplate('emails/invitation.html.twig')
            ->context([
                'invitation' => $invitation,
                'ctf' => $ctf,
                'equipe' => $equipe,
                'expediteur' => $expediteur,
                'acceptUrl' => $acceptUrl,
                'registerUrl' => $registerUrl,
            ]);

        try {
            $this->mailer->send($email);
        } catch (\Throwable) {
            // La copie locale est facultative : EmailJS a déjà confirmé l'envoi.
        }
    }

    /** Confirmation envoyée à la personne qui a envoyé l'invitation. */
    public function sendAcceptationConfirmation(InvitationEquipe $invitation): void
    {
        $ctf = $invitation->getCtf();
        $equipe = $invitation->getEquipe();
        $expediteur = $invitation->getInvitedBy();

        if ($ctf === null || $equipe === null || $expediteur === null) {
            throw new \LogicException('Invitation incomplète : impossible de confirmer l\'acceptation.');
        }

        $email = (new TemplatedEmail())
            ->from($this->contactEmail)
            ->to($expediteur->getEmail())
            ->subject(sprintf('CyberDojo — Invitation acceptée pour « %s »', $ctf->getTitre()))
            ->htmlTemplate('emails/acceptation.html.twig')
            ->context([
                'invitation' => $invitation,
                'ctf' => $ctf,
                'equipe' => $equipe,
                'expediteur' => $expediteur,
                'destinataireEmail' => $invitation->getEmailAccepte() ?? $invitation->getEmail(),
            ]);

        $this->mailer->send($email);
    }
}
