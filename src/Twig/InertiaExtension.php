<?php

declare(strict_types=1);

namespace Jh3ady\InertiaBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class InertiaExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('inertia', [InertiaRuntime::class, 'renderRoot'], ['is_safe' => ['html']]),
        ];
    }
}
