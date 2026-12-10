<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Controller\CLI\Review;

use CodeGuard\Controller\CLI\Review\ReviewController;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\High;
use CodeGuard\Model\CodeReview\Type\CodeReviewReportDTO;
use CodeGuard\Model\CodeReview\Type\ReviewFindingDTO;
use CodeGuard\Model\CodeReview\Type\ReviewReportItemCollection;
use CodeGuard\Model\CodeReview\UseCase\ReviewCode;
use CodeGuard\Model\LlmModel\Type\ChatOutput\CodeFindingDTO;
use CodeGuard\Tests\CodeGuardCustomTestCase;
use CodeGuard\View\UseCase\CreateReportFormat;
use DI\DependencyException;
use DI\NotFoundException;
use FileUtils\Exception\FileRemoverUnmanagedException;
use FileUtils\Exception\UnableToGenerateTemporaryFileException;
use FileUtils\Type\FileExtension\Txt;
use FileUtils\UseCase\GenerateTemporaryFilename;
use FileUtils\UseCase\RemoveFile;
use JsonValidator\UseCase\CheckKeyBoolean;
use JsonValidator\UseCase\CheckKeyEnum;
use JsonValidator\UseCase\CheckKeyString;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;
use Throwable;

class ReviewControllerCodeGuardTest extends CodeGuardCustomTestCase
{
    private ReviewController $sut;
    private GenerateTemporaryFilename $generateTemporaryFilename;
    private RemoveFile $removeFile;
    private ReviewCode | MockObject $reviewCodeMock;

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->generateTemporaryFilename = $this->diContainer->get(GenerateTemporaryFilename::class);
        $this->removeFile = $this->diContainer->get(RemoveFile::class);
        $this->reviewCodeMock = $this->createMock(ReviewCode::class);

        $this->sut = new ReviewController(
            $this->reviewCodeMock,
            $this->diContainer->get(CreateReportFormat::class),
            $this->diContainer->get(CheckKeyString::class),
            $this->diContainer->get(CheckKeyEnum::class),
            $this->diContainer->get(CheckKeyBoolean::class)
        );

        $this->sut->setSilentOutput();
    }

    public function testReturnsRuntimeErrorExitCodeWhenBaseArgumentIsMissing(): void
    {
        $exitCode = $this->sut->run(['--not-an=actual --valid=cli --argument-list']);
        self::assertSame(ReviewController::EXIT_RUNTIME_ERROR, $exitCode);
    }

    /**
     * @throws Exception
     * @throws UnableToGenerateTemporaryFileException
     * @throws FileRemoverUnmanagedException
     */
    public function testReturnsGateFailedExitCodeAndWritesJsonArtifact(): void
    {
        $tmpFile = $this->generateTemporaryFilename->randomNameWithExtensionAndGetFullPath(new Txt());

        $reviewFindingCollection = new ReviewReportItemCollection();
        $newFinding = new ReviewFindingDTO(
            'src/Auth.php',
            'PHP',
            CodeFindingDTO::constructFromIndividualComponents(
                new High(),
                'Hardcoded Secret',
                'API token committed in source.',
                'Load token from environment variable.'
            )
        );

        $reviewFindingCollection->addNewFinding($newFinding);

        $report = new CodeReviewReportDTO(
            'origin/main',
            'HEAD',
            1,
            new High(),
            120.5,
            $reviewFindingCollection
        );

        $this->reviewCodeMock->method('reviewRange')->willReturn($report);

        $this->sut->setSilentOutput();

        $exitCode = $this->sut->run([
            'review.sh',
            '--repo-path=/var/www/html',
            '--base=origin/main',
            '--format=json',
            "--file-path=$tmpFile",
            '--output-target=file'
        ]);

        self::assertSame(ReviewController::EXIT_GATE_FAILED, $exitCode);
        self::assertFileExists($tmpFile);

        try {
            $writtenJson = json_decode((string)file_get_contents($tmpFile), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $t) {
            throw new RuntimeException($t->getMessage(), $t->getCode(), $t);
        }

        self::assertSame('FAILED', $writtenJson['status']);
        self::assertSame('src/Auth.php', $writtenJson['findings'][0]['file_path']);

        $this->removeFile->removeFileFromFullUrl($tmpFile);
    }
}
