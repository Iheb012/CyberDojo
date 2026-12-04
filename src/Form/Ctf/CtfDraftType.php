<?php

namespace App\Form\Ctf;

use App\Dto\CtfDraft;
use App\Dto\DefiDraft;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CtfDraftType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['empty_data' => '', 'label' => 'Titre de la mission :', 'attr' => ['maxlength' => 80]])
            ->add('description', TextareaType::class, ['empty_data' => '', 'label' => 'Description :', 'required' => false, 'attr' => ['rows' => 2, 'maxlength' => 500]])
            ->add('agentsMin', ChoiceType::class, [
                'label' => 'Agents minimum :',
                'choices' => ['Solo possible' => 1, '2 agents' => 2, '3 agents' => 3, '4 agents' => 4],
            ])
            ->add('debutLe', DateTimeType::class, [
                'label' => 'Début (vide = dès la publication) :',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('finLe', DateTimeType::class, [
                'label' => 'Fin (vide = sans limite) :',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('defis', CollectionType::class, [
                'label' => false,
                'entry_type' => DefiDraftType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype_data' => new DefiDraft(),
                'error_bubbling' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CtfDraft::class]);
    }
}
