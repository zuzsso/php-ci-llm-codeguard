<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\FailOnSeverity;

class Critical extends AbstractSeverity
{
    public static function getCliLiteral(): string
    {
        return 'critical';
    }

    public static function getSeverityRank(): int
    {
        return 4;
    }
}