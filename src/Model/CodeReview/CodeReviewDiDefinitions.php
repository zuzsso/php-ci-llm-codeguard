<?php

declare(strict_types=1);

namespace CodeGuard\Model\CodeReview;

use CodeGuard\Model\CodeReview\Service\CodeReviewer;
use CodeGuard\Model\CodeReview\UseCase\ReviewCode;
use DiManifest\AbstractDependencyInjection;

use function DI\autowire;

class CodeReviewDiDefinitions extends AbstractDependencyInjection
{
    public static function getDependencies(): array
    {
        return [
            ReviewCode::class => autowire(CodeReviewer::class),
        ];
    }
}