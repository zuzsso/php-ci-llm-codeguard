<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Model\CodeReview\Service;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\Critical;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\High;
use CodeGuard\Model\CodeReview\Service\CodeReviewer;
use CodeGuard\Model\DiffExtract\Type\DiffFileDTO;
use CodeGuard\Model\DiffExtract\Type\DiffFileDTOCollection;
use CodeGuard\Model\DiffExtract\UseCase\DiffExtractorInterface;
use CodeGuard\Model\LlmModel\Type\MessageDTOCollection;
use CodeGuard\Model\LlmModel\UseCase\LLMProviderInterface;
use CodeGuard\Tests\CodeGuardCustomTestCase;
use DI\DependencyException;
use DI\NotFoundException;
use JsonValidator\UseCase\CheckKeyArray;
use JsonValidator\UseCase\CheckKeyEnum;
use JsonValidator\UseCase\CheckKeyString;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;

class CodeReviewServiceTest extends CodeGuardCustomTestCase
{
    private DiffExtractorInterface | MockObject $extractor;
    private LlmProviderInterface | MockObject $llm;
    private CodeReviewer $sut;

    /**
     * @throws DependencyException
     * @throws NotFoundException
     * @throws Exception
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->extractor = $this->createMock(DiffExtractorInterface::class);
        $this->llm = $this->createMock(LLMProviderInterface::class);
        $this->sut = new CodeReviewer(
            $this->extractor,
            $this->llm,
            $this->diContainer->get(CheckKeyArray::class),
            $this->diContainer->get(CheckKeyString::class),
            $this->diContainer->get(CheckKeyEnum::class)
        );
    }

    public function testShortCircuitsWithoutCallingLlmWhenNoReviewableFilesChanged(): void
    {
        $this->extractor->method('extractDiff')->willReturn(new DiffFileDTOCollection());
        $this->llm->expects($this->never())->method('chatCompletion');

        $report = $this->sut->reviewRange('/var/www/html', 'origin/main', 'HEAD', new High());

        self::assertSame(0, $report->getFilesReviewedCount());
        self::assertFalse($report->hasBlockingIssues());

        self::assertSame([], $report->getFindings()->toDeepArray());
    }

    public function testBlocksQualityGateWhenFindingMeetsOrExceedsThreshold(): void
    {
        $diff = new DiffFileDTO(
            'src/Login.php',
            'PHP',
            "@@ -1,2 +1,3 @@\n+\$sql = \"SELECT * FROM users WHERE name = '\" . \$_POST['user'] . \"'\";",
            1,
            0
        );

        $collection = new DiffFileDTOCollection();
        $collection->addDiffFile($diff);
        $this->extractor->method('extractDiff')->willReturn($collection);

        $llmResponse = [
            'findings' => [
                [
                    'severity' => 'critical',
                    'category' => 'SQL Injection',
                    'description' => 'Unsanitized $_POST input concatenated directly into SQL query.',
                    'remediation' => 'Use PDO prepared statements with bound parameters.',
                ],
            ],
        ];

        $this->llm->expects($this->once())
            ->method('chatCompletion')
            ->with(
                self::callback(static function (MessageDTOCollection $messages): bool {
                    $msg = $messages->getByNumericOffset(1);
                    $correctlyStarts = str_contains($msg->getContent(), '<git_diff>');
                    $correctlyEnds = str_contains($msg->getContent(), '</git_diff>');

                    return $correctlyStarts && $correctlyEnds;
                })
            )
            ->willReturn($llmResponse);

        $report = $this->sut->reviewRange('/var/www/html', 'origin/main', 'HEAD', new High());

        self::assertSame(1, $report->getFilesReviewedCount());
        self::assertTrue($report->hasBlockingIssues());
        self::assertSame(1, $report->getFindings()->getSeverityCount(new Critical()));
        self::assertSame('SQL Injection', ($report->getFindings()->toDeepArray())[0]['category']);
    }

    public function testPassesQualityGateWhenFindingIsBelowThreshold(): void
    {
        $diff = new DiffFileDTO('src/Helper.php', 'PHP', "@@ -1 +1 @@\n+// minor", 1, 0);

        $diffCollection = new DiffFileDTOCollection();
        $diffCollection->addDiffFile($diff);

        $this->extractor->method('extractDiff')->willReturn($diffCollection);

        $llmResponse = [
            'findings' => [
                [
                    'severity' => 'low',
                    'category' => 'Maintainability',
                    'description' => 'Magic number used in timeout calculation.',
                    'remediation' => 'Extract 3600 into a named constant.',
                ],
            ],
        ];

        $this->llm->method('chatCompletion')->willReturn($llmResponse);

        $report = $this->sut->reviewRange('/var/www/html', 'origin/main', 'HEAD', new High());

        self::assertFalse($report->hasBlockingIssues());
        self::assertCount(1, $report->getFindings()->toDeepArray());
    }
}
