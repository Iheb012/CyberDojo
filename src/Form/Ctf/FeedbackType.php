<?php

namespace App\Form\Ctf;

use App\Entity\CtfFeedback;
use App\Enum\CtfFeedbackType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FeedbackType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', EnumType::class, [
                'label' => 'Type :',
                'class' => CtfFeedbackType::class,
                'choice_label' => static fn (CtfFeedbackType $t): string => $t->label(),
            ])
            ->add('note', ChoiceType::class, [
                'label' => 'Note :',
                'choices' => ['★★★★★ (5)' => 5, '★★★★ (4)' => 4, '★★★ (3)' => 3, '★★ (2)' => 2, '★ (1)' => 1],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Votre message :',
                'empty_data' => '',
                'attr' => ['rows' => 3, 'maxlength' => 1000],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CtfFeedback::class]);
    }
}
