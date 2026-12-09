<?php

declare(strict_types=1);

namespace CodeGuard;

use DiManifest\AbstractDependencyInjection;

class CodeguardDiDefinitions extends AbstractDependencyInjection
{
    public static function getDependencies(): array
    {
        return array_merge(
            // Add any other dependency definitions according to php-di/php-di, that need to be published
        );
    }
}
