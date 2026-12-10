--TEST--
AMQP\ConnectionInfo::create() applies defaults, then the given parameters
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.host=default.example.org
amqp.heartbeat=7
--FILE--
<?php
use AMQP\ConnectionInfo;
use AMQP\SaslMethod;

var_dump(ConnectionInfo::create());

$info = ConnectionInfo::create([
    'host' => 'broker.example.org',
    'port' => 5673,
    'readTimeout' => 2,
    'connectionName' => 'worker',
    'saslMethod' => SaslMethod::External,
    'tlsCaCertificate' => '/etc/ssl/ca.pem',
    'persistent' => true,
]);
var_dump($info->host, $info->port, $info->readTimeout, $info->connectionName, $info->saslMethod, $info->tlsCaCertificate, $info->persistent);

$invalid = [
    ['nope' => 1],
    [0 => 'localhost'],
    ['port' => '5672'],
    ['readTimeout' => '1'],
    ['persistent' => 1],
    ['saslMethod' => AMQP\SaslMethod::Plain->value],
    ['host' => null],
    ['port' => 0],
    ['host' => ''],
    ['readTimeout' => -1],
    ['maximumChannelCount' => 0],
    ['login' => str_repeat('x', 1025)],
];

foreach ($invalid as $parameters) {
    try {
        ConnectionInfo::create($parameters);
        echo 'No exception', PHP_EOL;
    } catch (TypeError|ValueError $e) {
        echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}

try {
    $info->host = 'other.example.org';
} catch (Error $e) {
    echo $e->getMessage(), PHP_EOL;
}

try {
    new ConnectionInfo();
} catch (Error $e) {
    echo $e->getMessage(), PHP_EOL;
}

try {
    serialize($info);
} catch (Exception $e) {
    echo $e->getMessage(), PHP_EOL;
}

$reflection = new ReflectionClass(ConnectionInfo::class);
var_dump($reflection->isFinal(), $reflection->isReadOnly());
?>
--EXPECTF--
object(AMQP\ConnectionInfo)#%d (20) {
  ["host"]=>
  string(19) "default.example.org"
  ["port"]=>
  int(5672)
  ["vhost"]=>
  string(1) "/"
  ["login"]=>
  string(5) "guest"
  ["password"]=>
  string(5) "guest"
  ["connectTimeout"]=>
  float(0)
  ["readTimeout"]=>
  float(0)
  ["writeTimeout"]=>
  float(0)
  ["rpcTimeout"]=>
  float(0)
  ["heartbeatInterval"]=>
  int(7)
  ["maximumFrameSize"]=>
  int(131072)
  ["maximumChannelCount"]=>
  int(256)
  ["connectionName"]=>
  NULL
  ["saslMethod"]=>
  enum(AMQP\SaslMethod::Plain)
  ["tlsCaCertificate"]=>
  NULL
  ["tlsDefaultCaCertificates"]=>
  bool(false)
  ["tlsClientCertificate"]=>
  NULL
  ["tlsClientCertificateKey"]=>
  NULL
  ["tlsVerification"]=>
  bool(true)
  ["persistent"]=>
  bool(false)
}
string(18) "broker.example.org"
int(5673)
float(2)
string(6) "worker"
enum(AMQP\SaslMethod::External)
string(15) "/etc/ssl/ca.pem"
bool(true)
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) contains unknown key "nope"
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) contains unknown key ""
TypeError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "port" must be of type int, string given
TypeError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "readTimeout" must be of type float, string given
TypeError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "persistent" must be of type bool, int given
TypeError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "saslMethod" must be of type AMQP\SaslMethod, int given
TypeError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "host" must be of type string, null given
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "port" must be between 1 and 65535
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "host" must be a non-empty string of at most 512 characters
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "readTimeout" must be greater than or equal to 0
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "maximumChannelCount" must be between 1 and 256
ValueError: AMQP\ConnectionInfo::create(): Argument #1 ($parameters) key "login" must be a non-empty string of at most 1024 characters
Cannot modify readonly property AMQP\ConnectionInfo::$host
Call to private AMQP\ConnectionInfo::__construct() from global scope
Serialization of 'AMQP\ConnectionInfo' is not allowed
bool(true)
bool(true)
