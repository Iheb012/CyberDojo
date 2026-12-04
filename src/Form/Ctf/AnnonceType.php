<?php

namespace App\Form\Ctf;

use App\Entity\CtfAnnonce;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class AnnonceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'Titre :', 'empty_data' => '', 'attr' => ['maxlength' => 120]])
            ->add('contenu', TextareaType::class, ['label' => 'Information :', 'empty_data' => '', 'attr' => ['rows' => 3, 'maxlength' => 1000]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CtfAnnonce::class]);
    }
}
