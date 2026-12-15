--TEST--
AMQPExchange publish with properties - ignore unsupported header values (NULL, object, resources)
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

$ex = new AMQP\Exchange($ch);
$ex->setName("exchange-" . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

$attrs = array(
    'headers' => array(
        'null'     => null,
        'object'   => new stdClass(),
        'resource' => fopen(__FILE__, 'r'),
    ),
);

var_dump($ex->publish('message', 'routing.key', AMQP\Flags\None::Flag, $attrs));

$ex->delete();


?>
--EXPECTF--
Warning: AMQP\Exchange::publish(): Ignoring field 'object' due to unsupported value type (object) in %s on line %d

Warning: AMQP\Exchange::publish(): Ignoring field 'resource' due to unsupported value type (resource) in %s on line %d
NULL
