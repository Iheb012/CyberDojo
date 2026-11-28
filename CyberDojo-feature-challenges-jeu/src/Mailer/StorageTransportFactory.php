<?php

namespace App\Mailer;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportFactoryInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class StorageTransportFactory implements TransportFactoryInterface
{
    public function __construct(
        private readonly string $projectDir,
        private readonly ?EventDispatcherInterface $dispatcher = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function create(Dsn $dsn): TransportInterface
    {
        // Le dispatcher est indispensable : c'est lui qui déclenche le rendu Twig
        // des TemplatedEmail avant l'écriture du fichier .eml.
        return new StorageTransport($this->projectDir.'/var/mail', $this->dispatcher, $this->logger);
    }

    public function supports(Dsn $dsn): bool
    {
        return 'cyberdojo' === $dsn->getScheme();
    }
}
