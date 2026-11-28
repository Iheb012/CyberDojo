<?php

namespace App\Controller;

use App\Entity\Certificat;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use App\Enum\StatutParticipation;
use App\Repository\CertificatRepository;
use App\Repository\ChallengeRepository;
use App\Repository\CoursRepository;
use App\Repository\ParticipationCtfRepository;
use App\Repository\SoumissionRepository;
use App\Repository\UserRepository;
use App\Service\CertificatPdfGenerator;
use App\Service\CtfEligibility;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use ZipArchive;

/**
 * Espace personnel des certificats. Toutes les données sont filtrées par l'agent
 * connecté : certificats personnels et certificats d'équipe dont il est membre.
 */
final class CertificatMeController extends AbstractController
{
    public function __construct(
        private readonly CertificatRepository $certificats,
        private readonly CertificatPdfGenerator $pdf,
        private readonly UserRepository $users,
        private readonly CoursRepository $cours,
        private readonly ChallengeRepository $challenges,
        private readonly SoumissionRepository $soumissions,
        private readonly ParticipationCtfRepository $participations,
        private readonly CtfEligibility $eligibility,
        private readonly string $projectDir,
    ) {
    }

    #[Route('/mes-certificats', name: 'app_certificats_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('certificat/mes.html.twig', [
            'certificats' => $this->certificats->findForUser($user),
        ]);
    }

    #[Route('/mes-certificats/telecharger', name: 'app_certificats_download', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function telecharger(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $codes = $this->codesDemandes($request);

        if ($codes === []) {
            $this->addFlash('error', 'Sélectionnez au moins un certificat à télécharger.');

            return $this->redirectToRoute('app_certificats_index');
        }

        /** @var list<array{certificat: Certificat, contenu: string}> $documents */
        $documents = [];
        $refuses = 0;
        foreach ($codes as $code) {
            $certificat = $this->certificats->findOneForUserByCode($user, $code);
            if ($certificat === null) {
                ++$refuses;

                continue;
            }
            $documents[] = [
                'certificat' => $certificat,
                'contenu' => $this->pdf->contenu($certificat, $this->projectDir),
            ];
        }

        if ($refuses > 0) {
            $this->addFlash('error', sprintf('%d certificat(s) non autorisé(s) ont été ignoré(s).', $refuses));
        }

        if ($documents === []) {
            $this->addFlash('error', 'Aucun certificat autorisé n\'a été sélectionné.');

            return $this->redirectToRoute('app_certificats_index');
        }

        if (count($documents) === 1) {
            return $this->pdfResponse($documents[0]['contenu'], $documents[0]['certificat']->getCode().'.pdf');
        }

        if (!class_exists(ZipArchive::class)) {
            $this->addFlash('warning', 'L\'extension ZIP n\'est pas disponible : seul le premier certificat est téléchargé.');

            return $this->pdfResponse($documents[0]['contenu'], $documents[0]['certificat']->getCode().'.pdf');
        }

        return $this->zipResponse($documents);
    }

    #[Route('/mes-certificats/{code}', name: 'app_certificat_me_show', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(string $code): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $certificat = $this->verifierPropriete($user, $code);

        return $this->render('certificat/voir.html.twig', ['certificat' => $certificat]);
    }

    #[Route('/mes-certificats/{code}/pdf', name: 'app_certificat_me_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function pdf(string $code): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $certificat = $this->verifierPropriete($user, $code);

        return $this->pdfResponse(
            $this->pdf->contenu($certificat, $this->projectDir),
            $certificat->getCode().'.pdf',
        );
    }

    #[Route('/mon-classement', name: 'app_classement', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function classement(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $lignes = [];
        foreach ($this->users->findAll() as $joueur) {
            $participations = $this->participationsPour($joueur);
            $terminees = count(array_filter(
                $participations,
                static fn (ParticipationCtf $p): bool => $p->getStatut() === StatutParticipation::Terminee,
            ));

            $lignes[] = [
                'user' => $joueur,
                'points' => $joueur->getPoints(),
                'scoreCtf' => array_sum(array_map(static fn (ParticipationCtf $p): int => $p->getScore(), $participations)),
                'participations' => count($participations),
                'terminees' => $terminees,
            ];
        }

        usort($lignes, static function (array $a, array $b): int {
            $comparaison = $b['points'] <=> $a['points'];
            if ($comparaison !== 0) {
                return $comparaison;
            }
            $comparaison = $b['scoreCtf'] <=> $a['scoreCtf'];
            if ($comparaison !== 0) {
                return $comparaison;
            }

            return strcasecmp($a['user']->getPseudo(), $b['user']->getPseudo());
        });

        foreach ($lignes as $index => &$ligne) {
            $ligne['rang'] = $index + 1;
        }
        unset($ligne);

        return $this->render('ctf/classement.html.twig', [
            'classement' => $lignes,
            'moi' => $user,
        ]);
    }

    #[Route('/mon-profil', name: 'app_profile', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function profil(): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $certificats = $this->certificats->findForUser($user);
        $coursPublies = $this->cours->findPublies();
        $coursCertifies = 0;
        foreach ($coursPublies as $cours) {
            if ($this->certificats->findForCours($user, $cours) !== null) {
                ++$coursCertifies;
            }
        }

        $challenges = $this->challenges->findActifs();
        $challengesResolus = 0;
        foreach ($challenges as $challenge) {
            if ($this->soumissions->aResolu($user, $challenge)) {
                ++$challengesResolus;
            }
        }

        $participations = $this->participationsPour($user);
        $participationsTerminees = count(array_filter(
            $participations,
            static fn (ParticipationCtf $p): bool => $p->getStatut() === StatutParticipation::Terminee,
        ));

        return $this->render('ctf/profil.html.twig', [
            'profil' => $user,
            'certificats' => $certificats,
            'coursPublies' => count($coursPublies),
            'coursCertifies' => $coursCertifies,
            'challengesActifs' => count($challenges),
            'challengesResolus' => $challengesResolus,
            'participations' => $participations,
            'participationsTerminees' => $participationsTerminees,
            'progression' => $this->eligibility->progression($user),
            'raisons' => $this->eligibility->raisonsManquantes($user),
        ]);
    }

    private function verifierPropriete(User $user, string $code): Certificat
    {
        $certificat = $this->certificats->findOneForUserByCode($user, $code);
        if ($certificat === null) {
            throw $this->createAccessDeniedException('Ce certificat ne vous appartient pas.');
        }

        return $certificat;
    }

    /** @return list<string> */
    private function codesDemandes(Request $request): array
    {
        $pieces = $request->request->all();
        $brut = null;
        foreach (['codes', 'certificats'] as $cle) {
            if (!array_key_exists($cle, $pieces)) {
                continue;
            }
            $brut = is_array($pieces[$cle]) ? $pieces[$cle] : [$pieces[$cle]];

            break;
        }
        if ($brut === null && array_key_exists('code', $pieces)) {
            $brut = [$pieces['code']];
        }
        if ($brut === null && str_contains((string) $request->headers->get('Content-Type'), 'json')) {
            /** @var array<string, mixed>|null $json */
            $json = json_decode((string) $request->getContent(), true);
            if (is_array($json)) {
                $brut = $json['codes'] ?? $json['certificats'] ?? [];
            }
        }

        $codes = [];
        foreach ((array) $brut as $valeur) {
            if (is_string($valeur) || is_int($valeur)) {
                $code = trim((string) $valeur);
                if ($code !== '' && !in_array($code, $codes, true)) {
                    $codes[] = $code;
                }
            }
        }

        return $codes;
    }

    private function pdfResponse(string $contenu, string $nomFichier): Response
    {
        return new Response($contenu, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $nomFichier),
            'Content-Length' => (string) strlen($contenu),
        ]);
    }

    /**
     * @param list<array{certificat: Certificat, contenu: string}> $documents
     */
    private function zipResponse(array $documents): Response
    {
        $dossier = $this->projectDir.'/var/tmp';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }

        $chemin = tempnam($dossier, 'certificats-');
        if ($chemin === false) {
            $this->addFlash('error', 'Impossible de créer l\'archive ZIP.');

            return $this->redirectToRoute('app_certificats_index');
        }

        $zip = new ZipArchive();
        if ($zip->open($chemin, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            unlink($chemin);
            $this->addFlash('error', 'Impossible de créer l\'archive ZIP.');

            return $this->redirectToRoute('app_certificats_index');
        }

        $utilises = [];
        foreach ($documents as $document) {
            $code = $document['certificat']->getCode();
            $nom = preg_replace('/[^A-Za-z0-9_-]/', '_', $code) ?: 'certificat';
            if (isset($utilises[$nom])) {
                ++$utilises[$nom];
                $nom .= '-'.$utilises[$nom];
            } else {
                $utilises[$nom] = 1;
            }
            $zip->addFromString($nom.'.pdf', $document['contenu']);
        }
        $zip->close();

        $contenu = (string) file_get_contents($chemin);
        unlink($chemin);

        return new Response($contenu, Response::HTTP_OK, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="certificats-cyberdojo.zip"',
            'Content-Length' => (string) strlen($contenu),
        ]);
    }

    /** @return list<ParticipationCtf> */
    private function participationsPour(User $user): array
    {
        /** @var list<ParticipationCtf> $participations */
        $participations = array_values($user->getParticipations()->toArray());
        $vues = [];
        foreach ($participations as $participation) {
            if ($participation->getId() !== null) {
                $vues[$participation->getId()] = true;
            }
        }

        foreach ($user->getEquipes() as $equipe) {
            foreach ($this->participations->findBy(['equipe' => $equipe]) as $participation) {
                $id = $participation->getId();
                if ($id !== null && !isset($vues[$id])) {
                    $vues[$id] = true;
                    $participations[] = $participation;
                }
            }
        }

        return $participations;
    }
}
