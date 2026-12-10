<?php

declare(strict_types=1);

namespace CodeGuard\Controller;

use CodeGuard\Controller\CLI\Review\ReviewController;
use DiManifest\AbstractDependencyInjection;

use function DI\autowire;

class CodeGuardControllerDiDefinitions extends AbstractDependencyInjection
{
    public static function getDependencies(): array
    {
        return [
            ReviewController::class => autowire(ReviewController::class),
        ];
    }
}