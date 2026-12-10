<?php

declare(strict_types=1);

namespace CodeGuard\Model\CodeReview\Type;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\AbstractSeverity;
use CodeGuard\Model\LlmModel\Type\ChatOutput\CodeFindingDTO;

class ReviewFindingDTO
{
    private string $filePath;
    private string $language;
    private CodeFindingDTO $codeFinding;

    public function __construct(
        string $filePath,
        string $language,
        CodeFindingDTO $codeFindingDTO
    ) {
        $this->filePath = $filePath;
        $this->language = $language;
        $this->codeFinding = $codeFindingDTO;
    }

    public function meetsOrExceedsSeverity(AbstractSeverity $threshold): bool
    {
        return $this->codeFinding->getSeverity()->matchesOrExceedsSeverity($threshold);
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getCodeFinding(): CodeFindingDTO
    {
        return $this->codeFinding;
    }

    public function toDeepArray(): array
    {
        $partial = [
            'file_path' => $this->getFilePath(),
            'language' => $this->getLanguage()
        ];

        $dto = $this->codeFinding->toDeepArray();

        return array_merge($partial, $dto);
    }
}
