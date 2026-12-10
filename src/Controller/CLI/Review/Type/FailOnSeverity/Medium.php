<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\FailOnSeverity;

class Medium extends AbstractSeverity
{
    public static function getCliLiteral(): string
    {
        return 'medium';
    }

    public static function getSeverityRank(): int
    {
        return 2;
    }
}