<?php

declare(strict_types=1);

namespace CodeGuard\Model\DiffExtract\UseCase;

use CodeGuard\Model\DiffExtract\Type\DiffFileDTOCollection;

interface DiffExtractorInterface
{
    /**
     * Extracts reviewable file diffs between two Git revisions.
     */
    public function extractDiff(string $repositoryPath, string $baseRef, string $headRef = 'HEAD'): DiffFileDTOCollection;

    /**
     * Parses a raw unified git diff into structured, filtered DiffFileDTO objects.
     */
    public function parseUnifiedDiff(string $rawDiff): DiffFileDTOCollection;
}
