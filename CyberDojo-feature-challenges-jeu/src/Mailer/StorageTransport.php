<?php

namespace App\Mailer;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Transport local : enregistre chaque courriel dans var/mail et le rend consultable
 * depuis /courrier. Aucun serveur SMTP n'est nécessaire pour jouer l'application.
 * Pour envoyer de vrais e-mails, surchargez MAILER_DSN dans .env.local.
 */
final class StorageTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $directory,
        ?EventDispatcherInterface $dispatcher = null,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($dispatcher, $logger);
    }

    protected function doSend(SentMessage $message): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Impossible de créer le dossier de courrier : '.$this->directory);
        }

        $file = sprintf(
            '%s/%s-%s.eml',
            rtrim($this->directory, '/\\'),
            (new \DateTimeImmutable())->format('Ymd-His'),
            bin2hex(random_bytes(4)),
        );
        file_put_contents($file, $message->toString());
        $message->appendDebug('Stored locally in '.$file);
    }

    public function __toString(): string
    {
        return 'cyberdojo://mailbox';
    }
}
