<?php

namespace App\Service\Ctf;

use App\Entity\ProfilCtf;
use App\Entity\User;
use App\Repository\CtfParticipationRepository;
use App\Repository\EquipeMembreRepository;
use App\Repository\ProfilCtfRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** « Mon bureau » : profil du joueur, statistiques, badges et photo. */
final class ProfilCtfService
{
    public const VICTOIRES_MAITRE = 3;
    public const SECONDES_SPEEDRUNNER = 900;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProfilCtfRepository $profils,
        private readonly CtfParticipationRepository $participations,
        private readonly EquipeMembreRepository $membres,
        #[Autowire('%kernel.project_dir%/public/uploads/ctf-avatars')]
        private readonly string $dossierPhotos,
    ) {
    }

    /** Le profil, créé à la première visite avec des valeurs tirées de l'e-mail. */
    public function pour(User $user): ProfilCtf
    {
        $profil = $this->profils->findOneByUser($user);
        if (null !== $profil) {
            return $profil;
        }

        $parties = preg_split('/[._\-+]+/', explode('@', (string) $user->getEmail())[0]) ?: [];
        $profil = (new ProfilCtf())
            ->setUser($user)
            ->setPrenom(ucfirst($parties[0] ?? '') ?: 'Agent')
            ->setNom(ucfirst($parties[1] ?? '') ?: 'Anonyme');
        $this->entityManager->persist($profil);
        $this->entityManager->flush();

        return $profil;
    }

    /**
     * @return array{participes: int, victoires: int, rangMoyen: float|null, equipes: list<string>, badges: list<array{code: string, label: string}>}
     */
    public function statistiques(User $user): array
    {
        $stats = $this->participations->statistiques($user);

        $badges = [];
        if ($stats['victoires'] >= self::VICTOIRES_MAITRE) {
            $badges[] = ['code' => 'maitre', 'label' => 'Maître CTF'];
        }
        if (null !== $stats['plusCourte'] && $stats['plusCourte'] <= self::SECONDES_SPEEDRUNNER) {
            $badges[] = ['code' => 'speedrunner', 'label' => 'Speedrunner'];
        }
        if ($this->membres->estCapitaine($user)) {
            $badges[] = ['code' => 'chef', 'label' => 'Chef d’équipe'];
        }

        return [
            'participes' => $stats['participes'],
            'victoires' => $stats['victoires'],
            'rangMoyen' => $stats['rangMoyen'],
            'equipes' => $this->membres->nomsEquipesRejointes($user),
            'badges' => $badges,
        ];
    }

    /** Enregistre le profil ; une photo importée remplace l'ancienne et prend le pas sur le préréglage. */
    public function enregistrer(ProfilCtf $profil, ?UploadedFile $photo, bool $retirerPhoto = false): void
    {
        if (null !== $photo) {
            $this->supprimerPhoto($profil);
            $extension = $photo->guessExtension() ?: 'png';
            $nom = bin2hex(random_bytes(12)).'.'.$extension;
            $photo->move($this->dossierPhotos, $nom);
            $profil->setPhoto($nom);
        } elseif ($retirerPhoto) {
            $this->supprimerPhoto($profil);
        }

        $profil->touch();
        $this->entityManager->flush();
    }

    private function supprimerPhoto(ProfilCtf $profil): void
    {
        $actuelle = $profil->getPhoto();
        if (null !== $actuelle && 1 === preg_match('/^[a-f0-9]{24}\.[a-z]{3,4}$/', $actuelle)) {
            @unlink($this->dossierPhotos.'/'.$actuelle);
        }
        $profil->setPhoto(null);
    }
}
