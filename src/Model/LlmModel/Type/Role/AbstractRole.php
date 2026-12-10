<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type\Role;

abstract class AbstractRole
{
    abstract public static function getLiteral(): string;
}
