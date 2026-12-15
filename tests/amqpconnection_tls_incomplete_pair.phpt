--TEST--
TLS requires both the client certificate and its private key at connect time
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
use AMQP\ConnectionInfo;
use AMQP\ConnectionPool;
use AMQP\Exceptions\ConnectionException;

$pool = new ConnectionPool();
$info = ConnectionInfo::create([])->tlsDefaultCaCertificates(true)->persistent(true);
$certOnly = $info->tlsClientCertificate('client.pem');
$keyOnly = $info->tlsClientCertificateKey('client.key');

// Check the pair before trying to load the CA file.
$ca = ['cacert' => __DIR__ . '/no-such-ca.pem'];
$legacyCertOnly = new AMQPConnection($ca + ['cert' => 'client.pem']);
$legacyKeyOnly = new AMQPConnection($ca + ['key' => 'client.key']);

foreach ([
    fn () => $pool->connect($certOnly),
    fn () => $pool->connect($keyOnly),
    fn () => $legacyCertOnly->connect(),
    fn () => $legacyKeyOnly->pconnect(),
] as $connect) {
    try {
        $connect();
    } catch (ConnectionException $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECT--
A TLS client certificate requires a private key.
A TLS client private key requires a certificate.
A TLS client certificate requires a private key.
A TLS client private key requires a certificate.
