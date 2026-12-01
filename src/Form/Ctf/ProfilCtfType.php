<?php

namespace App\Form\Ctf;

use App\Entity\ProfilCtf;
use App\Service\Ctf\AvatarCatalogue;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

final class ProfilCtfType extends AbstractType
{
    public function __construct(private readonly AvatarCatalogue $avatars)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('avatar', ChoiceType::class, [
                'label' => 'Avatar',
                'choices' => array_flip($this->avatars->liste()),
                'expanded' => true,
            ])
            ->add('photo', FileType::class, [
                'label' => 'Ou importer une photo',
                'mapped' => false,
                'required' => false,
                'attr' => ['accept' => 'image/png,image/jpeg,image/webp'],
                'constraints' => [new File(
                    maxSize: '1M',
                    mimeTypes: ['image/png', 'image/jpeg', 'image/webp'],
                    maxSizeMessage: 'Photo trop lourde (1 Mo maximum).',
                    mimeTypesMessage: 'Formats acceptés : PNG, JPEG, WebP.',
                )],
            ])
            ->add('retirerPhoto', CheckboxType::class, ['label' => 'Retirer ma photo', 'mapped' => false, 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ProfilCtf::class]);
    }
}
