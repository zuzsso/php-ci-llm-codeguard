<?php

declare(strict_types=1);

namespace CodeGuard\Model\DiffExtract;

use CodeGuard\Model\DiffExtract\Service\GitDiffExtractor;
use CodeGuard\Model\DiffExtract\UseCase\DiffExtractorInterface;
use DiManifest\AbstractDependencyInjection;

use function DI\autowire;

class DiffExtractDiDefinitions extends AbstractDependencyInjection
{
    public static function getDependencies(): array
    {
        return [
            DiffExtractorInterface::class => autowire(GitDiffExtractor::class)
        ];
    }
}