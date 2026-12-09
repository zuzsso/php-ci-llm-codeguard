<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Model\DiffExtract\Service;

use CodeGuard\Model\DiffExtract\Service\GitDiffExtractor;
use CodeGuard\Tests\CodeGuardCustomTestCase;
use TypedCollection\Exception\ArrayIndexOutOfBoundsException;

final class GitDiffExtractorTest extends CodeGuardCustomTestCase
{
    /**
     * @throws ArrayIndexOutOfBoundsException
     */
    public function testParsesMultiLanguageDiffsAndIgnoresNoiseFiles(): void
    {
        $sut = new GitDiffExtractor();
        $rawDiff = file_get_contents(__DIR__ . '/../Fixtures/Files/diff001.txt');

        $files = $sut->parseUnifiedDiff($rawDiff);

        self::assertCount(2, $files, 'Expected composer.lock to be filtered out.');

        $firstFile = $files->getByNumericOffset(0);
        $secondFile = $files->getByNumericOffset(1);
        self::assertSame('src/Repository/UserRepository.php', $firstFile->getFilePath());
        self::assertSame('PHP', $firstFile->getLanguage());
        self::assertSame(1, $firstFile->getAddedLines());
        self::assertSame(1, $firstFile->getRemovedLines());

        self::assertSame('src/main/java/com/acme/OrderService.java', $secondFile->getFilePath());
        self::assertSame('Java', $secondFile->getLanguage());
        self::assertSame(1, $secondFile->getAddedLines());
        self::assertSame(0, $secondFile->getRemovedLines());
    }

    /**
     * @throws ArrayIndexOutOfBoundsException
     */
    public function testTruncatesOversizedDiffPatches(): void
    {
        $rawDiff = file_get_contents(__DIR__ . '/../Fixtures/Files/diff002.txt');
        $sut = new GitDiffExtractor();
        $files = $sut->parseUnifiedDiff($rawDiff, 100);

        self::assertCount(1, $files);
        self::assertStringContainsString(
            '[DIFF TRUNCATED FOR CONTEXT BUDGET]',
            $files->getByNumericOffset(0)->getPatch()
        );
    }
}
