<?php

declare(strict_types=1);

namespace CodeGuard\Model\CodeReview\Type;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\AbstractSeverity;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\None;

class CodeReviewReportDTO
{
    private string $baseRef;
    private string $headRef;
    private int $filesReviewedCount;
    private AbstractSeverity $failOnSeverity;
    private float $elapsedMs;
    private ReviewReportItemCollection $findings;

    public function __construct(
        string $baseRef,
        string $headRef,
        int $filesReviewedCount,
        AbstractSeverity $failOnSeverity,
        float $elapsedMs,
        ReviewReportItemCollection $findings
    ) {
        $this->baseRef = $baseRef;
        $this->headRef = $headRef;
        $this->filesReviewedCount = $filesReviewedCount;
        $this->failOnSeverity = $failOnSeverity;
        $this->elapsedMs = $elapsedMs;
        $this->findings = $findings;
    }

    public function getBaseRef(): string
    {
        return $this->baseRef;
    }

    public function getHeadRef(): string
    {
        return $this->headRef;
    }

    public function getFilesReviewedCount(): int
    {
        return $this->filesReviewedCount;
    }

    public function getFailOnSeverity(): AbstractSeverity
    {
        return $this->failOnSeverity;
    }

    public function getElapsedMs(): float
    {
        return $this->elapsedMs;
    }

    public function getItems(): ReviewReportItemCollection
    {
        return $this->findings;
    }

    /**
     * Determines deterministically whether the CI quality gate passed.
     */
    public function hasBlockingIssues(): bool
    {
        if ($this->failOnSeverity instanceof None) {
            return false;
        }

        foreach ($this->findings as $finding) {
            if ($finding->meetsOrExceedsSeverity($this->failOnSeverity)) {
                return true;
            }
        }

        return false;
    }

    public function toDeepArray(): array
    {
        return [
            'status' => $this->hasBlockingIssues() ? 'FAILED' : 'PASSED',
            'base_ref' => $this->getBaseRef(),
            'head_ref' => $this->getHeadRef(),
            'files_reviewed_count' => $this->getFilesReviewedCount(),
            'fail_on_severity' => $this->getFailOnSeverity()::getCliLiteral(),
            'elapsed_ms' => $this->getElapsedMs(),
            'findings' => $this->getItems()->toDeepArray()
        ];
    }
}
