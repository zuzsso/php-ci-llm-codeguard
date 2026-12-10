<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Model\CodeReview\Fixtures\File\PHP;

/** @noinspection PhpUnused */

class High1
{
    /** @noinspection PhpUnused */
    public function renderWelcomeBanner(): void
    {
        // High: Unescaped user-controlled query parameter echoed directly into HTML
        $username = $_GET['username'] ?? 'Guest';
        echo '<div class="banner">Welcome back, ' . $username . '!</div>';
    }
}
