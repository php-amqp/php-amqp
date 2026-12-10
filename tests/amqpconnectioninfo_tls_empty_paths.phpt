--TEST--
AMQP\ConnectionInfo rejects empty TLS certificate paths, which would select a plain TCP connection
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\ConnectionInfo;

$attempts = [
    fn () => ConnectionInfo::parse('amqps://broker.example.org?cacertfile='),
    fn () => ConnectionInfo::parse('amqps://broker.example.org?certfile=&keyfile=key.pem'),
    fn () => ConnectionInfo::create(['tlsCaCertificate' => '']),
    fn () => ConnectionInfo::create([])->tlsClientCertificateKey(''),
];
foreach ($attempts as $attempt) {
    try {
        $attempt();
    } catch (ValueError $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}

$info = ConnectionInfo::parse('amqps://broker.example.org?cacertfile=ca.pem');
var_dump($info->tlsCaCertificate, $info->tlsDefaultCaCertificates);
var_dump(ConnectionInfo::create([])->tlsCaCertificate(null)->tlsCaCertificate);
?>
--EXPECTF--
AMQP\ConnectionInfo::parse(): Argument #1 ($%s) parameter "cacertfile" must not be an empty string
AMQP\ConnectionInfo::parse(): Argument #1 ($%s) parameter "certfile" must not be an empty string
AMQP\ConnectionInfo::create(): Argument #1 ($%s) key "tlsCaCertificate" must not be an empty string
AMQP\ConnectionInfo::tlsClientCertificateKey(): Argument #1 ($%s) %s
string(6) "ca.pem"
bool(false)
NULL
