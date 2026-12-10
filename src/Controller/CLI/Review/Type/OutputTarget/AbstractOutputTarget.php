<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type\OutputTarget;

use InvalidArgumentException;

abstract class AbstractOutputTarget
{

    abstract public static function getCliLiteral(): string;

    final public static function getCliEnumList(): array
    {
        return [
            FileOutput::getCliLiteral(),
            StandardOutput::getCliLiteral()
        ];
    }

    public static function constructFromCliArgument(string $literal): static
    {
        return match ($literal) {
            FileOutput::getCliLiteral() => new FileOutput(),
            StandardOutput::getCliLiteral() => new StandardOutput(),
            default => throw new InvalidArgumentException("Unrecognized option: $literal")
        };
    }
}
