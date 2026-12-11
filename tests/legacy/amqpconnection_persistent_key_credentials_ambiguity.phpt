--TEST--
Persistent connections are not shared between different credentials that serialize to the same string
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!@file_get_contents('http://guest:guest@' . getenv('PHP_AMQP_HOST') . ':15672/api/overview')) print "skip RabbitMQ management API is not reachable";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$api = 'http://guest:guest@' . getenv('PHP_AMQP_HOST') . ':15672/api';
$suffix = bin2hex(random_bytes(8));

// Two users whose login and password only differ in where the "_p:" separator of the pool key ends up
$users = [
    ["pamqp{$suffix}_p:x", 'y'],
    ["pamqp{$suffix}", 'x_p:y'],
];

function api(string $method, string $url, ?array $body = null): void
{
    file_get_contents($url, false, stream_context_create(['http' => [
        'method' => $method,
        'header' => 'Content-Type: application/json',
        'content' => $body === null ? '' : json_encode($body),
    ]]));
}

foreach ($users as [$login, $password]) {
    api('PUT', "$api/users/" . rawurlencode($login), ['password' => $password, 'tags' => '']);
    api('PUT', "$api/permissions/%2F/" . rawurlencode($login), ['configure' => '.*', 'write' => '.*', 'read' => '.*']);
}

$connections = [];
foreach ($users as [$login, $password]) {
    $cnn = new AMQPConnection(['login' => $login, 'password' => $password]);
    $cnn->setHost(getenv('PHP_AMQP_HOST'));
    try {
        $cnn->pconnect();
        echo "connected as ", $cnn->getLogin(), "\n";
    } catch (AMQPConnectionException $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
    }
    $connections[] = $cnn;
}

foreach ($connections as $cnn) {
    if ($cnn->isConnected()) {
        $cnn->pdisconnect();
    }
}
foreach ($users as [$login]) {
    api('DELETE', "$api/users/" . rawurlencode($login));
}
?>
==DONE==
--EXPECTF--
connected as pamqp%s_p:x
connected as pamqp%s
==DONE==
