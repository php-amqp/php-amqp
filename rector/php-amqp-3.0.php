<?php

declare(strict_types=1);

/*
 * Rector set migrating code to the php-amqp 3.0 API: namespaced class names, flag classes and enums.
 *
 * Use it from your rector.php with ->withSets([__DIR__ . '/path/to/php-amqp-3.0.php']).
 */

use PhpAmqp\Rector\MigrateGlobalConstantsRector;
use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;

require_once __DIR__ . '/MigrateGlobalConstantsRector.php';

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(RenameClassRector::class, [
        'AMQPBasicProperties' => 'AMQP\\BasicProperties',
        'AMQPChannel' => 'AMQP\\Channel',
        'AMQPChannelException' => 'AMQP\\ChannelException',
        'AMQPConnectionException' => 'AMQP\\ConnectionException',
        'AMQPConnectionIO' => 'AMQP\\ConnectionIO',
        'AMQPDecimal' => 'AMQP\\Decimal',
        'AMQPEnvelope' => 'AMQP\\Envelope',
        'AMQPEnvelopeException' => 'AMQP\\EnvelopeException',
        'AMQPException' => 'AMQP\\Exception',
        'AMQPExchange' => 'AMQP\\Exchange',
        'AMQPExchangeException' => 'AMQP\\ExchangeException',
        'AMQPQueue' => 'AMQP\\Queue',
        'AMQPQueueException' => 'AMQP\\QueueException',
        'AMQPTimestamp' => 'AMQP\\Timestamp',
        'AMQPValue' => 'AMQP\\Value',
        'AMQPValueException' => 'AMQP\\ValueException',
    ]);
    $rectorConfig->rule(MigrateGlobalConstantsRector::class);
};
