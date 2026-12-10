<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type\Role;

class UserRole extends AbstractRole
{
    public static function getLiteral(): string
    {
        return 'user';
    }
}