<?php

declare(strict_types=1);

namespace CodeGuard\Model\DiffExtract\Type;

class DiffFileDTO
{
    private string $filePath;
    private string $language;
    private string $patch;
    private int $addedLines;
    private int $removedLines;

    public function __construct(
        string $filePath,
        string $language,
        string $patch,
        int $addedLines,
        int $removedLines
    ) {
        $this->filePath = $filePath;
        $this->language = $language;
        $this->patch = $patch;
        $this->addedLines = $addedLines;
        $this->removedLines = $removedLines;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getPatch(): string
    {
        return $this->patch;
    }

    public function getAddedLines(): int
    {
        return $this->addedLines;
    }

    public function getRemovedLines(): int
    {
        return $this->removedLines;
    }

    public function allowedLanguage(): bool
    {
        $allowedLanguages = [
            'php',
            'java',
            'ts',
            'js',
            // Feel free to add other languages that can be analized by your LLM model
        ];

        $lan = strtolower(trim($this->language));

        return in_array($lan, $allowedLanguages);
    }
}
