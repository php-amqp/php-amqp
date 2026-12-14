--TEST--
AMQP\ConnectionInfo methods named after properties return a changed copy
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
declare(strict_types=1);

use AMQP\ConnectionInfo;
use AMQP\SaslMethod;

$original = ConnectionInfo::create();

$changes = [
    'host' => 'broker.example.org',
    'port' => 5673,
    'vhost' => 'production',
    'login' => 'user',
    'password' => 'secret',
    'connectTimeout' => 1.5,
    'readTimeout' => 2.5,
    'writeTimeout' => 3.5,
    'rpcTimeout' => 4.5,
    'heartbeatInterval' => 30,
    'maximumFrameSize' => 4096,
    'maximumChannelCount' => 10,
    'connectionName' => 'worker',
    'saslMethod' => SaslMethod::External,
    'tlsCaCertificate' => '/ca.pem',
    'tlsDefaultCaCertificates' => true,
    'tlsClientCertificate' => '/cert.pem',
    'tlsClientCertificateKey' => '/key.pem',
    'tlsVerification' => false,
    'persistent' => true,
];

$info = $original;
foreach ($changes as $property => $value) {
    $changed = $info->$property(...[$property => $value]);
    if ($changed === $info || $changed->$property !== $value) {
        echo 'Not changed: ', $property, PHP_EOL;
    }
    $info = $changed;
}

var_dump($info == ConnectionInfo::create($changes));
var_dump($original == ConnectionInfo::create());

var_dump(
    $info->connectionName(null)->connectionName,
    $info->tlsCaCertificate(null)->tlsCaCertificate,
    $info->tlsClientCertificate(null)->tlsClientCertificate,
    $info->tlsClientCertificateKey(null)->tlsClientCertificateKey,
);

$invalid = [
    ['host', ''],
    ['port', 65536],
    ['vhost', str_repeat('v', 513)],
    ['password', str_repeat('p', 1025)],
    ['readTimeout', -0.1],
    ['heartbeatInterval', -1],
    ['maximumFrameSize', 0],
    ['maximumChannelCount', 257],
];

foreach ($invalid as [$method, $value]) {
    try {
        $original->$method($value);
        echo 'No exception', PHP_EOL;
    } catch (ValueError $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}

foreach (['port' => '5672', 'saslMethod' => 'External'] as $method => $value) {
    try {
        $original->$method($value);
    } catch (TypeError $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}

foreach (['password', 'parse', 'create'] as $method) {
    $parameter = (new ReflectionMethod(ConnectionInfo::class, $method))->getParameters()[0];
    echo $method, ': ', count($parameter->getAttributes(SensitiveParameter::class)), PHP_EOL;
}
?>
--EXPECT--
bool(true)
bool(true)
NULL
NULL
NULL
NULL
AMQP\ConnectionInfo::host(): Argument #1 ($host) must be a non-empty string of at most 512 characters
AMQP\ConnectionInfo::port(): Argument #1 ($port) must be between 1 and 65535
AMQP\ConnectionInfo::vhost(): Argument #1 ($vhost) must be a string of at most 512 characters
AMQP\ConnectionInfo::password(): Argument #1 ($password) must be a string of at most 1024 characters
AMQP\ConnectionInfo::readTimeout(): Argument #1 ($readTimeout) must be greater than or equal to 0
AMQP\ConnectionInfo::heartbeatInterval(): Argument #1 ($heartbeatInterval) must be between 0 and 2147483647
AMQP\ConnectionInfo::maximumFrameSize(): Argument #1 ($maximumFrameSize) must be between 1 and 2147483647
AMQP\ConnectionInfo::maximumChannelCount(): Argument #1 ($maximumChannelCount) must be between 1 and 256
AMQP\ConnectionInfo::port(): Argument #1 ($port) must be of type int, string given
AMQP\ConnectionInfo::saslMethod(): Argument #1 ($saslMethod) must be of type AMQP\SaslMethod, string given
password: 1
parse: 1
create: 1
