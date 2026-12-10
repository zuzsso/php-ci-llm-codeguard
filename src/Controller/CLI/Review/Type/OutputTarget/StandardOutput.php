<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\OutputTarget;

class StandardOutput extends AbstractOutputTarget
{
    public static function getCliLiteral(): string
    {
        return 'stdout';
    }
}