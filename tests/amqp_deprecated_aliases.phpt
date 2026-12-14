--TEST--
Using a deprecated class alias in compiled code raises E_DEPRECATED
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=1
--FILE--
<?php
$code = <<<'PHP'
use AMQPQueue as LegacyQueue;
use AMQP\Envelope;
use Vendor\AMQPExchange;

function consume(AMQPChannel $channel, ?AMQPQueue $queue): AMQPEnvelope|false {
    try {
        return $queue instanceof \AMQPQueue ? $queue->get() : false;
    } catch (AMQPQueueException|AMQP\Exceptions\QueueException $e) {
        return false;
    }
}

new AMQPDecimal(1, 2);
AMQPTimestamp::class;
namespace\AMQPValue::class;
AMQPExchange::class;
class_exists('AMQPValueException');
new AMQPConnection();
PHP;

$namespaced = <<<'PHP'
namespace App;

use AMQPEnvelopeException;

function f(AMQPChannel $relative, \AMQPChannelException $global) {}

class Q extends \AMQPException {}
PHP;

eval($code);
echo "---\n";
eval($namespaced);
echo "---\n";
ini_set('amqp.deprecate_aliases', '0');
eval('new AMQPDecimal(1, 2); new AMQPConnection();');
echo "done\n";
?>
--EXPECTF--
Deprecated: Class AMQPQueue is deprecated, use AMQP\Queue instead in %s : eval()'d code on line 1

Deprecated: Class AMQPChannel is deprecated, use AMQP\Channel instead in %s : eval()'d code on line 5

Deprecated: Class AMQPQueue is deprecated, use AMQP\Queue instead in %s : eval()'d code on line 5

Deprecated: Class AMQPEnvelope is deprecated, use AMQP\Envelope instead in %s : eval()'d code on line 5

Deprecated: Class AMQPQueue is deprecated, use AMQP\Queue instead in %s : eval()'d code on line 7

Deprecated: Class AMQPQueueException is deprecated, use AMQP\Exceptions\QueueException instead in %s : eval()'d code on line 8

Deprecated: Class AMQPDecimal is deprecated, use AMQP\Values\Decimal instead in %s : eval()'d code on line 13

Deprecated: Class AMQPTimestamp is deprecated, use AMQP\Values\Timestamp instead in %s : eval()'d code on line 14

Deprecated: Class AMQPValue is deprecated, use AMQP\Values\Value instead in %s : eval()'d code on line 15

Deprecated: Class AMQPConnection is deprecated, use AMQP\ConnectionInfo instead in %s : eval()'d code on line 18
---

Deprecated: Class AMQPEnvelopeException is deprecated, use AMQP\Exceptions\EnvelopeException instead in %s : eval()'d code on line 3

Deprecated: Class AMQPChannelException is deprecated, use AMQP\Exceptions\ChannelException instead in %s : eval()'d code on line 5

Deprecated: Class AMQPException is deprecated, use AMQP\Exceptions\Exception instead in %s : eval()'d code on line 7
---
done
