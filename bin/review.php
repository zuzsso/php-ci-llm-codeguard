<?php

/** @noinspection PhpUnhandledExceptionInspection */

declare(strict_types=1);

require __DIR__ . '/../public/index.php';

use CodeGuard\Controller\CLI\Review\ReviewController;

global $diContainer;

/** @var ReviewController $controller */
$controller = $diContainer->get(ReviewController::class);

exit($controller->run($argv));
