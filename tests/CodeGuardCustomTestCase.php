<?php

declare(strict_types=1);

namespace CodeGuard\Tests;

use DI\Container;
use PHPUnit\Framework\TestCase;

class CodeGuardCustomTestCase extends TestCase
{
    protected Container $diContainer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->diContainer = $GLOBALS['diContainer'];
    }
}
