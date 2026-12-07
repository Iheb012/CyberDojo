<?php

namespace App\Form;

use App\Entity\Lab;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Admin form of a lab. The flag of a docker lab is typed in clear here and stored hashed (never shown again). */
class LabType extends AbstractType
{
    /** docker-compose paths allowed under public/labs/: "<folder>/<file>.yml", no "..", no absolute path. */
    public const COMPOSE_PATTERN = '/^[a-z0-9][a-z0-9_-]*\/[a-z0-9][a-z0-9._-]*\.ya?ml$/i';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'Titre', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 160)]])
            ->add('description', TextareaType::class, [
                'label' => 'Énoncé (affiché au joueur)',
                'attr' => ['rows' => 4],
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => ['Simulé dans le jeu (terminal JS)' => Lab::TYPE_SIMULATED, 'Docker (sur la machine du joueur)' => Lab::TYPE_DOCKER],
            ])
            ->add('dureeSecondes', IntegerType::class, [
                'label' => 'Durée (secondes)',
                'help' => '600 = 10 minutes. Minimum 60.',
                'constraints' => [new Assert\Range(min: 60, max: 14400)],
            ])
            ->add('points', IntegerType::class, ['label' => 'Points', 'constraints' => [new Assert\Range(min: 0, max: 1000)]])
            ->add('ordre', IntegerType::class, ['label' => 'Ordre dans le module'])
            ->add('actif', null, ['label' => 'Actif (visible par les joueurs)', 'required' => false])
            ->add('scenario', TextareaType::class, [
                'label' => 'Scénario JSON (labs simulés)',
                'required' => false,
                'help' => '{{FLAG}} est remplacé par le flag de la session. Voir docs/courses-and-labs.md.',
                'attr' => ['rows' => 14, 'spellcheck' => 'false', 'style' => 'font-family: monospace;'],
            ])
            ->add('fichierCompose', TextType::class, [
                'label' => 'Fichier docker-compose (labs Docker)',
                'required' => false,
                'help' => 'Chemin sous public/labs/, ex: web-hidden-files/docker-compose.yml',
            ])
            ->add('flag', TextType::class, [
                'label' => 'Flag (labs Docker)',
                'mapped' => false,
                'required' => false,
                'help' => 'Laisser vide pour conserver le flag actuel. Il est enregistré haché.',
                'attr' => ['autocomplete' => 'off'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Lab::class,
            'constraints' => [new Assert\Callback([self::class, 'validateByType'])],
        ]);
    }

    public static function validateByType(Lab $lab, ExecutionContextInterface $context): void
    {
        if ($lab->isDocker()) {
            $compose = $lab->getFichierCompose() ?? '';
            if (1 !== preg_match(self::COMPOSE_PATTERN, $compose)) {
                $context->buildViolation('Chemin invalide : attendu "dossier/fichier.yml" sous public/labs/ (sans « .. »).')
                    ->atPath('fichierCompose')->addViolation();
            }
            $flag = trim((string) $context->getRoot()->get('flag')->getData());
            if ('' === $flag && null === $lab->getFlagHash()) {
                $context->buildViolation('Un lab Docker a besoin d\'un flag.')->atPath('flag')->addViolation();
            }

            return;
        }

        foreach (self::scenarioErrors($lab->getScenario()) as $error) {
            $context->buildViolation($error)->atPath('scenario')->addViolation();
        }
    }

    /** @return list<string> */
    public static function scenarioErrors(?string $json): array
    {
        if (null === $json || '' === trim($json)) {
            return ['Un lab simulé a besoin d\'un scénario JSON.'];
        }
        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return ['JSON invalide : '.$e->getMessage()];
        }
        if (!is_array($data) || array_is_list($data) && [] !== $data) {
            return ['Le scénario doit être un objet JSON ({ ... }).'];
        }

        $errors = [];
        $files = $data['files'] ?? [];
        if (!is_array($files) || ([] !== $files && array_is_list($files))) {
            $errors[] = '« files » doit être un objet { "/chemin": "contenu" }.';
        } else {
            foreach ($files as $path => $content) {
                if (!is_string($path) || !str_starts_with($path, '/') || !is_string($content)) {
                    $errors[] = sprintf('Fichier invalide « %s » : chemin absolu et contenu texte attendus.', (string) $path);
                    break;
                }
            }
        }

        $commands = $data['commands'] ?? [];
        if (!is_array($commands) || ([] !== $commands && !array_is_list($commands))) {
            $errors[] = '« commands » doit être une liste [ { "match": "...", "output": "..." } ].';
        } else {
            foreach ($commands as $i => $command) {
                if (!is_array($command) || !is_string($command['match'] ?? null) || !is_string($command['output'] ?? '')) {
                    $errors[] = sprintf('commands[%d] : « match » et « output » (texte) attendus.', $i);
                } elseif (false === @preg_match('~'.str_replace('~', '\~', $command['match']).'~', '')) {
                    $errors[] = sprintf('commands[%d] : expression régulière invalide.', $i);
                }
            }
        }

        if (!str_contains($json, '{{FLAG}}')) {
            $errors[] = 'Aucun {{FLAG}} dans le scénario : le joueur ne pourrait pas trouver le flag.';
        }

        return $errors;
    }
}
