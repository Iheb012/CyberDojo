<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Challenge;
use App\Entity\DefiSemaine;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EntityType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WeeklyChallengeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('challenge', EntityType::class, [
                'label' => 'Challenge',
                'class' => Challenge::class,
                'choice_label' => 'titre',
                'query_builder' => fn ($repo) => $repo->createQueryBuilder('c')->orderBy('c.titre', 'ASC'),
            ])
            ->add('debut', DateTimeType::class, [
                'label' => 'Début',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('fin', DateTimeType::class, [
                'label' => 'Fin',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DefiSemaine::class]);
    }
}
