<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\OutputFormat;

class Cli extends AbstractOutputFormat
{
    public static function getCliLiteral(): string
    {
        return 'cli';
    }
}