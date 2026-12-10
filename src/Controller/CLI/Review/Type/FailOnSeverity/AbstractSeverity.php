<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\FailOnSeverity;

use InvalidArgumentException;

abstract class AbstractSeverity
{
    final public static function getLiteralEnumList(): array
    {
        return [
            None::getCliLiteral(),
            Critical::getCliLiteral(),
            High::getCliLiteral(),
            Medium::getCliLiteral(),
            Low::getCliLiteral(),
        ];
    }

    abstract public static function getCliLiteral(): string;

    abstract public static function getSeverityRank(): int;

    final public static function constructFromCliLiteral(string $literal): static
    {
        return match ($literal) {
            None::getCliLiteral() => new None(),
            Critical::getCliLiteral() => new Critical(),
            High::getCliLiteral() => new High(),
            Medium::getCliLiteral() => new Medium(),
            Low::getCliLiteral() => new Low(),
            default => throw new InvalidArgumentException("Unrecognized literal: $literal"),
        };
    }

    final public function matchesOrExceedsSeverity(self $minThreshold): bool
    {
        return static::getSeverityRank() >= $minThreshold::getSeverityRank();
    }
}
