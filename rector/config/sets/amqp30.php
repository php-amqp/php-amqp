<?php

declare(strict_types=1);

use PhpAmqp\Rector\Rector\MigrateGlobalConstantsRector;
use PhpAmqp\Rector\Rector\RemoveDeprecatedClassImportsRector;
use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;

/*
 * Migrates code to the php-amqp 3.0 API: namespaced class names, flag enums and enums.
 */
return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(RenameClassRector::class, RemoveDeprecatedClassImportsRector::CLASS_RENAMES);
    $rectorConfig->rule(RemoveDeprecatedClassImportsRector::class);
    $rectorConfig->rule(MigrateGlobalConstantsRector::class);
};
