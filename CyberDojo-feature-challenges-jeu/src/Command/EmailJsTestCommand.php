<?php

namespace App\Command;

use App\Service\EmailJsInvitationSender;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Vérifie la configuration EmailJS avec un vrai appel à l'API. */
#[AsCommand(
    name: 'cyberdojo:emailjs:test',
    description: 'Envoie un e-mail de test via EmailJS et affiche le résultat réel de l’API.',
)]
final class EmailJsTestCommand extends Command
{
    public function __construct(private readonly EmailJsInvitationSender $emailJs)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'to',
            InputArgument::REQUIRED,
            'Adresse e-mail destinataire du test',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->emailJs->estConfigure()) {
            $io->error('EmailJS n’est pas configuré : renseignez .env.local puis videz le cache.');

            return Command::FAILURE;
        }

        $destinataire = trim((string) $input->getArgument('to'));
        if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL) || str_ends_with(strtolower($destinataire), '.local')) {
            $io->error(sprintf(
                'Adresse e-mail invalide pour EmailJS : %s. Utilisez un domaine public (ex. dojo@cyberdojo.com) : EmailJS refuse les domaines .local avec un HTTP 422.',
                $destinataire,
            ));

            return Command::FAILURE;
        }

        try {
            $this->emailJs->envoyer([
                'to_email' => $destinataire,
                'to_name' => $destinataire,
                'from_name' => 'CyberDojo',
                'ctf_name' => 'Test de configuration',
                'team_name' => 'CyberDojo',
                'invitation_message' => 'Ceci est un e-mail de test envoyé depuis la console CyberDojo.',
                'accept_url' => 'http://127.0.0.1:8000/',
                'expiration_date' => (new \DateTimeImmutable('+1 day'))->format('d/m/Y H:i'),
                'reply_to' => $destinataire,
            ]);
        } catch (\Throwable $exception) {
            $io->error('EmailJS a refusé l’envoi : '.$exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('EmailJS a accepté l’envoi vers %s. Vérifiez la boîte de réception et les logs EmailJS.', $destinataire));

        return Command::SUCCESS;
    }
}
