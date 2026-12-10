<?php

declare(strict_types=1);

namespace CodeGuard\Model\DiffExtract\Service;

use CodeGuard\Model\DiffExtract\Type\DiffFileDTO;
use CodeGuard\Model\DiffExtract\Type\DiffFileDTOCollection;
use CodeGuard\Model\DiffExtract\UseCase\DiffExtractorInterface;
use RuntimeException;

final readonly class GitDiffExtractor implements DiffExtractorInterface
{
    private const array IGNORED_PATTERNS = [
        '/^vendor\//',
        '/^node_modules\//',
        '/composer\.lock$/',
        '/package-lock\.json$/',
        '/yarn\.lock$/',
        '/\.min\.(js|css)$/',
        '/\.map$/',
        '/\.(png|jpg|jpeg|gif|svg|ico|pdf|zip|phar)$/i',
    ];

    /**
     * @inheritDoc
     */
    public function extractDiff(
        string $repositoryPath,
        string $baseRef,
        string $headRef = 'HEAD'
    ): DiffFileDTOCollection {
        // Use triple-dot syntax (base...head) to inspect only changes introduced on the PR/feature branch
        $range = "$baseRef...$headRef";
        $rawDiff =
            $this->runGitCommand($repositoryPath, ['diff', '--unified=3', '--no-color', '--diff-filter=AM', $range]);

        if (trim($rawDiff) === '') {
            return new DiffFileDTOCollection();
        }

        return $this->parseUnifiedDiff($rawDiff);
    }

    /**
     * @inheritDoc
     */
    public function parseUnifiedDiff(string $rawDiff, int $maxPatchCharsPerFile = 8000): DiffFileDTOCollection
    {
        $result = new DiffFileDTOCollection();

        // Split on each "diff --git a/... b/..." header
        $fileBlocks = preg_split('/^diff --git /m', $rawDiff, -1, PREG_SPLIT_NO_EMPTY);
        if ($fileBlocks === false) {
            return $result;
        }

        foreach ($fileBlocks as $block) {
            // Extract target file path from "a/foo b/foo"
            if (!preg_match('/^a\/.+?\s+b\/(.+)$/m', $block, $matches)) {
                continue;
            }

            $filePath = trim($matches[1]);

            if ($this->shouldIgnoreFile($filePath)) {
                continue;
            }

            // Strip git metadata headers down to the first @@ hunk marker
            $hunkPos = strpos($block, '@@');
            if ($hunkPos === false) {
                continue; // Binary file or mode-only change
            }

            $patch = substr($block, $hunkPos);
            $added = 0;
            $removed = 0;

            foreach (explode("\n", $patch) as $line) {
                if (str_starts_with($line, '+') && !str_starts_with($line, '+++')) {
                    $added++;
                } elseif (str_starts_with($line, '-') && !str_starts_with($line, '---')) {
                    $removed++;
                }
            }

            if (mb_strlen($patch) > $maxPatchCharsPerFile) {
                $patch =
                    mb_substr($patch, 0, $maxPatchCharsPerFile) . "\n... [DIFF TRUNCATED FOR CONTEXT BUDGET]";
            }

            $result->addDiffFile(
                new DiffFileDTO(
                    $filePath,
                    $this->detectLanguage($filePath),
                    trim($patch),
                    $added,
                    $removed
                )
            );
        }

        return $result;
    }

    private function shouldIgnoreFile(string $filePath): bool
    {
        foreach (self::IGNORED_PATTERNS as $pattern) {
            if (preg_match($pattern, $filePath) === 1) {
                return true;
            }
        }

        return false;
    }

    private function detectLanguage(string $filePath): string
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($ext) {
            'php' => 'PHP',
            'java' => 'Java',
            'js', 'mjs' => 'JavaScript',
            'ts', 'tsx' => 'TypeScript',
            'sql' => 'SQL',
            'py' => 'Python',
            'sh', 'bash' => 'Shell',
            'yml', 'yaml' => 'YAML',
            default => strtoupper($ext ?: 'TEXT'),
        };
    }

    /**
     * Executes git safely via proc_open with an argument array (immune to shell injection).
     *
     * @param string[] $args
     */
    private function runGitCommand(string $repositoryPath, array $args): string
    {
        $command = array_merge(['git', '-C', $repositoryPath], $args);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Failed to spawn git process.');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]) ?: '';
        $stderr = stream_get_contents($pipes[2]) ?: '';
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            throw new RuntimeException("Git diff failed (exit $exitCode): " . trim($stderr));
        }

        return $stdout;
    }
}
