--TEST--
AMQPConnection and AMQPChannel cannot be serialized
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
try {
    serialize(new AMQPConnection(['password' => 'secret']));
} catch (Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), PHP_EOL;
}

foreach (['AMQPConnection', 'AMQPChannel'] as $class) {
    try {
        unserialize('O:' . strlen($class) . ':"' . $class . '":0:{}');
    } catch (Exception $e) {
        echo get_class($e), ": ", $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECT--
Exception: Serialization of 'AMQPConnection' is not allowed
Exception: Unserialization of 'AMQPConnection' is not allowed
Exception: Unserialization of 'AMQP\Channel' is not allowed
