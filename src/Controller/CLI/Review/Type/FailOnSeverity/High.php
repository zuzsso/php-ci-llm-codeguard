<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\FailOnSeverity;

class High extends AbstractSeverity
{
    public static function getCliLiteral(): string
    {
        return 'high';
    }

    public static function getSeverityRank(): int
    {
        return 3;
    }
}