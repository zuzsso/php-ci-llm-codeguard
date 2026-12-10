<?php

declare(strict_types=1);

namespace CodeGuard\View;

use CodeGuard\View\Service\ReportFormatCreator;
use CodeGuard\View\UseCase\CreateReportFormat;
use DiManifest\AbstractDependencyInjection;

use function DI\autowire;

class CodeGuardViewDiDefinitions extends AbstractDependencyInjection
{
    public static function getDependencies(): array
    {
        return [
            CreateReportFormat::class => autowire(ReportFormatCreator::class)
        ];
    }
}