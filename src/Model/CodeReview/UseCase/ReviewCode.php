<?php

declare(strict_types=1);

namespace CodeGuard\Model\CodeReview\UseCase;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\AbstractSeverity;
use CodeGuard\Model\CodeReview\Type\CodeReviewReportDTO;

interface ReviewCode
{
    public function reviewRange(
        string $repositoryPath,
        string $baseRef,
        string $headRef,
        AbstractSeverity $failOnSeverity,
    ): CodeReviewReportDTO;
}
