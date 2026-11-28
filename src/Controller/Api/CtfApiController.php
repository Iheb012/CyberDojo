<?php

namespace App\Controller\Api;

use App\Entity\Challenge;
use App\Entity\Ctf;
use App\Entity\Soumission;
use App\Entity\User;
use App\Repository\SoumissionRepository;
use App\Security\Voter\CtfVoter;
use App\Service\CtfAccessManager;
use App\Service\CtfCompletionService;
use App\Service\FlagChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class CtfApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SoumissionRepository $soumissions,
        private readonly FlagChecker $flags,
        private readonly CtfAccessManager $access,
        private readonly CtfCompletionService $completion,
    ) {
    }

    #[Route('/api/ctf/{slug}/challenges/{id<\d+>}/flag', name: 'app_ctf_flag', methods: ['POST'])]
    public function flag(
        #[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf,
        int $id,
        Request $request,
        RateLimiterFactory $flagSubmissionLimiter,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('ctf-flag-'.$ctf->getId(), (string) $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }
        if (!$this->isGranted(CtfVoter::VIEW, $ctf)) {
            return $this->json(['error' => 'Accès refusé à cette CTF.'], 403);
        }

        $participation = $this->access->getParticipation($ctf);
        if ($participation === null) {
            return $this->json(['error' => 'Vous ne participez pas à cette mission.'], 403);
        }

        $challenge = $this->em->getRepository(Challenge::class)->find($id);
        if ($challenge === null || !$challenge->isActif() || $challenge->getCtf() !== $ctf) {
            return $this->json(['error' => 'Épreuve introuvable dans cette CTF.'], 404);
        }

        $limite = $flagSubmissionLimiter->create(
            ($request->getClientIp() ?? 'inconnu').'-ctf'.$ctf->getId().'-'.$id
        )->consume();
        if (!$limite->isAccepted()) {
            $attente = max(1, $limite->getRetryAfter()->getTimestamp() - time());

            return $this->json(['error' => 'Trop d’essais.'], 429, ['Retry-After' => (string) $attente]);
        }

        $data = json_decode($request->getContent(), true);
        $flag = is_array($data) && is_string($data['flag'] ?? null) ? trim($data['flag']) : '';
        if ($flag === '' || strlen($flag) > 200) {
            return $this->json(['error' => 'Flag invalide.'], 400);
        }

        if (!$this->flags->check($challenge, $flag)) {
            return $this->json(['correct' => false, 'message' => 'Mauvais flag.']);
        }

        $dejaResolu = $participation->aResolu($challenge);
        $user = $this->access->getCurrentUser();
        if ($user !== null && !$this->soumissions->aResolu($user, $challenge)) {
            $soumission = (new Soumission())
                ->setUser($user)
                ->setChallenge($challenge)
                ->setFlagSoumis($flag)
                ->setCorrect(true);
            $this->em->persist($soumission);
            $user->ajouterPoints($challenge->getPoints());
        }

        if (!$dejaResolu) {
            $participation->marquerResolue($challenge);
            $participation->setScore($participation->getScore() + $challenge->getPoints());
            $this->em->flush();
        }

        $terminee = $this->completion->synchroniser($participation);

        return $this->json([
            'correct' => true,
            'message' => $dejaResolu ? 'Épreuve déjà validée.' : 'Flag correct !',
            'dejaResolu' => $dejaResolu,
            'ctfTerminee' => $terminee,
            'certificat' => $terminee ? $this->certificatCode($participation, $ctf) : null,
        ]);
    }

    private function certificatCode($participation, Ctf $ctf): ?string
    {
        $equipe = $participation->getEquipe();
        $user = $participation->getUser();
        if ($equipe === null && $user === null) {
            return null;
        }

        $certificat = $equipe !== null
            ? $this->em->getRepository(\App\Entity\Certificat::class)->findOneBy([
                'equipe' => $equipe,
                'ctf' => $ctf,
                'type' => \App\Enum\TypeCertificat::Ctf,
            ])
            : $this->em->getRepository(\App\Entity\Certificat::class)->findOneBy([
                'destinataire' => $user,
                'ctf' => $ctf,
                'type' => \App\Enum\TypeCertificat::Ctf,
            ]);

        return $certificat?->getCode();
    }
}
