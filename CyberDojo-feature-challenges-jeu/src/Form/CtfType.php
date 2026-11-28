<?php

namespace App\Form;

use App\Entity\Challenge;
use App\Entity\Ctf;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CtfType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Nom de la mission',
                'attr' => ['placeholder' => 'Ex. : CyberDojo Black Badge'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Briefing de la mission',
                'attr' => ['rows' => 5, 'placeholder' => 'Objectif, contexte, règles…'],
            ])
            ->add('icone', ChoiceType::class, [
                'label' => 'Icône symbolique',
                'choices' => array_combine(Ctf::ICONES, Ctf::ICONES),
                'attr' => ['class' => 'cd-select-icon'],
            ])
            ->add('difficulte', ChoiceType::class, [
                'label' => 'Difficulté',
                'choices' => [
                    'Facile' => 'facile',
                    'Moyen' => 'moyen',
                    'Difficile' => 'difficile',
                ],
            ])
            ->add('mode', ChoiceType::class, [
                'label' => 'Mode de jeu',
                'choices' => [
                    'Solo' => Ctf::MODE_SOLO,
                    'Équipe (2 personnes minimum)' => Ctf::MODE_EQUIPE,
                ],
            ])
            ->add('pointsRequis', IntegerType::class, [
                'label' => 'Points requis',
                'attr' => ['min' => 0],
            ])
            ->add('dateDebut', DateTimeType::class, [
                'label' => 'Ouverture (optionnel)',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('dateFin', DateTimeType::class, [
                'label' => 'Clôture (optionnelle)',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('challenges', EntityType::class, [
                'class' => Challenge::class,
                'choice_label' => 'titre',
                'multiple' => true,
                'expanded' => true,
                'mapped' => false,
                'label' => 'Épreuves de la CTF',
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('c')
                    ->andWhere('c.actif = true')
                    ->orderBy('c.id', 'ASC'),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Ctf::class,
        ]);
    }
}
