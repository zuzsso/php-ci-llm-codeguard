<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Model\CodeReview\Fixtures\File\PHP;

/** @noinspection PhpUnused */

class Medium
{
    /** @noinspection PhpUnused */
    public function generatePasswordResetToken(string $userEmail): string
    {
        // Medium: Predictable, collision-prone MD5 hash using timestamp instead of random_bytes()
        return md5($userEmail . time());
    }
}
