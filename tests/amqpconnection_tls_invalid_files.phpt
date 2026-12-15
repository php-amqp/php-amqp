--TEST--
AMQPConnection - TLS - unusable CA certificate or client certificate
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!file_exists(__DIR__ . "/../infra/tls/certificates/testca/cacert.pem")) print "skip CA certificate is not available";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$credentials = [
    'port' => 5671,
    'host' => '127.0.0.1',
    'cacert' => __DIR__ . '/no-such-cacert.pem',
];
try {
    (new AMQPConnection($credentials))->connect();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

$credentials['cacert'] = __DIR__ . '/../infra/tls/certificates/testca/cacert.pem';
$credentials['cert'] = __DIR__ . '/no-such-cert.pem';
$credentials['key'] = __DIR__ . '/no-such-key.pem';
try {
    (new AMQPConnection($credentials))->connect();
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}
?>
--EXPECTF--
AMQP\Exceptions\ConnectionException: Socket error: could not set CA certificate.
AMQP\Exceptions\ConnectionException: Socket error: could not set client cert, %s
