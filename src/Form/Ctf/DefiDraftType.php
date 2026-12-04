<?php

namespace App\Form\Ctf;

use App\Dto\DefiDraft;
use App\Enum\CtfCategorie;
use App\Enum\CtfDifficulte;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DefiDraftType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['empty_data' => '', 'label' => 'Titre du défi :', 'attr' => ['maxlength' => 80]])
            ->add('categorie', EnumType::class, [
                'label' => 'Catégorie :',
                'class' => CtfCategorie::class,
                'choice_label' => static fn (CtfCategorie $c): string => $c->label(),
                'choice_attr' => static fn (CtfCategorie $c): array => ['data-points' => $c->points()],
                'expanded' => true,
            ])
            ->add('difficulte', EnumType::class, [
                'label' => 'Difficulté :',
                'class' => CtfDifficulte::class,
                'choice_label' => static fn (CtfDifficulte $d): string => $d->label(),
                'expanded' => true,
            ])
            ->add('auteur', TextType::class, ['empty_data' => '', 'required' => false, 'label' => 'Auteur :', 'attr' => ['maxlength' => 40, 'placeholder' => 'CyberDojo']])
            ->add('enonce', TextareaType::class, ['empty_data' => '', 'label' => 'Énoncé complet :', 'attr' => ['rows' => 5, 'maxlength' => 4000]])
            ->add('flag', TextType::class, ['empty_data' => '', 'label' => 'Flag du défi :', 'attr' => ['autocomplete' => 'off', 'maxlength' => 120, 'placeholder' => 'CyberDojo{...}']])
            ->add('fichiers', FileType::class, [
                'label' => 'Documents à télécharger :',
                'mapped' => true,
                'required' => false,
                'multiple' => true,
                'attr' => ['class' => 'field'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DefiDraft::class]);
    }
}
