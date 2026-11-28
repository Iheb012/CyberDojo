<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\CtfCatalogSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ctf:seed',
    description: 'Génère de façon idempotente les 42 challenges CTF (6 par catégorie) et leurs artefacts',
)]
final class SeedCtfChallengesCommand extends Command
{
    public function __construct(private readonly CtfCatalogSeeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $result = $this->seeder->seed();

        $io->success(sprintf(
            'Catalogue CTF : %d challenge(s) créé(s), %d déjà présent(s) ignoré(s), %d badge(s) créé(s).',
            $result['created'],
            $result['skipped'],
            $result['badgesCreated'],
        ));

        return Command::SUCCESS;
    }
}
