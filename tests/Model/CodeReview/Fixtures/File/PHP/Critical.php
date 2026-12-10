<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Model\CodeReview\Fixtures\File\PHP;

use PDO;

/** @noinspection PhpUnused */

class Critical
{
    /** @noinspection PhpUnused */
    public function findUserByEmail(string $email): array | false
    {
        // Critical: Hardcoded production credentials + direct SQL injection
        $pdo = new PDO('mysql:host=10.0.0.5;dbname=prod_users', 'root', 'SuperSecretProdPassword123!');
        /** @noinspection OneTimeUseVariablesInspection */
        $stmt = $pdo->query("SELECT * FROM users WHERE email = '" . $email . "'");

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
