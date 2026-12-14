--TEST--
AMQPConnection redacts credentials and passwords in exception traces
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
zend.exception_ignore_args=0
--FILE--
<?php
$password = str_repeat('p', 1025);
try {
    new AMQPConnection(['password' => $password]);
} catch (AMQP\Exceptions\ConnectionException $e) {
    var_dump($e->getTrace()[0]['args'][0] instanceof SensitiveParameterValue);
}

$connection = new AMQPConnection();
try {
    $connection->setPassword($password);
} catch (AMQP\Exceptions\ConnectionException $e) {
    var_dump($e->getTrace()[0]['args'][0] instanceof SensitiveParameterValue);
}
?>
--EXPECT--
bool(true)
bool(true)
