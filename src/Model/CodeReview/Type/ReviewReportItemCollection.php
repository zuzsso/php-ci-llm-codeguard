<?php

declare(strict_types=1);

namespace CodeGuard\Model\CodeReview\Type;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\AbstractSeverity;
use TypedCollection\AbstractStringAssociativeCollection;

class ReviewReportItemCollection extends AbstractStringAssociativeCollection
{
    private array $severityCounts = [];

    public function addNewFinding(ReviewFindingDTO $finding): self
    {
        $this->addUnindexedUntypedElement($finding);

        // Keep count of issues classified by severity
        $sev = $this->mapSeverity($finding->getCodeFinding()->getSeverity());
        if (isset($this->severityCounts[$sev])) {
            $this->severityCounts[$sev]++;
        } else {
            $this->severityCounts[$sev] = 1;
        }

        return $this;
    }

    private function mapSeverity(AbstractSeverity $severity): string
    {
        return $severity::getCliLiteral();
    }

    public function getSeverityCount(AbstractSeverity $severity): int
    {
        $sev = $this->mapSeverity($severity);

        return $this->severityCounts[$sev] ?? 0;
    }

    public function getByStringKey(string $key): ReviewFindingDTO
    {
        return $this->getByStringKeyUntyped($key);
    }

    public function getByNumericOffset(int $offset): ReviewFindingDTO
    {
        return $this->getByNumericOffsetUntyped($offset);
    }

    public function current(): ReviewFindingDTO
    {
        return $this->currentUntyped();
    }

    public function toDeepArray(): array
    {
        $result = [];

        foreach ($this as $finding) {
            $result[] = $finding->toDeepArray();
        }

        return $result;
    }
}
