<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\OutputFormat;

use InvalidArgumentException;

abstract class AbstractOutputFormat
{
    final public static function getCliEnumList(): array
    {
        return [
            Json::getCliLiteral(),
            JUnit::getCliLiteral(),
            Cli::getCliLiteral(),
        ];
    }

    abstract public static function getCliLiteral(): string;

    public static function constructFromCliLiteral(string $literal): static
    {
        return match ($literal) {
            Json::getCliLiteral() => new Json(),
            JUnit::getCliLiteral() => new Junit(),
            Cli::getCliLiteral() => new Cli(),
            default => throw new InvalidArgumentException("Unrecognized option: $literal"),
        };
    }
}
