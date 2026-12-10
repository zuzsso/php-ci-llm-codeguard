<?php

declare(strict_types=1);

namespace CodeGuard;

use CodeGuard\Controller\CodeGuardControllerDiDefinitions;
use CodeGuard\Model\CodeReview\CodeReviewDiDefinitions;
use CodeGuard\Model\DiffExtract\DiffExtractDiDefinitions;
use CodeGuard\Model\LlmModel\LlmModelDiDefinitions;
use CodeGuard\View\CodeGuardViewDiDefinitions;
use DiManifest\AbstractDependencyInjection;
use FileUtils\FileUtilsDiDefinitions;
use JsonValidator\JsonValidatorDiManifest;

class CodeGuardDiDefinitions extends AbstractDependencyInjection
{
    public static function getDependencies(): array
    {
        return array_merge(

            CodeGuardViewDiDefinitions::getDependencies(),

            CodeGuardControllerDiDefinitions::getDependencies(),

            CodeReviewDiDefinitions::getDependencies(),
            DiffExtractDiDefinitions::getDependencies(),
            LlmModelDiDefinitions::getDependencies(),

            // From external dependency DI wirings
            JsonValidatorDiManifest::getDependencies(),
            FileUtilsDiDefinitions::getDependencies()
        );
    }
}
