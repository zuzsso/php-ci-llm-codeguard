<?php

declare(strict_types=1);

namespace CodeGuard\Model\LlmModel\Type\ChatOutput;

use JsonValidator\Exception\EntryEmptyException;
use JsonValidator\Exception\EntryMissingException;
use JsonValidator\Exception\OptionalPropertyNotAnArrayException;
use JsonValidator\Exception\OptionalPropertyNotAStringException;
use JsonValidator\Exception\RequiredArrayIsEmptyException;
use JsonValidator\Exception\ValueNotAJsonObjectExceptionStructure;
use JsonValidator\Exception\ValueNotAnArrayException;
use JsonValidator\Exception\ValueNotAStringException;
use JsonValidator\Exception\ValueNotInListException;
use JsonValidator\UseCase\CheckKeyArray;
use JsonValidator\UseCase\CheckKeyEnum;
use JsonValidator\UseCase\CheckKeyString;

class CodeOrientedChatOutput extends AbstractConstrainedChatOutput
{
    private const string FINDINGS_KEY = 'findings';

    private CodeFindingCollection $findings;

    private function __construct()
    {
        // Explicitly made private. Use the static factories if needed to guarantee a consistent internal state
        $this->findings = new CodeFindingCollection();
    }

    public static function getTemplateId(): int
    {
        return 1;
    }

    public static function convertToJsonSchemaArrayForLlm(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                self::FINDINGS_KEY => [
                    'type' => 'array',
                    'items' => CodeFindingDTO::toJsonSchema(),
                ],
            ],
            'required' => [self::FINDINGS_KEY],
        ];
    }

    /**
     * @throws EntryEmptyException
     * @throws EntryMissingException
     * @throws RequiredArrayIsEmptyException
     * @throws ValueNotAJsonObjectExceptionStructure
     * @throws ValueNotAnArrayException
     * @throws OptionalPropertyNotAStringException
     * @throws ValueNotAStringException
     * @throws ValueNotInListException
     * @throws OptionalPropertyNotAnArrayException
     */
    public static function createFromLlmRawResponse(
        CheckKeyArray $checkKeyArray,
        CheckKeyString $checkKeyString,
        CheckKeyEnum $checkKeyEnum,
        array $response
    ): self {
        try {
            $checkKeyArray
                ->optionalKey(self::FINDINGS_KEY, $response)
                ->keyArrayOfJsonObjects(self::FINDINGS_KEY, $response);

            $items = $checkKeyArray->extractOptionalArray(self::FINDINGS_KEY, $response);
        } catch (EntryEmptyException) {
            // Not everybody is as attention-detailed as we are, aren't they
            $items = [];
        }

        $result = new self();

        foreach ($items as $i) {
            $newFinding = CodeFindingDTO::constructFromChatOutput(
                $checkKeyString,
                $checkKeyEnum,
                $i
            );

            $result->findings->addItem($newFinding);
        }
        return $result;
    }

    public function getFindings(): CodeFindingCollection
    {
        return $this->findings;
    }
}
