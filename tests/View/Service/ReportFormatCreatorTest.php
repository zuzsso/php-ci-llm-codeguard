<?php

declare(strict_types=1);

namespace CodeGuard\Tests\View\Service;

use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\Critical;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\High;
use CodeGuard\Controller\CLI\Review\Type\FailOnSeverity\Low;
use CodeGuard\Model\CodeReview\Type\CodeReviewReportDTO;
use CodeGuard\Model\CodeReview\Type\ReviewFindingDTO;
use CodeGuard\Model\CodeReview\Type\ReviewReportItemCollection;
use CodeGuard\Model\LlmModel\Type\ChatOutput\CodeFindingDTO;
use CodeGuard\Tests\CodeGuardCustomTestCase;
use CodeGuard\View\Service\ReportFormatCreator;
use DOMDocument;
use PHPUnit\Framework\MockObject\MockObject;

class ReportFormatCreatorTest extends CodeGuardCustomTestCase
{

    private ReportFormatCreator | MockObject $sut;

    public function setUp(): void
    {
        parent::setUp();

        $this->sut = new ReportFormatCreator();
    }

    public function testEmitsSinglePassingTestCaseWhenNoFindingsExist(): void
    {
        $report = new CodeReviewReportDTO(
            'origin/main',
            'HEAD',
            3,
            new High(),
            450.0,
            new ReviewReportItemCollection()
        );

        $xml = $this->sut->formatAsJUnit($report);

        $dom = new DOMDocument();
        self::assertTrue($dom->loadXML($xml));

        $suite = $dom->getElementsByTagName('testsuite')->item(0);
        self::assertNotNull($suite);
        self::assertSame('1', $suite->getAttribute('tests'));
        self::assertSame('0', $suite->getAttribute('failures'));

        $testCase = $dom->getElementsByTagName('testcase')->item(0);
        self::assertNotNull($testCase);
        self::assertSame('All 3 reviewed file(s) passed', $testCase->getAttribute('name'));
        self::assertCount(0, $dom->getElementsByTagName('failure'));
    }

    public function testEmitsFailureElementsAndSafelyEscapesSpecialXmlCharacters(): void
    {
        $findingsList = new ReviewReportItemCollection();

        $findingsList->addNewFinding(
            new ReviewFindingDTO(
                'src/Login.php',
                'PHP',
                CodeFindingDTO::constructFromIndividualComponents(
                    new Critical(),
                    'XSS & Injection',
                    'Unescaped <script> output via $_GET["q"].',
                    'Use htmlspecialchars($q, ENT_QUOTES).'
                )
            )
        )->addNewFinding(
            new ReviewFindingDTO(
                'src/Service.java',
                'Java',
                CodeFindingDTO::constructFromIndividualComponents(
                    new Low(),
                    'Maintainability',
                    'Unused local variable.',
                    'Remove dead variable declaration.'
                )
            )
        );

        $report = new CodeReviewReportDTO(
            'origin/main',
            'feature/auth',
            2,
            new High(),
            1250.0,
            $findingsList
        );

        $xml = $this->sut->formatAsJUnit($report);

        $dom = new DOMDocument();
        self::assertTrue(
            $dom->loadXML($xml),
            'Generated JUnit XML must remain well-formed even with <, >, and & characters.'
        );

        $suite = $dom->getElementsByTagName('testsuite')->item(0);
        self::assertNotNull($suite);
        self::assertSame('2', $suite->getAttribute('tests'));
        self::assertSame('2', $suite->getAttribute('failures'));

        $failures = $dom->getElementsByTagName('failure');
        self::assertCount(2, $failures);
        self::assertSame('CRITICAL (BLOCKING)', $failures->item(0)?->getAttribute('type'));
        self::assertSame('LOW (WARNING)', $failures->item(1)?->getAttribute('type'));
        self::assertStringContainsString('<script>', (string)$failures->item(0)?->textContent);
    }
}
