--TEST--
Bug 19840: Connection Exception
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$lServer['host'] = 'ip.ad.dr.ess';
$lServer['port'] = '5672';
$lServer['vhost'] = '/test';
$lServer['user'] = 'test';
$lServer['password'] = 'test';

try {
    $cnn = new AMQPConnection($lServer);
	$cnn->connect();
    echo "No exception thrown\n";
} catch (Exception $e) {
    echo get_class($e), "({$e->getCode()}): ", $e->getMessage();
}
?>
--EXPECT--
AMQP\Exceptions\ConnectionException(0): Socket error: could not connect to host, hostname lookup failed