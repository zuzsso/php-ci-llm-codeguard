<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Model\CodeReview\Fixtures\File\PHP;

use PDO;

/** @noinspection PhpUnused */

final readonly class None
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @noinspection PhpUnused */
    public function findActiveUserById(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, email FROM users WHERE id = :id AND active = 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }
}