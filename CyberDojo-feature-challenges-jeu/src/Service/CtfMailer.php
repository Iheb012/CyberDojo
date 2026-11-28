<?php

namespace App\Service;

use App\Entity\InvitationEquipe;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

/**
 * Invitations CTF via EmailJS : le résultat du service est vérifié avant tout
 * message de succès. Le transport Symfony local reste utilisé pour la confirmation
 * envoyée au capitaine.
 */
final class CtfMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly PublicLinkGenerator $links,
        private readonly EmailJsInvitationSender $emailJs,
        private readonly string $contactEmail = 'dojo@cyberdojo.local',
        private readonly string $emailJsFrom = 'dojo@cyberdojo.local',
        private readonly string $emailJsReplyTo = 'dojo@cyberdojo.com',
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

        $acceptUrl = $this->links->absolute('app_invitation_accept', ['token' => $invitation->getToken()]);
        $registerUrl = $this->links->absolute('app_register', ['email' => $invitation->getEmail()]);

        // EmailJS : l'e-mail est signé « CyberDojo », jamais avec l'adresse du capitaine.
        // Son pseudo est transmis séparément pour apparaître dans le corps du message.
        $this->emailJs->envoyer([
            'to_email' => $invitation->getEmail(),
            'to_name' => 'invité',
            'from_name' => 'CyberDojo',
            'inviteur_name' => $expediteur->getPseudo(),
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
            'expiration_delai' => $invitation->getDelaiExpiration(),
            'reply_to' => $this->emailJsReplyTo,
        ]);

        // Copie locale consultable sur /courrier, avec le même bouton d'acceptation.
        $email = (new TemplatedEmail())
            ->from(new Address($this->emailJsFrom, 'CyberDojo'))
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
                'expirationDelai' => $invitation->getDelaiExpiration(),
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
            ->from(new Address($this->contactEmail, 'CyberDojo'))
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
