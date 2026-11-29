<?php

namespace App\Controller;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GoogleController extends AbstractController
{
    /** Sends the visitor to Google's consent screen. */
    #[Route('/connect/google', name: 'connect_google_start', methods: ['GET'])]
    public function start(
        ClientRegistry $clientRegistry,
        #[Autowire('%env(OAUTH_GOOGLE_CLIENT_ID)%')]
        string $clientId,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_game');
        }

        // Keeps the app usable on machines that have no Google credentials.
        if ('' === $clientId) {
            $this->addFlash('error', 'La connexion Google n\'est pas configurée sur cette installation.');

            return $this->redirectToRoute('app_login');
        }

        return $clientRegistry->getClient('google')->redirect(['openid', 'email', 'profile'], []);
    }

    /**
     * Google redirects back here. GoogleAuthenticator intercepts the request
     * before this action runs; it is only reached if authentication did not.
     */
    #[Route('/connect/google/check', name: 'connect_google_check', methods: ['GET'])]
    public function check(): Response
    {
        return $this->redirectToRoute('app_login');
    }
}
