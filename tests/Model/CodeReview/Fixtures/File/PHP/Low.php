<?php

declare(strict_types=1);

namespace CodeGuard\Tests\Model\CodeReview\Fixtures\File\PHP;

/** @noinspection PhpUnused */

class Low
{
    /** @noinspection PhpUnused */
    public function isAdminRole(string $role): bool
    {
        // Low: Unused local variable and loose comparison
        /** @noinspection PhpUnusedLocalVariableInspection */
        $auditFlag = true;

        /** @noinspection TypeUnsafeComparisonInspection */
        return $role == 'admin';
    }
}