<?php

namespace App\Service;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Envoi des invitations via l'API EmailJS (service + template + public key).
 *
 * La clé publique EmailJS est destinée au navigateur ; elle peut donc être lue ici
 * côté serveur pour appeler l'API HTTPS. Aucune clé privée n'est utilisée ni exposée.
 * Si la configuration est absente, le service lève une exception explicite : aucun
 * statut « envoyé » ne peut être affiché.
 */
final class EmailJsInvitationSender
{
    private ?HttpClientInterface $client = null;

    public function __construct(
        private readonly ?string $serviceId = null,
        private readonly ?string $templateId = null,
        private readonly ?string $publicKey = null,
        private readonly ?string $privateKey = null,
        private readonly string $contactEmail = 'dojo@cyberdojo.local',
    ) {
    }

    public function estConfigure(): bool
    {
        return $this->serviceId !== null && $this->serviceId !== ''
            && $this->templateId !== null && $this->templateId !== ''
            && $this->publicKey !== null && $this->publicKey !== '';
    }

    /** @param array<string, mixed> $templateParams */
    public function envoyer(array $templateParams): void
    {
        if (!$this->estConfigure()) {
            throw new \RuntimeException(
                'EmailJS n’est pas configuré : renseignez EMAILJS_SERVICE_ID, EMAILJS_TEMPLATE_ID et EMAILJS_PUBLIC_KEY dans .env.local.'
            );
        }

        $payload = [
            'service_id' => $this->serviceId,
            'template_id' => $this->templateId,
            'user_id' => $this->publicKey,
            'template_params' => $templateParams,
        ];
        // La clé privée est optionnelle et reste strictement côté serveur.
        if ($this->privateKey !== null && $this->privateKey !== '') {
            $payload['accessToken'] = $this->privateKey;
        }

        $response = $this->client()->request('POST', 'https://api.emailjs.com/api/v1.0/email/send', [
            'json' => $payload,
            'headers' => ['Accept' => 'text/plain'],
            'timeout' => 15,
        ]);

        $status = $response->getStatusCode();
        $body = trim($response->getContent(false));
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException(sprintf('EmailJS a refusé l’envoi (HTTP %d) : %s', $status, mb_substr($body, 0, 300)));
        }
    }

    private function client(): HttpClientInterface
    {
        return $this->client ??= HttpClient::create();
    }
}
