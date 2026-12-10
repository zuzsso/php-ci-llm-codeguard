<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review\Type;

use CodeGuard\Controller\CLI\Review\Exception\InvalidCliParameterException;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\AbstractSeverity;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\High;
use CodeGuard\Controller\CLI\Review\Type\OutputFormat\AbstractOutputFormat;
use CodeGuard\Controller\CLI\Review\Type\OutputFormat\Cli;
use CodeGuard\Controller\CLI\Review\Type\OutputTarget\AbstractOutputTarget;
use CodeGuard\Controller\CLI\Review\Type\OutputTarget\StandardOutput;
use JsonValidator\Exception\EntryEmptyException;
use JsonValidator\Exception\EntryMissingException;
use JsonValidator\Exception\InvalidBoolValueException;
use JsonValidator\Exception\JsonPayloadValidatorUnmanagedException;
use JsonValidator\Exception\OptionalPropertyNotAStringException;
use JsonValidator\Exception\ValueNotAStringException;
use JsonValidator\Exception\ValueNotInListException;
use JsonValidator\UseCase\CheckKeyBoolean;
use JsonValidator\UseCase\CheckKeyEnum;
use JsonValidator\UseCase\CheckKeyString;
use RuntimeException;
use Throwable;

class ReviewCliArgs
{
    private const string BASE_KEY = 'base';
    private const string HEAD_KEY = 'head';
    private const string FAIL_ON_KEY = 'failOn';
    private const string FORMAT_KEY = 'format';
    private const string OUTPUT_TARGET_KEY = 'outputTarget';
    private const string HELP_KEY = 'help';
    private const string FILE_PATH_KEY = 'filePath';
    private const string REPO_PATH_KEY = 'repoPath';

    private bool $helpAsked;
    private ?string $base = null;
    private ?string $repoPath = null;
    private string $head;
    private AbstractSeverity $failOn;
    private AbstractOutputFormat $outputFormat;
    private AbstractOutputTarget $outputTarget;
    private ?string $filePath = null;

