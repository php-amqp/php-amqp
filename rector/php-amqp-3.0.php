<?php

declare(strict_types=1);

/*
 * Rector set migrating code to the php-amqp 3.0 API: namespaced class names, flag classes and enums.
 *
 * Use it from your rector.php with ->withSets([__DIR__ . '/path/to/php-amqp-3.0.php']).
 */

use PhpAmqp\Rector\MigrateGlobalConstantsRector;
use PhpAmqp\Rector\RemoveDeprecatedClassImportsRector;
use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;

require_once __DIR__ . '/MigrateGlobalConstantsRector.php';
require_once __DIR__ . '/RemoveDeprecatedClassImportsRector.php';

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(RenameClassRector::class, RemoveDeprecatedClassImportsRector::CLASS_RENAMES);
    $rectorConfig->rule(RemoveDeprecatedClassImportsRector::class);
    $rectorConfig->rule(MigrateGlobalConstantsRector::class);
};
