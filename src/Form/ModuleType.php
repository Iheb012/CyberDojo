<?php

namespace App\Form;

use App\Entity\Module;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ModuleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', null, [
                'attr' => ['placeholder' => 'Ex: Module 1 — Introduction et concepts clés'],
            ])
            ->add('contenu', null, [
                'attr' => [
                    'rows' => 6,
                    'placeholder' => 'Saisissez le contenu pédagogique, les objectifs et les exercices de ce module...',
                ],
            ])
            ->add('ordre')
            ->add('slot', null, [
                'label' => 'Emplacement dans la salle (optionnel)',
                'required' => false,
                'attr' => ['placeholder' => 'Ex: web-01 (identifiant d\'un slot de la carte)'],
            ])
            ->add('fichierPdf', FileType::class, [
                'label' => 'Fichier PDF (optionnel)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '100M',
                        'mimeTypes' => [
                            'application/pdf',
                            'application/x-pdf',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader un fichier PDF valide.',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Module::class,
        ]);
    }
}