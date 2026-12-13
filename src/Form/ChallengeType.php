<?php

namespace App\Form;

use App\Entity\Challenge;
use App\Entity\Module;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Admin form of a challenge. A challenge belongs either to a course module (it then opens in the course
 * window once the module is done) or to a room slot (dojo, CTF, rewards...). The flag is typed in clear and
 * stored hashed; it is never shown again.
 */
class ChallengeType extends AbstractType
{
    /** @param list<string> $rooms ids of the game rooms (game.maps) */
    public function __construct(private readonly array $rooms = [])
    {
    }

    /** Rooms where loose challenges can be placed: course rooms only show modules. */
    public static function placeableRooms(array $rooms): array
    {
        return array_values(array_filter($rooms, static fn (string $id): bool => !str_starts_with($id, 'course_')));
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Challenge $current */
        $current = $builder->getData();
        $rooms = self::placeableRooms($this->rooms);

        $builder
            ->add('titre', TextType::class, ['label' => 'Titre', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 160)]])
            ->add('enonce', TextareaType::class, ['label' => 'Énoncé', 'attr' => ['rows' => 5], 'constraints' => [new Assert\NotBlank()]])
            ->add('difficulte', ChoiceType::class, [
                'label' => 'Difficulté',
                'choices' => ['Facile' => 'facile', 'Moyen' => 'moyen', 'Difficile' => 'difficile'],
            ])
            ->add('points', IntegerType::class, ['label' => 'Points', 'constraints' => [new Assert\Range(min: 0, max: 1000)]])
            ->add('flag', TextType::class, [
                'label' => 'Flag',
                'mapped' => false,
                'required' => false,
                'help' => 'Ex: CYBERDOJO{mon_flag}. Laisser vide pour conserver le flag actuel. Il est enregistré haché.',
                'attr' => ['autocomplete' => 'off'],
            ])
            ->add('indice', TextareaType::class, ['label' => 'Indice (optionnel)', 'required' => false, 'attr' => ['rows' => 2]])
            ->add('coutIndice', IntegerType::class, ['label' => "Coût de l'indice (points)", 'constraints' => [new Assert\Range(min: 0, max: 1000)]])
            ->add('fichierJoint', TextType::class, [
                'label' => 'Fichier joint (optionnel)',
                'required' => false,
                'help' => 'Un chemin du site (/uploads/...) ou une URL https://',
            ])
            ->add('module', EntityType::class, [
                'class' => Module::class,
                'label' => 'Module de cours',
                'required' => false,
                'placeholder' => '— Aucun (défi placé dans une salle) —',
                'choice_label' => static fn (Module $m): string => ($m->getCourse()?->getTitre() ?? '—').' › '.$m->getTitre(),
                'help' => 'Un défi de module s\'ouvre dans la fenêtre de cours une fois le module terminé.',
            ])
            ->add('salle', ChoiceType::class, [
                'label' => 'Salle (défis hors module)',
                'required' => false,
                'placeholder' => '—',
                'choices' => array_combine($rooms, $rooms),
            ])
            ->add('slot', TextType::class, ['label' => 'Emplacement dans la salle (hors module)', 'required' => false, 'help' => 'Ex: ctf-01 (identifiant d\'un slot de la carte)'])
            ->add('typeObjet', ChoiceType::class, [
                'label' => 'Objet dessiné dans la salle',
                'choices' => ['Terminal' => 'terminal', 'Coffre' => 'coffre', 'Porte' => 'porte', 'Serveur' => 'serveur'],
            ])
            ->add('prerequis', EntityType::class, [
                'class' => Challenge::class,
                'label' => 'Défi à réussir avant (optionnel)',
                'required' => false,
                'placeholder' => '— Aucun —',
                'choice_label' => 'titre',
                'query_builder' => static function (EntityRepository $repository) use ($current) {
                    $query = $repository->createQueryBuilder('c')->orderBy('c.titre', 'ASC');
                    if (null !== $current->getId()) {
                        $query->andWhere('c.id != :self')->setParameter('self', $current->getId());
                    }

                    return $query;
                },
            ])
            ->add('actif', null, ['label' => 'Actif (visible par les joueurs)', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Challenge::class,
            'constraints' => [new Assert\Callback($this->validate(...))],
        ]);
    }

    public function validate(Challenge $challenge, ExecutionContextInterface $context): void
    {
        $flag = trim((string) $context->getRoot()->get('flag')->getData());
        foreach (self::problems($challenge, $flag, $this->rooms) as $path => $message) {
            $context->buildViolation($message)->atPath($path)->addViolation();
        }
    }

    /**
     * Cross-field rules, as a plain function so they can be tested without a form.
     *
     * @param list<string> $rooms
     *
     * @return array<string, string> field => message
     */
    public static function problems(Challenge $challenge, string $flag, array $rooms): array
    {
        $problems = [];
        if ('' === $flag && '' === (string) $challenge->getFlagHash()) {
            $problems['flag'] = 'Un défi a besoin d\'un flag.';
        }
        if ('' !== $flag && (strlen($flag) > 200 || 1 !== preg_match('/^\S.*\S$|^\S$/', $flag))) {
            $problems['flag'] = 'Flag invalide (200 caractères maximum, sans espace au début ou à la fin).';
        }

        $attachment = (string) $challenge->getFichierJoint();
        if ('' !== $attachment && 1 !== preg_match('~^(/(?!/)|https://)~', $attachment)) {
            $problems['fichierJoint'] = 'Le fichier joint doit être un chemin commençant par « / » ou une URL https://.';
        }

        if (null === $challenge->getModule()) {
            $salle = (string) $challenge->getSalle();
            $slot = (string) $challenge->getSlot();
            if ('' !== $slot && '' === $salle) {
                $problems['salle'] = 'Choisissez la salle de cet emplacement.';
            }
            if ('' !== $salle && !in_array($salle, self::placeableRooms($rooms), true)) {
                $problems['salle'] = 'Salle inconnue ou réservée aux modules de cours.';
            }
            if ('' !== $slot && 1 !== preg_match('/^[a-z0-9][a-z0-9_-]{0,48}$/i', $slot)) {
                $problems['slot'] = 'Identifiant de slot invalide (lettres, chiffres, - et _).';
            }
        }

        $prerequis = $challenge->getPrerequis();
        if (null !== $prerequis && null !== $challenge->getId() && $prerequis->getId() === $challenge->getId()) {
            $problems['prerequis'] = 'Un défi ne peut pas être son propre prérequis.';
        }

        return $problems;
    }
}
