<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\OutputTarget;

class FileOutput extends AbstractOutputTarget
{
    public static function getCliLiteral(): string
    {
        return 'file';
    }
}
