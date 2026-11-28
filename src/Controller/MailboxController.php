<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Boîte de réception locale : tous les courriels envoyés par l'application. */
final class MailboxController extends AbstractController
{
    public function __construct(private readonly string $projectDir)
    {
    }

    #[Route('/courrier', name: 'app_mailbox')]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        $messages = [];
        foreach (glob($this->directory().'/*.eml') ?: [] as $file) {
            $raw = (string) file_get_contents($file);
            $messages[] = [
                'fichier' => basename($file),
                'date' => filemtime($file) ?: 0,
                'objet' => $this->header($raw, 'Subject'),
                'destinataire' => $this->header($raw, 'To'),
                'expediteur' => $this->header($raw, 'From'),
                'brut' => $raw,
            ];
        }
        usort($messages, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);

        return $this->render('mailbox/index.html.twig', ['messages' => $messages]);
    }

    private function directory(): string
    {
        return $this->projectDir.'/var/mail';
    }

    private function header(string $raw, string $name): string
    {
        if (!preg_match('/^'.$name.':\s*(.+)$/mi', $raw, $matches)) {
            return '—';
        }

        return (string) iconv_mime_decode($matches[1], ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
    }
}
