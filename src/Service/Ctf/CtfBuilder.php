<?php

namespace App\Service\Ctf;

use App\Dto\CtfDraft;
use App\Entity\Ctf;
use App\Entity\CtfDefi;
use App\Entity\User;
use App\Enum\CtfCategorie;
use App\Service\FlagChecker;
use Doctrine\ORM\EntityManagerInterface;

/** Transforme un brouillon validé en mission publiée ; les flags sont hachés, jamais stockés en clair. */
final class CtfBuilder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FlagChecker $flagChecker,
        private readonly FichierService $fichiers,
    ) {
    }

    public function publier(User $createur, CtfDraft $draft): Ctf
    {
        $ctf = (new Ctf())
            ->setTitre($draft->titre)
            ->setDescription('' !== trim($draft->description) ? $draft->description : $this->descriptionAuto($draft))
            ->setAgentsMin($draft->agentsMin)
            ->setDebutLe($draft->debutLe)
            ->setFinLe($draft->finLe)
            ->setCreateur($createur);

        foreach ($draft->defis as $brouillon) {
            $categorie = $brouillon->categorie ?? CtfCategorie::Web;
            $defi = (new CtfDefi())
                ->setTitre($brouillon->titre)
                ->setCategorie($categorie)
                ->setDifficulte($brouillon->difficulte)
                ->setAuteur($brouillon->auteur)
                ->setEnonce($brouillon->enonce)
                ->setFlagHash($this->flagChecker->hash($brouillon->flag));
            foreach ($brouillon->fichiers as $upload) {
                $defi->addFichier($this->fichiers->depuisUpload($upload));
            }
            $ctf->addDefi($defi);
        }
        $ctf->setIcone($this->icone($ctf));

        $this->entityManager->persist($ctf);
        $this->entityManager->flush();

        return $ctf;
    }

    private function descriptionAuto(CtfDraft $draft): string
    {
        $titres = array_map(static fn ($d): string => $d->titre, $draft->defis);

        return \sprintf('%d défi(s) : %s.', \count($titres), implode(', ', $titres));
    }

    /** Icône de la carte, déduite de la catégorie dominante (première en cas d'égalité). */
    private function icone(Ctf $ctf): string
    {
        $comptes = [];
        foreach ($ctf->getDefis() as $defi) {
            $cle = $defi->getCategorie()->value;
            $comptes[$cle] = ($comptes[$cle] ?? 0) + 1;
        }
        arsort($comptes);

        return match (array_key_first($comptes)) {
            CtfCategorie::Crypto->value => 'crypto',
            CtfCategorie::Systeme->value => 'serveur',
            default => 'reseau',
        };
    }
}
