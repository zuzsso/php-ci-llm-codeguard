<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type\ChatOutput;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\AbstractSeverity;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\Low;
use JsonValidator\Exception\EntryEmptyException;
use JsonValidator\Exception\EntryMissingException;
use JsonValidator\Exception\JsonPayloadValidatorUnmanagedException;
use JsonValidator\Exception\OptionalPropertyNotAStringException;
use JsonValidator\Exception\ValueNotAStringException;
use JsonValidator\Exception\ValueNotInListException;
use JsonValidator\UseCase\CheckKeyEnum;
use JsonValidator\UseCase\CheckKeyString;
use RuntimeException;

class CodeFindingDTO
{
    private const string SEVERITY_KEY = 'severity';
    private const string CATEGORY_KEY = 'category';
    private const string DESCRIPTION_KEY = 'description';
    private const string REMEDIATION_KEY = 'remediation';

    private AbstractSeverity $severity;
    private ?string $category = null;
    private string $description;
    private string $remediation;

    private function __construct()
    {
        // Explicitly made private. Use the static factories, to guarantee a consistent internal state
    }

    public static function toJsonSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                self::SEVERITY_KEY => ['type' => 'string', 'enum' => AbstractSeverity::getLiteralEnumList()],
                self::CATEGORY_KEY => ['type' => 'string'],
                self::DESCRIPTION_KEY => ['type' => 'string'],
                self::REMEDIATION_KEY => ['type' => 'string'],
            ],
            'required' => [self::SEVERITY_KEY, self::CATEGORY_KEY, self::DESCRIPTION_KEY, self::REMEDIATION_KEY],
        ];
    }

    public static function constructFromIndividualComponents(
        AbstractSeverity $severity,
        ?string $category,
        string $description,
        string $remediation
    ): self {
        $result = new self();

        $result->severity = $severity;
        $result->category = $category;
        $result->description = $description;
        $result->remediation = $remediation;
        return $result;
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     * @throws OptionalPropertyNotAStringException
     */
    public static function constructFromChatOutput(
        CheckKeyString $checkKeyString,
        CheckKeyEnum $checkKeyEnum,
        array $chatOutput
    ): self {
        $checkKeyString
            ->optional(self::CATEGORY_KEY, $chatOutput)
            ->optional(self::DESCRIPTION_KEY, $chatOutput)
            ->optional(self::REMEDIATION_KEY, $chatOutput);

        try {
            $checkKeyEnum->isEnum(self::SEVERITY_KEY, $chatOutput, AbstractSeverity::getLiteralEnumList(), false);
        } catch (JsonPayloadValidatorUnmanagedException $e) {
            throw new RuntimeException($e->getMessage(), $e->getCode(), $e);
        }

        $severity = $checkKeyEnum->extractOptionalEnumLabel(
            self::SEVERITY_KEY,
            $chatOutput,
            AbstractSeverity::getLiteralEnumList()
        ) ?? Low::getCliLiteral();

        $result = new self();

        $result->severity = AbstractSeverity::constructFromCliLiteral($severity);
        $result->category = $checkKeyString->extractRequiredString(self::CATEGORY_KEY, $chatOutput) ?? 'Code Quality';
        $result->description = $checkKeyString->extractRequiredString(self::DESCRIPTION_KEY, $chatOutput);
        $result->remediation = $checkKeyString->extractRequiredString(self::REMEDIATION_KEY, $chatOutput);

        return $result;
    }

    public function getSeverity(): AbstractSeverity
    {
        return $this->severity;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getRemediation(): string
    {
        return $this->remediation;
    }

    public function toDeepArray(): array
    {
        return [
            self::SEVERITY_KEY => $this->getSeverity()::getCliLiteral(),
            self::CATEGORY_KEY => $this->category,
            self::DESCRIPTION_KEY => $this->description,
            self::REMEDIATION_KEY => $this->remediation
        ];
    }
}
