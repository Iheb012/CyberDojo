<?php

declare(strict_types=1);

namespace App\Twig;

use App\Service\BeltService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class BeltExtension extends AbstractExtension
{
    public function __construct(private readonly BeltService $belts)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('belt', $this->belts->forPoints(...)),
        ];
    }
}
