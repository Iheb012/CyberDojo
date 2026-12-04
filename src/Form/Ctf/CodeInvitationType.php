<?php

namespace App\Form\Ctf;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class CodeInvitationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('code', TextType::class, [
            'label' => 'Code d’invitation',
            'attr' => ['maxlength' => 12, 'autocomplete' => 'off', 'style' => 'text-transform:uppercase'],
            'constraints' => [new NotBlank(message: 'Saisissez le code reçu.'), new Length(max: 12)],
        ]);
    }
}
