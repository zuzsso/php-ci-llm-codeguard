<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type\Role;

class SystemRole extends AbstractRole
{
    public static function getLiteral(): string
    {
        return 'system';
    }
}