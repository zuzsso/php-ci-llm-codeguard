<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\FailOnSeverity;

class Low extends AbstractSeverity
{
    public static function getCliLiteral(): string
    {
        return 'low';
    }

    public static function getSeverityRank(): int
    {
        return 1;
    }
}