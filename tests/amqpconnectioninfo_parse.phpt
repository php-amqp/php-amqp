--TEST--
AMQP\ConnectionInfo::parse() reads AMQP URIs
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\ConnectionInfo;

function show(ConnectionInfo $info): void
{
    printf(
        "%s:%d vhost=%s login=%s password=%s tls=%s/%s/%s heartbeat=%d connect=%.3F\n",
        $info->host,
        $info->port,
        var_export($info->vhost, true),
        $info->login,
        $info->password,
        var_export($info->tlsDefaultCaCertificates, true),
        var_export($info->tlsCaCertificate, true),
        var_export($info->tlsVerification, true),
        $info->heartbeatInterval,
        $info->connectTimeout
    );
}

show(ConnectionInfo::parse('amqp://broker.example.org'));
show(ConnectionInfo::parse('amqp://user%40example:p%3Ass%2Fword@broker.example.org:5673/production'));
show(ConnectionInfo::parse('amqp://broker.example.org/%2F'));
show(ConnectionInfo::parse('amqp://broker.example.org/a%2Fb'));
show(ConnectionInfo::parse('AMQP://[::1]:5673'));
show(ConnectionInfo::parse('amqps://broker.example.org'));
show(ConnectionInfo::parse('amqps://broker.example.org:5000?cacertfile=%2Fetc%2Fca.pem&verify=verify_none'));
show(ConnectionInfo::parse('amqp://broker.example.org?heartbeat=30&connection_timeout=1500'));

$info = ConnectionInfo::parse(
    'amqp://broker.example.org?channel_max=10&frame_max=4096&auth_mechanism=EXTERNAL&certfile=%2Fcert.pem&keyfile=%2Fkey.pem'
    . '&read_timeout=1.5&write_timeout=2&rpc_timeout=3&connection_name=my+worker&persistent=true'
);
var_dump(
    $info->maximumChannelCount,
    $info->maximumFrameSize,
    $info->saslMethod,
    $info->tlsClientCertificate,
    $info->tlsClientCertificateKey,
    $info->readTimeout,
    $info->writeTimeout,
    $info->rpcTimeout,
    $info->connectionName,
    $info->persistent
);

// Appendix A of the RabbitMQ URI specification, except the examples with an empty username, password or vhost, which
// cannot connect and are rejected below
$examples = [
    'amqp://user:pass@host:10000/vhost',
    'amqp://user%61:%61pass@ho%61st:10000/v%2fhost',
    'amqp://',
    'amqp://user@',
    'amqp://user:pass@',
    'amqp://host',
    'amqp://:10000',
    'amqp:///vhost',
    'amqp://host/%2f',
    'amqp://[::1]',
];

foreach ($examples as $uri) {
    $info = ConnectionInfo::parse($uri);
    printf(
        "%s => %s %s %s %d %s\n",
        $uri,
        var_export($info->login, true),
        var_export($info->password, true),
        var_export($info->host, true),
        $info->port,
        var_export($info->vhost, true)
    );
}

$invalid = [
    'broker.example.org',
    'http://broker.example.org',
    'amqp:local',
    'amqp:/local',
    'amqp://host:port',
    'amqp://[::1',
    'amqp://[::1]x',
    'amqp://host/vhost#fragment',
    'amqp://host:99999',
    'amqp://host/',
    'amqp://:@/',
    'amqp://user:@host',
    'amqp://broker.example.org/a/b',
    'amqp://broker.example.org?nope=1',
    'amqp://broker.example.org?heartbeat=often',
    'amqp://broker.example.org?heartbeat=-1',
    'amqp://broker.example.org?persistent=yes',
    'amqp://broker.example.org?auth_mechanism=AMQPLAIN',
    'amqp://broker.example.org?channel_max=1000',
];

foreach ($invalid as $uri) {
    try {
        ConnectionInfo::parse($uri);
        echo 'No exception', PHP_EOL;
    } catch (ValueError $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}
?>
--EXPECT--
broker.example.org:5672 vhost='/' login=guest password=guest tls=false/NULL/true heartbeat=0 connect=0.000
broker.example.org:5673 vhost='production' login=user@example password=p:ss/word tls=false/NULL/true heartbeat=0 connect=0.000
broker.example.org:5672 vhost='/' login=guest password=guest tls=false/NULL/true heartbeat=0 connect=0.000
broker.example.org:5672 vhost='a/b' login=guest password=guest tls=false/NULL/true heartbeat=0 connect=0.000
::1:5673 vhost='/' login=guest password=guest tls=false/NULL/true heartbeat=0 connect=0.000
broker.example.org:5671 vhost='/' login=guest password=guest tls=true/NULL/true heartbeat=0 connect=0.000
broker.example.org:5000 vhost='/' login=guest password=guest tls=false/'/etc/ca.pem'/false heartbeat=0 connect=0.000
broker.example.org:5672 vhost='/' login=guest password=guest tls=false/NULL/true heartbeat=30 connect=1.500
int(10)
int(4096)
enum(AMQP\SaslMethod::External)
string(9) "/cert.pem"
string(8) "/key.pem"
float(1.5)
float(2)
float(3)
string(9) "my worker"
bool(true)
amqp://user:pass@host:10000/vhost => 'user' 'pass' 'host' 10000 'vhost'
amqp://user%61:%61pass@ho%61st:10000/v%2fhost => 'usera' 'apass' 'hoast' 10000 'v/host'
amqp:// => 'guest' 'guest' 'localhost' 5672 '/'
amqp://user@ => 'user' 'guest' 'localhost' 5672 '/'
amqp://user:pass@ => 'user' 'pass' 'localhost' 5672 '/'
amqp://host => 'guest' 'guest' 'host' 5672 '/'
amqp://:10000 => 'guest' 'guest' 'localhost' 10000 '/'
amqp:///vhost => 'guest' 'guest' 'localhost' 5672 'vhost'
amqp://host/%2f => 'guest' 'guest' 'host' 5672 '/'
amqp://[::1] => 'guest' 'guest' '::1' 5672 '/'
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must be a valid amqp:// or amqps:// URI
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must use the amqp or amqps scheme
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must be a valid amqp:// or amqps:// URI
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must be a valid amqp:// or amqps:// URI
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must be a valid amqp:// or amqps:// URI
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must be a valid amqp:// or amqps:// URI
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must be a valid amqp:// or amqps:// URI
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must be a valid amqp:// or amqps:// URI
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "port" must be between 1 and 65535
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "vhost" must be a non-empty string of at most 512 characters
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "login" must be a non-empty string of at most 1024 characters
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) component "password" must be a non-empty string of at most 1024 characters
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) must encode "/" in the vhost as %2F
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) contains unknown parameter "nope"
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "heartbeat" must be of type int, "often" given
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "heartbeat" must be between 0 and 2147483647
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "persistent" must be of type bool, "yes" given
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "auth_mechanism" must be of type AMQP\SaslMethod, "AMQPLAIN" given
AMQP\ConnectionInfo::parse(): Argument #1 ($connectionString) parameter "channel_max" must be between 1 and 256
