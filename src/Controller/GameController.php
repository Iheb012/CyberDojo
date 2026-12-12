<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/jeu', name: 'app_game')]
    public function index(): Response
    {
        // TODO: restrict to ROLE_USER once login exists (#[IsGranted('ROLE_USER')])
        return $this->render('game/index.html.twig', [
            'game_asset_version' => $this->gameAssetVersion(),
        ]);
    }

    /**
     * Version stamp for the hand-painted art served from public/game/.
     *
     * Those files are not AssetMapper assets: their URLs have no digest, and the
     * dev server only sends Last-Modified, so browsers may reuse a stale room
     * background for hours. The engine appends this value to every image URL.
     */
    private function gameAssetVersion(): string
    {
        $dir = $this->getParameter('kernel.project_dir').'/public/game';
        $version = 0;

        foreach (['maps', 'sprites', 'ui'] as $subdir) {
            foreach (glob($dir.'/'.$subdir.'/*') ?: [] as $file) {
                if (is_file($file)) {
                    $version = max($version, (int) filemtime($file));
                }
            }
        }

        return $version > 0 ? (string) $version : '1';
    }

    /** Dev-only page showing every row of the character sprite sheets. */
    #[Route('/jeu/personnage-test', name: 'app_game_character_test')]
    public function characterTest(): Response
    {
        if (!$this->getParameter('kernel.debug')) {
            throw $this->createNotFoundException();
        }

        return $this->render('game/character-test.html.twig');
    }

    /**
     * Server-side gate for the F3 editor. The front-end also checks APP_ENV,
     * but a prod client must not be able to unlock it by changing a flag.
     */
    #[Route('/jeu/editeur', name: 'app_game_editor', methods: ['GET'])]
    public function editor(): Response
    {
        if (!$this->getParameter('kernel.debug')) {
            throw $this->createNotFoundException();
        }

        return $this->json(['autorise' => true]);
    }
}