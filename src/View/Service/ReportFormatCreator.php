<?php

declare(strict_types=1);

namespace CodeGuard\View\Service;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\Critical;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\High;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\Low;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\Medium;
use CodeGuard\Model\CodeReview\Type\CodeReviewReportDTO;
use CodeGuard\View\UseCase\CreateReportFormat;
use DOMDocument;
use DOMException;
use JsonException;
use RuntimeException;

final readonly class ReportFormatCreator implements CreateReportFormat
{
    /**
     * @throws JsonException
     */
    public function formatAsJson(CodeReviewReportDTO $report): string
    {
        $payload = $report->toDeepArray();

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function formatAsCli(CodeReviewReportDTO $report): string
    {
        $status = $report->hasBlockingIssues() ? 'FAILED (Quality Gate Blocked)' : 'PASSED';
        $findingCollection = $report->getItems();
        $out = PHP_EOL;
        $out .= "====================================================================" . PHP_EOL;
        $out .= "CODEGUARD CI/CD STATIC & SECURITY REVIEW ({$report->getElapsedMs()} ms)" . PHP_EOL;
        $out .= "====================================================================" . PHP_EOL;
        $out .= " Gate Status : $status" . PHP_EOL;
        $base = $report->getBaseRef();
        $head = $report->getHeadRef();
        $reviewCount = $report->getFilesReviewedCount();
        $out .= " Diff Range  : $base...$head ($reviewCount file(s))" . PHP_EOL;
        $severity = strtoupper($report->getFailOnSeverity()::getCliLiteral());
        $out .= " Threshold   : Fail on >= $severity" . PHP_EOL;
        $out .= sprintf(
            " Findings    : %d Critical | %d High | %d Medium | %d Low" . PHP_EOL,
            $findingCollection->getSeverityCount(new Critical()),
            $findingCollection->getSeverityCount(new High()),
            $findingCollection->getSeverityCount(new Medium()),
            $findingCollection->getSeverityCount(new Low())
        );

        if ($report->getItems()->count() > 0) {
            $out .= "--------------------------------------------------------------------" . PHP_EOL;
            foreach ($report->getItems() as $idx => $itm) {
                $f = $itm->getCodeFinding();
                $num = ((int)$idx) + 1;
                $sev = strtoupper($f->getSeverity()::getCliLiteral());
                $out .= " [$num] [$sev] {$f->getCategory()} — {$itm->getFilePath()} ({$itm->getLanguage()})" . PHP_EOL;
                $out .= "     Issue : {$f->getDescription()}" . PHP_EOL;
                $out .= "     Fix   : {$f->getRemediation()}" . PHP_EOL . PHP_EOL;
            }
        }

        $out .= "====================================================================" . PHP_EOL;

        return $out;
    }


    public function formatAsJUnit(CodeReviewReportDTO $report): string
    {
        try {
            $doc = new DOMDocument('1.0', 'UTF-8');
            $doc->formatOutput = true;

            $totalTests = max(1, count($report->getItems()->toDeepArray()));
            $failures = count($report->getItems()->toDeepArray());
            $timeSeconds = number_format($report->getElapsedMs() / 1000, 3, '.', '');

            $testsuite = $doc->createElement('testsuite');
            $testsuite->setAttribute('name', "CodeGuard CI Review ({$report->getBaseRef()}...{$report->getHeadRef()})");
            $testsuite->setAttribute('tests', (string)$totalTests);
            $testsuite->setAttribute('failures', (string)$failures);
            $testsuite->setAttribute('errors', '0');
            $testsuite->setAttribute('time', $timeSeconds);
            $doc->appendChild($testsuite);

            // If zero defects were found, emit a single passing test case so Jenkins marks the suite green
            if ($report->getItems()->count() === 0) {
                $passingCase = $doc->createElement('testcase');
                $passingCase->setAttribute('classname', 'CodeGuard.StaticSecurityGate');
                $passingCase->setAttribute('name', "All {$report->getFilesReviewedCount()} reviewed file(s) passed");
                $passingCase->setAttribute('time', $timeSeconds);
                $testsuite->appendChild($passingCase);

                return (string)$doc->saveXML();
            }

            $findings = $report->getItems();

            $idx = 0;

            foreach ($findings as $assessment) {
                $codeFinding = $assessment->getCodeFinding();

                $severity = strtoupper($codeFinding->getSeverity()::getCliLiteral());
                $blockingLabel =
                    $assessment->meetsOrExceedsSeverity($report->getFailOnSeverity()) ? 'BLOCKING' : 'WARNING';

                $testcase = $doc->createElement('testcase');
                $testcase->setAttribute(
                    'classname',
                    "CodeGuard.{$assessment->getLanguage()}.{$codeFinding->getCategory()}"
                );
                $testcase->setAttribute(
                    'name',
                    sprintf('[%d] [%s] %s', $idx + 1, $severity, $assessment->getFilePath())
                );
                $testcase->setAttribute('file', $assessment->getFilePath());

                $failure = $doc->createElement('failure');
                $failure->setAttribute('type', "$severity ($blockingLabel)");
                $failure->setAttribute('message', "{$codeFinding->getCategory()}: {$codeFinding->getDescription()}");
                $failure->appendChild(
                    $doc->createTextNode(
                        "File: {$assessment->getFilePath()} ({$assessment->getLanguage()})\n" .
                        "Severity: $severity ($blockingLabel)\n" .
                        "Issue: {$codeFinding->getDescription()}\n" .
                        "Recommended Fix: {$codeFinding->getRemediation()}"
                    )
                );

                $testcase->appendChild($failure);
                $testsuite->appendChild($testcase);
                $idx++;
            }

            return (string)$doc->saveXML();
        } catch (DOMException $d) {
            throw new RuntimeException($d->getMessage(), $d->getCode(), $d);
        }
    }
}
