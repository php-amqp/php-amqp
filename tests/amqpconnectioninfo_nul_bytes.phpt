--TEST--
AMQP\ConnectionInfo rejects NUL bytes in settings librabbitmq reads as C strings, without echoing the value
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\ConnectionInfo;

$secret = "s3cr3t\0tail";

function attempt(callable $callback): void {
    try {
        $callback();
        echo "no exception\n";
    } catch (Throwable $e) {
        echo get_class($e), ": ", $e->getMessage(), "\n";
        if (str_contains($e->getMessage(), 's3cr3t') || str_contains($e->getMessage(), 'tail')) {
            echo "message leaks the value\n";
        }
    }
}

$fields = [
    'host', 'vhost', 'login', 'password', 'connectionName',
    'tlsCaCertificate', 'tlsClientCertificate', 'tlsClientCertificateKey',
];

echo "create()\n";
foreach ($fields as $key) {
    attempt(fn () => ConnectionInfo::create([$key => $secret]));
}

echo "withers\n";
$info = ConnectionInfo::create();
foreach ($fields as $method) {
    attempt(fn () => $info->{$method}($secret));
}

foreach (['literal' => $secret, 'encoded' => rawurlencode($secret)] as $kind => $value) {
    echo "$kind URI components and query values\n";
    foreach ([
        "amqp://$value@localhost/",
        "amqp://guest:$value@localhost/",
        "amqp://$value/",
        "amqp://localhost/$value",
        "amqp://localhost/?heartbeat=1&connection_name=$value&heartbeat=2",
        "amqps://localhost/?cacertfile=$value",
        "amqps://localhost/?certfile=$value",
        "amqps://localhost/?keyfile=$value",
    ] as $uri) {
        attempt(fn () => ConnectionInfo::parse($uri));
    }
}

echo "parameter names and values are checked before conversion\n";
attempt(fn () => ConnectionInfo::parse('amqp://localhost/?heartbeat%00tail=5'));
attempt(fn () => ConnectionInfo::parse("amqp://localhost/?heartbeat\0tail=5"));
attempt(fn () => ConnectionInfo::parse('amqps://localhost/?verify=verify_peer%00tail'));
attempt(fn () => ConnectionInfo::parse('amqp://localhost/?heartbeat=s3cr3t%00tail'));

echo "INI defaults\n";
foreach (['amqp.host', 'amqp.vhost', 'amqp.login', 'amqp.password', 'amqp.cacert', 'amqp.cert', 'amqp.key'] as $setting) {
    $before = ini_get($setting);
    var_dump(ini_set($setting, $secret) === false && ini_get($setting) === $before);
}

echo "rejected before connecting\n";
$server = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
attempt(fn () => (new AMQP\ConnectionPool())->connect(ConnectionInfo::create(['host' => "127.0.0.1\0x", 'port' => $port, 'persistent' => true])));
attempt(fn () => (new AMQP\ConnectionPool())->connect(ConnectionInfo::parse("amqp://127.0.0.1%00x:$port/")));
$read = [$server];
$write = $except = null;
var_dump(stream_select($read, $write, $except, 0, 200000));

echo "settings without NUL bytes still work\n";
$valid = ConnectionInfo::parse('amqp://user:p%40ss@localhost/v?&&connection%5Fname=x%26y%3Dz%2500&&heartbeat=5&');
var_dump($valid->password, $valid->connectionName, $valid->heartbeatInterval);
?>
==DONE==
--EXPECT--
create()
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "host" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "vhost" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "login" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "password" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "connectionName" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "tlsCaCertificate" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "tlsClientCertificate" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "tlsClientCertificateKey" must not contain NUL bytes
withers
ValueError: AMQP\ConnectionInfo::host(): Argument #1 ($host) must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::vhost(): Argument #1 ($vhost) must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::login(): Argument #1 ($login) must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::password(): Argument #1 ($password) must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::connectionName(): Argument #1 ($connectionName) must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::tlsCaCertificate(): Argument #1 ($tlsCaCertificate) must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::tlsClientCertificate(): Argument #1 ($tlsClientCertificate) must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::tlsClientCertificateKey(): Argument #1 ($tlsClientCertificateKey) must not contain NUL bytes
literal URI components and query values
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "login" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "password" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "host" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "vhost" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "connection_name" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "cacertfile" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "certfile" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "keyfile" must not contain NUL bytes
encoded URI components and query values
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "login" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "password" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "host" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "vhost" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "connection_name" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "cacertfile" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "certfile" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "keyfile" must not contain NUL bytes
parameter names and values are checked before conversion
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must not contain NUL bytes in parameter names
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must not contain NUL bytes in parameter names
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "verify" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "heartbeat" must not contain NUL bytes
INI defaults
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
rejected before connecting
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "host" must not contain NUL bytes
ValueError: AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "host" must not contain NUL bytes
int(0)
settings without NUL bytes still work
string(4) "p@ss"
string(8) "x&y=z%00"
int(5)
==DONE==
