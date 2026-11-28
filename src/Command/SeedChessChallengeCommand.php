<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\ChessLabService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ctf:seed-chess',
    description: 'Ajoute de façon idempotente le challenge interactif Chess CTF – Beat the AI',
)]
final class SeedChessChallengeCommand extends Command
{
    public function __construct(private readonly ChessLabService $chessLab)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $created = $this->chessLab->seedChallengeIfMissing();

        if ($created) {
            $io->success('Challenge "Chess CTF – Beat the AI" créé.');
        } else {
            $io->note('Challenge "Chess CTF – Beat the AI" déjà présent (ignoré).');
        }

        return Command::SUCCESS;
    }
}
