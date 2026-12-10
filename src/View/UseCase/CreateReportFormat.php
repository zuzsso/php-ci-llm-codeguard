<?php

declare(strict_types=1);

namespace CodeGuard\View\UseCase;

use CodeGuard\Model\CodeReview\Type\CodeReviewReportDTO;

interface CreateReportFormat
{
    public function formatAsJUnit(CodeReviewReportDTO $report): string;
    public function formatAsJson(CodeReviewReportDTO $report): string;
    public function formatAsCli(CodeReviewReportDTO $report): string;
}
