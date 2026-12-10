<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type\ChatOutput;

abstract class AbstractConstrainedChatOutput
{
    abstract public static function getTemplateId(): int;

    abstract public static function convertToJsonSchemaArrayForLlm(): array;
}