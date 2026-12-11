--TEST--
AMQPConnection - TLS - default CA certificates
--SKIPIF--
<?php
require __DIR__ . "/_test_helpers.php.inc";
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_SSL_HOST")) print "skip PHP_AMQP_SSL_HOST environment variable is not set";
elseif (!file_exists(__DIR__ . "/../../infra/tls/certificates/testca/cacert.pem")) print "skip CA certificate is not available";
elseif (version_compare(librabbitmq_version(), "0.14.0", "<")) print "skip librabbitmq 0.14.0 or later required";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
// The test CA is not part of the system trust store, so verification against the default CA certificates must fail
$cnn = new AMQPConnection(['port' => 5671, 'host' => getenv('PHP_AMQP_SSL_HOST'), 'default_ca' => true]);
try {
    $cnn->connect();
    echo "connected", PHP_EOL;
} catch (AMQPConnectionException $e) {
    echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
}

// Without verification the connection is still encrypted
$cnn = new AMQPConnection(['port' => 5671, 'host' => getenv('PHP_AMQP_SSL_HOST'), 'default_ca' => true, 'verify' => false]);
$cnn->connect();
echo ($cnn->isConnected() ? 'connected' : 'disconnected'), PHP_EOL;

// The default CA certificates can be combined with a custom CA certificate
$cnn = new AMQPConnection();
$cnn->setPort(5671);
$cnn->setHost(getenv('PHP_AMQP_SSL_HOST'));
$cnn->setCACert(__DIR__ . "/../../infra/tls/certificates/testca/cacert.pem");
$cnn->enableDefaultCa();
$cnn->connect();
echo ($cnn->isConnected() ? 'connected' : 'disconnected'), PHP_EOL;
?>
--EXPECTF--
AMQP\Exceptions\ConnectionException: Socket error: could not connect to host, %s
connected
connected
