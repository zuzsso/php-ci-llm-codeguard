<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel;

use CodeGuard\Model\LlmModel\Service\OllamaLocalServerLlm;
use CodeGuard\Model\LlmModel\UseCase\LLMProviderInterface;
use DiManifest\AbstractDependencyInjection;

use function DI\autowire;

class LlmModelDiDefinitions extends AbstractDependencyInjection
{
    public static function getDependencies(): array
    {
        return [
            LLMProviderInterface::class => autowire(OllamaLocalServerLlm::class)
        ];
    }
}