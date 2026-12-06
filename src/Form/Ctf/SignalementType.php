<?php

namespace App\Form\Ctf;

use App\Entity\Ctf;
use App\Entity\CtfSignalement;
use App\Entity\User;
use App\Enum\CtfMotif;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Ticket de signalement d'un joueur. Les joueurs signalables sont fournis par le contrôleur. */
final class SignalementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<int, string> $noms */
        $noms = $options['noms'];
        $builder
            ->add('cible', ChoiceType::class, [
                'label' => 'Joueur signalé :',
                'choices' => $options['cibles'],
                'choice_value' => static fn (?User $u): string => null === $u ? '' : (string) $u->getId(),
                'choice_label' => static fn (User $u): string => $noms[(int) $u->getId()] ?? 'Joueur',
                'placeholder' => 'Choisir un joueur…',
                'invalid_message' => 'Choisissez un joueur de la liste.',
            ])
            ->add('motif', EnumType::class, [
                'label' => 'Motif :',
                'class' => CtfMotif::class,
                'choice_label' => static fn (CtfMotif $m): string => $m->label(),
            ])
            ->add('ctf', EntityType::class, [
                'label' => 'Mission concernée :',
                'class' => Ctf::class,
                'choice_label' => 'titre',
                'required' => false,
                'placeholder' => 'Aucune mission précise',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Ce qui s’est passé :',
                'empty_data' => '',
                'attr' => ['rows' => 3, 'maxlength' => 1000],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CtfSignalement::class, 'cibles' => [], 'noms' => []]);
        $resolver->setAllowedTypes('cibles', 'array');
        $resolver->setAllowedTypes('noms', 'array');
    }
}
