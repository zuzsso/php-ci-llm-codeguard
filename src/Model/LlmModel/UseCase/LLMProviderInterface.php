<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\UseCase;

use CodeGuard\Model\LlmModel\Type\MessageDTOCollection;

interface LLMProviderInterface
{
    public function chatCompletion(
        MessageDTOCollection $messages,
        ?int $outputTemplateType = null
    ): array;
}
