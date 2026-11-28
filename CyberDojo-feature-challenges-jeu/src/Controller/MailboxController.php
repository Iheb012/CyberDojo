<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Historique lisible des messages envoyés par CyberDojo. */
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
            // Seules les informations utiles à un lecteur humain sont conservées.
            $messages[] = [
                'date' => filemtime($file) ?: 0,
                'objet' => $this->header($raw, 'Subject'),
                'destinataire' => $this->header($raw, 'To'),
                'apercu' => $this->apercu($raw),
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

        $value = trim($matches[1]);
        // Ne décoder que les mots MIME (`=?...?=`) : les accents UTF-8 bruts
        // doivent rester tels quels.
        if (str_contains($value, '=?')) {
            $decoded = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

            return $decoded === false ? $value : $decoded;
        }

        return $value;
    }

    /** Extrait court et lisible du corps, sans en-tête MIME ni code source. */
    private function apercu(string $raw): string
    {
        $parts = preg_split('/\r?\n\r?\n/', $raw, 2);
        $headers = $parts[0] ?? '';
        $body = $parts[1] ?? '';

        if (preg_match('/Content-Transfer-Encoding:\s*base64/i', $headers)) {
            $body = (string) base64_decode(preg_replace('/\s+/', '', $body) ?? '', true);
        } elseif (preg_match('/Content-Transfer-Encoding:\s*quoted-printable/i', $headers)) {
            $body = quoted_printable_decode($body);
        }

        $body = strip_tags($body);
        $body = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $body = preg_replace('/\s+/u', ' ', $body) ?? '';
        $body = trim($body);

        return mb_substr($body, 0, 180);
    }
}
