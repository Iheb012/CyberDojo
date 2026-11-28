<?php

namespace App\Controller;

use App\Entity\Ctf;
use App\Entity\User;
use App\Repository\CertificatRepository;
use App\Repository\CtfRepository;
use App\Service\CtfAccessManager;
use App\Service\CtfEligibility;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly CtfRepository $ctfs,
        private readonly CertificatRepository $certificats,
        private readonly CtfEligibility $eligibility,
        private readonly CtfAccessManager $access,
    ) {
    }

    #[Route('/', name: 'app_dashboard')]
    public function index(): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $progression = $user !== null ? $this->eligibility->progression($user) : null;
        $raisons = $user !== null ? $this->eligibility->raisonsManquantes($user) : [];

        // Aucune donnée de mission n'est exposée à un visiteur ou à un agent non habilité.
        $ctfs = array_values(array_filter(
            $this->ctfs->findActives(),
            fn (Ctf $ctf): bool => $this->access->peutVoir($ctf),
        ));

        return $this->render('dashboard/index.html.twig', [
            'user' => $user,
            'progression' => $progression,
            'raisons' => $raisons,
            'peutCreer' => $user !== null && $raisons === [],
            'ctfs' => $ctfs,
            // Seuls les certificats de l'agent connecté apparaissent sur son terminal.
            'certificats' => $user !== null ? array_slice($this->certificats->findForUser($user), 0, 6) : [],
        ]);
    }
}
