<?php

declare(strict_types=1);

namespace PhpAmqp\Rector\Set;

/**
 * Sets migrating code between major versions of the php-amqp extension, e.g. ->withSets([AmqpSetList::AMQP_30])
 */
final class AmqpSetList
{
    /**
     * Migrates code written for php-amqp 2.x to the 3.0 API
     */
    public const AMQP_30 = __DIR__ . '/../../config/sets/amqp30.php';
}
