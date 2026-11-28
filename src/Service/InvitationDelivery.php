<?php

namespace App\Service;

use App\Entity\InvitationEquipe;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Trace de façon centralisée le résultat d'un envoi EmailJS.
 *
 * Aucun statut « envoyé » n'est enregistré si EmailJS n'a pas répondu
 * positivement : le capitaine et l'administrateur voient le même état.
 */
final class InvitationDelivery
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CtfMailer $mailer,
    ) {
    }

    /** Tente l'envoi et retourne true uniquement sur confirmation d'EmailJS. */
    public function envoyer(InvitationEquipe $invitation): bool
    {
        $invitation->incrementerTentatives();
        try {
            $this->mailer->sendInvitation($invitation);
            $invitation
                ->setStatutEnvoi('envoye')
                ->setEnvoyeLe(new \DateTimeImmutable())
                ->setDernierErreur(null);
            $envoye = true;
        } catch (\Throwable $e) {
            $invitation
                ->setStatutEnvoi('echec')
                ->setDernierErreur($e->getMessage());
            $envoye = false;
        } finally {
            $this->em->flush();
        }

        return $envoye;
    }
}
