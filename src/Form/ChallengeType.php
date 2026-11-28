<?php

declare(strict_types=1);

namespace App\Form;

use App\Challenge\ChallengeCategories;
use App\Entity\Challenge;
use App\Enum\Difficulty;
use App\Repository\ChallengeRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

final class ChallengeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $current = $options['data'] ?? null;
        $currentId = $current instanceof Challenge ? $current->getId() : null;

        $builder
            ->add('titre', TextType::class, ['label' => 'Titre'])
            ->add('descriptionCourte', TextareaType::class, ['label' => 'Description courte'])
            ->add('enonce', TextareaType::class, ['label' => 'Énoncé'])
            ->add('categorie', ChoiceType::class, [
                'label' => 'Catégorie',
                'choices' => array_combine(ChallengeCategories::ALL, ChallengeCategories::ALL),
            ])
            ->add('difficulte', EnumType::class, [
                'label' => 'Difficulté',
                'class' => Difficulty::class,
                'choice_label' => fn (Difficulty $difficulty) => $difficulty->label(),
            ])
            ->add('points', IntegerType::class, ['label' => 'Points'])
            ->add('indice', TextareaType::class, [
                'label' => 'Indice',
                'required' => false,
            ])
            ->add('coutIndice', IntegerType::class, ['label' => 'Coût de l\'indice'])
            ->add('solution', TextareaType::class, [
                'label' => 'Solution / Walkthrough (admin uniquement)',
                'required' => false,
            ])
            ->add('salle', ChoiceType::class, [
                'label' => 'Salle du jeu (optionnel)',
                'required' => false,
                'placeholder' => 'Aucune salle assignée',
                'choices' => Challenge::ROOMS,
            ])
            ->add('typeObjet', ChoiceType::class, [
                'label' => 'Type d\'objet 2D',
                'required' => false,
                'placeholder' => 'Par défaut',
                'choices' => Challenge::OBJECT_TYPES,
            ])
            ->add('posX', IntegerType::class, [
                'label' => 'Position X (tuile)',
                'required' => false,
            ])
            ->add('posY', IntegerType::class, [
                'label' => 'Position Y (tuile)',
                'required' => false,
            ])
            ->add('prerequis', EntityType::class, [
                'label' => 'Challenge prérequis',
                'class' => Challenge::class,
                'choice_label' => 'titre',
                'required' => false,
                'placeholder' => 'Aucun prérequis',
                'query_builder' => static function (ChallengeRepository $repo) use ($currentId) {
                    $qb = $repo->createQueryBuilder('c')->orderBy('c.titre', 'ASC');
                    if ($currentId !== null) {
                        $qb->andWhere('c.id != :currentId')->setParameter('currentId', $currentId);
                    }

                    return $qb;
                },
            ])
            ->add('actif', CheckboxType::class, [
                'label' => 'Challenge actif',
                'required' => false,
            ])
            ->add('plainFlag', TextType::class, [
                'label' => 'Flag en clair',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'autocomplete' => 'off',
                    'placeholder' => $options['flag_required'] ? 'Obligatoire à la création' : 'Laisser vide pour conserver le hash',
                ],
            ])
            ->add('pieceJointe', FileType::class, [
                'label' => 'Fichier joint',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(maxSize: '8M', mimeTypes: [
                        'application/pdf',
                        'application/zip',
                        'application/x-zip-compressed',
                        'text/plain',
                        'image/png',
                        'image/jpeg',
                        'image/webp',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Challenge::class,
            'flag_required' => false,
        ]);
        $resolver->setAllowedTypes('flag_required', 'bool');
    }
}
