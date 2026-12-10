<?php

declare(strict_types=1);

namespace CodeGuard\Controller\CLI\Review;

use CodeGuard\Controller\CLI\Review\Type\OutputFormat\Json;
use CodeGuard\Controller\CLI\Review\Type\OutputFormat\JUnit;
use CodeGuard\Controller\CLI\Review\Type\OutputTarget\FileOutput;
use CodeGuard\Controller\CLI\Review\Type\ReviewCliArgs;
use CodeGuard\Model\CodeReview\UseCase\ReviewCode;
use CodeGuard\View\UseCase\CreateReportFormat;
use JsonValidator\UseCase\CheckKeyBoolean;
use JsonValidator\UseCase\CheckKeyEnum;
use JsonValidator\UseCase\CheckKeyString;
use Throwable;

class ReviewController
{
    private const int EXIT_PASS = 0;
    public const int EXIT_GATE_FAILED = 1;
    public const int EXIT_RUNTIME_ERROR = 2;

    private bool $silentOutput = false;


    private ReviewCode $reviewService;
    private CheckKeyString $checkKeyString;
    private CheckKeyEnum $checkKeyEnum;
    private CheckKeyBoolean $checkKeyBoolean;
    private CreateReportFormat $createReportFormat;

    public function __construct(
        ReviewCode $reviewService,
        CreateReportFormat $createReportFormat,
        CheckKeyString $checkKeyString,
        CheckKeyEnum $checkKeyEnum,
        CheckKeyBoolean $checkKeyBoolean
    ) {
        $this->reviewService = $reviewService;
        $this->checkKeyString = $checkKeyString;
        $this->checkKeyEnum = $checkKeyEnum;
        $this->checkKeyBoolean = $checkKeyBoolean;
        $this->createReportFormat = $createReportFormat;
    }

    public function run(array $argv): int
    {
        $options = ReviewCliArgs::constructFromUnparsedCliArgs(
            $this->checkKeyString,
            $this->checkKeyEnum,
            $this->checkKeyBoolean,
            $argv
        );

        if ($options->isHelpAsked()) {
            $this->output($options->getCliHelpInstructions() . PHP_EOL, false);
            return self::EXIT_PASS;
        }

        try {
            $report = $this->reviewService->reviewRange(
                $options->getRepoPath(),
                $options->getBase(),
                $options->getHead(),
                $options->getFailOn()
            );

            if ($options->getOutputFormat() instanceof Json) {
                $formatted = $this->createReportFormat->formatAsJson($report);
            } elseif ($options->getOutputFormat() instanceof JUnit) {
                $formatted = $this->createReportFormat->formatAsJUnit($report);
            } else {
                $formatted = $this->createReportFormat->formatAsCli($report);
            }

            if ($options->getOutputTarget() instanceof FileOutput) {
                file_put_contents($options->getFilePath(), $formatted);
            }

            $this->output($formatted . PHP_EOL, false);

            return $report->hasBlockingIssues()
                ? self::EXIT_GATE_FAILED
                : self::EXIT_PASS;
        } catch (Throwable $e) {
            $this->output("CodeGuard Runtime Error: {$e->getMessage()}" . PHP_EOL, true);
            return self::EXIT_RUNTIME_ERROR;
        }
    }

    private function output(string $message, bool $isError): void
    {
        if ($this->silentOutput) {
            $channel = fopen('php://memory', 'wb');
        } elseif ($isError) {
            $channel = STDERR;
        } else {
            $channel = STDOUT;
        }

        fwrite($channel, $message);
    }

    public function setSilentOutput(): self
    {
        $this->silentOutput = true;
        return $this;
    }
}