    private function __construct()
    {
        // Explicitly made private. Use static factories defined below instead
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws JsonPayloadValidatorUnmanagedException
     * @throws OptionalPropertyNotAStringException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     * @throws InvalidBoolValueException
     */
    public static function constructFromAssociativeArray(
        CheckKeyString $checkKeyString,
        CheckKeyEnum $checkKeyEnum,
        CheckKeyBoolean $checkKeyBoolean,
        array $args
    ): self {
        $checkKeyString
            ->optional(self::REPO_PATH_KEY, $args)
            ->optional(self::BASE_KEY, $args)
            ->optional(self::HEAD_KEY, $args)
            ->optional(self::FILE_PATH_KEY, $args);

        $checkKeyEnum
            ->isEnum(self::FAIL_ON_KEY, $args, AbstractSeverity::getLiteralEnumList(), false)
            ->isEnum(self::FORMAT_KEY, $args, AbstractOutputFormat::getCliEnumList(), false)
            ->isEnum(self::OUTPUT_TARGET_KEY, $args, AbstractOutputTarget::getCliEnumList(), false);

        $checkKeyBoolean->optional(self::HELP_KEY, $args);
        $result = new self();

        $result->helpAsked = $checkKeyBoolean->extractOptionalBoolean(self::HELP_KEY, $args) ?? false;
        $result->base = $checkKeyString->extractOptionalString(self::BASE_KEY, $args);
        $result->head = $checkKeyString->extractOptionalString(self::HEAD_KEY, $args) ?? 'HEAD';
        $result->repoPath = $checkKeyString->extractOptionalString(self::REPO_PATH_KEY, $args);

        $failOn = $checkKeyEnum
            ->extractOptionalEnumLabel(
                self::FAIL_ON_KEY,
                $args,
                AbstractSeverity::getLiteralEnumList()
            ) ?? High::getCliLiteral();

        $result->failOn = AbstractSeverity::constructFromCliLiteral($failOn);

        $format = $checkKeyEnum
            ->extractOptionalEnumLabel(
                self::FORMAT_KEY,
                $args,
                AbstractOutputFormat::getCliEnumList()
            ) ?? Cli::getCliLiteral();

        $result->outputFormat = AbstractOutputFormat::constructFromCliLiteral($format);

        $output = $checkKeyEnum
            ->extractOptionalEnumLabel(
                self::OUTPUT_TARGET_KEY,
                $args,
                AbstractOutputTarget::getCliEnumList()
            ) ??
            StandardOutput::getCliLiteral();

        $result->outputTarget = AbstractOutputTarget::constructFromCliArgument($output);

        $result->filePath = $checkKeyString->extractOptionalString(self::FILE_PATH_KEY, $args);

        return $result;
    }

    public static function constructFromUnparsedCliArgs(
        CheckKeyString $checkKeyString,
        CheckKeyEnum $checkKeyEnum,
        CheckKeyBoolean $checkKeyBoolean,
        array $cliArgs
    ): self {
        $parsed = [
            self::BASE_KEY => null,
            self::HEAD_KEY => null,
            self::FAIL_ON_KEY => null,
            self::FORMAT_KEY => null,
            self::OUTPUT_TARGET_KEY => null,
            self::HELP_KEY => false,
            self::FILE_PATH_KEY => null
        ];

        foreach (array_slice($cliArgs, 1) as $arg) {
            if ($arg === '--help' || $arg === '-h') {
                $parsed[self::HELP_KEY] = true;
            } elseif (str_starts_with($arg, '--base=')) {
                $parsed[self::BASE_KEY] = substr($arg, 7);
            } elseif (str_starts_with($arg, '--head=')) {
                $parsed[self::HEAD_KEY] = substr($arg, 7);
            } elseif (str_starts_with($arg, '--fail-on=')) {
                $parsed[self::FAIL_ON_KEY] = strtolower(substr($arg, 10));
            } elseif (str_starts_with($arg, '--format=')) {
                $parsed[self::FORMAT_KEY] = strtolower(substr($arg, 9));
            } elseif (str_starts_with($arg, '--output-target=')) {
                $parsed[self::OUTPUT_TARGET_KEY] = substr($arg, 16);
            } elseif (str_starts_with($arg, '--file-path=')) {
                $parsed[self::FILE_PATH_KEY] = substr($arg, 12);
            } elseif (str_starts_with($arg, '--repo-path=')) {
                $parsed[self::REPO_PATH_KEY] = substr($arg, 12);
            }
        }

        try {
            return self::constructFromAssociativeArray($checkKeyString, $checkKeyEnum, $checkKeyBoolean, $parsed);
        } catch (Throwable $a) {
            throw new RuntimeException("Could not parse command arguments: " . $a->getMessage());
        }
    }

    public function isHelpAsked(): bool
    {
        return $this->helpAsked;
    }

    /**
     * @throws InvalidCliParameterException
     */
    public function getBase(): string
    {
        // Base is nullable internally to this class because the user can pass --help without providing a --base yet.
        // But if the application requires the "base", then it must be provided via CLI.
        // The observable behavior of this class is to always provide a "base" if requested.
        // It can't provide a nullable "base" and leave the application to manage it. It would require a lot of
        // validation boilerplate code if used in different places in the application
        if ($this->base === null) {
            throw new InvalidCliParameterException("--base=<git-ref> is required (e.g. --base=origin/main)");
        }

        return $this->base;
    }

    /**
     * @throws InvalidCliParameterException
     */
    public function getRepoPath(): string
    {
        if ($this->repoPath === null) {
            throw new InvalidCliParameterException(
                "--repo-path=<repo-path> is required (e.g. --repo-path=/var/www/html)"
            );
        }

        return $this->repoPath;
    }

    /**
     * @throws InvalidCliParameterException
     */
    public function getFilePath(): string
    {
        // File path is only available if the output target is "file".

        if ($this->outputTarget instanceof StandardOutput) {
            throw new InvalidCliParameterException("The requested output target is not file");
        }

        if ($this->filePath === null) {
            throw new InvalidCliParameterException(
                "The file path has not been provided. Pass it using the --file-path=<file/path> option"
            );
        }

        return $this->filePath;
    }

    public function getHead(): string
    {
        return $this->head;
    }

    public function getFailOn(): AbstractSeverity
    {
        return $this->failOn;
    }

    public function getOutputFormat(): AbstractOutputFormat
    {
        return $this->outputFormat;
    }

    public function getOutputTarget(): AbstractOutputTarget
    {
        return $this->outputTarget;
    }

    public function getCliHelpInstructions(): string
    {
        return "Usage: review.sh --repo-path=<repo path> --base=<ref> [--head=HEAD] [--fail-on=critical|high|medium|low|none] [--format=cli|json|junit] [--output-target=file|stdout] [--file-path=<only needed for --output-target=file>]";
    }
}
