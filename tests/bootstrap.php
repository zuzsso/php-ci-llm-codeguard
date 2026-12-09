<?php

/** @noinspection PhpUnhandledExceptionInspection */

declare(strict_types=1);

use DI\ContainerBuilder;
use CodeGuard\CodeGuardDiDefinitions;

require_once __DIR__ . '/../vendor/autoload.php';

$builder = new ContainerBuilder();

$builder->useAutowiring(true);

$builder->addDefinitions(CodeGuardDiDefinitions::getDependencies());

$GLOBALS['diContainer'] = $builder->build();
