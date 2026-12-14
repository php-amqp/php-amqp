--TEST--
AMQPConnection parameter validation
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
--FILE--
<?php
$parameters = [
    ['login', 'setLogin', 'getLogin', [str_repeat('X', 1025), 'user']],
    ['password', 'setPassword', 'getPassword', [str_repeat('X', 1025), 'pass']],
    ['host', 'setHost', 'getHost', [str_repeat('X', 513), 'host']],
    ['vhost', 'setVhost', 'getVhost', [str_repeat('X', 513), 'vhost']],
    ['port', 'setPort', 'getPort', [-1, 65536, 1234]],
    ['timeout', 'setTimeout', 'getTimeout', [-1], 10],
    ['read_timeout', 'setReadTimeout', 'getReadTimeout', [-1, 20]],
    ['write_timeout', 'setWriteTimeout', 'getWriteTimeout', [-1, 30]],
    ['connect_timeout', null, 'getConnectTimeout', [-1, 40]],
    ['rpc_timeout', 'setRpcTimeout', 'getRpcTimeout', [-1, 50]],
    ['frame_max', null, 'getMaxFrameSize', [-1, PHP_INT_MAX + 1, 128]],
    ['channel_max', null, 'getMaxChannels', [-1, 257, 128]],
    ['heartbeat', null, 'getHeartbeatInterval', [-1, PHP_INT_MAX + 1, 250, 0]],
];

foreach ($parameters as $args) {
    list($prop, $setter, $getter, $values) = $args;
    foreach ($values as $value) {
        try {
            $con1 = new AMQPConnection([$prop => $value]);
            echo $getter . " after constructor: ";
            echo $con1->{$getter}();
            echo PHP_EOL;
        } catch (\Throwable $t) {
            echo get_class($t);
            echo ": ";
            echo $t->getMessage();
            echo PHP_EOL;
        }
        if ($setter === null) {
            continue;
        }
        $con2 = new AMQPConnection();
        try {
            $con2->{$setter}($value);
            echo $getter . " after setter: ";
            echo $con2->{$getter}();
            echo PHP_EOL;
        } catch (\Throwable $t) {
            echo get_class($t);
            echo ": ";
            echo $t->getMessage();
            echo PHP_EOL;
        }
    }
}

?>
==DONE==
--EXPECTF--
AMQP\Exceptions\ConnectionException: Parameter 'login' exceeds 1024 character limit.
AMQP\Exceptions\ConnectionException: Parameter 'login' exceeds 1024 character limit.
getLogin after constructor: user
getLogin after setter: user
AMQP\Exceptions\ConnectionException: Parameter 'password' exceeds 1024 character limit.
AMQP\Exceptions\ConnectionException: Parameter 'password' exceeds 1024 character limit.
getPassword after constructor: pass
getPassword after setter: pass
AMQP\Exceptions\ConnectionException: Parameter 'host' exceeds 512 character limit.
AMQP\Exceptions\ConnectionException: Parameter 'host' exceeds 512 character limit.
getHost after constructor: host
getHost after setter: host
AMQP\Exceptions\ConnectionException: Parameter 'vhost' exceeds 512 character limit.
AMQP\Exceptions\ConnectionException: Parameter 'vhost' exceeds 512 characters limit.
getVhost after constructor: vhost
getVhost after setter: vhost
AMQP\Exceptions\ConnectionException: Parameter 'port' must be a valid port number between 1 and 65535.
AMQP\Exceptions\ConnectionException: Parameter 'port' must be a valid port number between 1 and 65535.
AMQP\Exceptions\ConnectionException: Parameter 'port' must be a valid port number between 1 and 65535.
AMQP\Exceptions\ConnectionException: Parameter 'port' must be a valid port number between 1 and 65535.
getPort after constructor: 1234
getPort after setter: 1234

Deprecated: AMQPConnection::__construct(): Parameter 'timeout' is deprecated; use 'read_timeout' instead in %s on line %d
AMQP\Exceptions\ConnectionException: Parameter 'timeout' must be greater than or equal to zero.

Deprecated: AMQPConnection::setTimeout(): AMQPConnection::setTimeout($timeout) method is deprecated; use AMQPConnection::setReadTimeout($timeout) instead in %s on line %d
AMQP\Exceptions\ConnectionException: Parameter 'timeout' must be greater than or equal to zero.
AMQP\Exceptions\ConnectionException: Parameter 'read_timeout' must be greater than or equal to zero.
AMQP\Exceptions\ConnectionException: Parameter 'readTimeout' must be greater than or equal to zero.
getReadTimeout after constructor: 20
getReadTimeout after setter: 20
AMQP\Exceptions\ConnectionException: Parameter 'write_timeout' must be greater than or equal to zero.
AMQP\Exceptions\ConnectionException: Parameter 'writeTimeout' must be greater than or equal to zero.
getWriteTimeout after constructor: 30
getWriteTimeout after setter: 30
AMQP\Exceptions\ConnectionException: Parameter 'connect_timeout' must be greater than or equal to zero.
getConnectTimeout after constructor: 40
AMQP\Exceptions\ConnectionException: Parameter 'rpc_timeout' must be greater than or equal to zero.
AMQP\Exceptions\ConnectionException: Parameter 'rpcTimeout' must be greater than or equal to zero.
getRpcTimeout after constructor: 50
getRpcTimeout after setter: 50
AMQP\Exceptions\ConnectionException: Parameter 'frame_max' is out of range.%A
AMQP\Exceptions\ConnectionException: Parameter 'frame_max' is out of range.
getMaxFrameSize after constructor: 128
AMQP\Exceptions\ConnectionException: Parameter 'channel_max' is out of range.
AMQP\Exceptions\ConnectionException: Parameter 'channel_max' is out of range.
getMaxChannels after constructor: 128
AMQP\Exceptions\ConnectionException: Parameter 'heartbeat' is out of range.%A
AMQP\Exceptions\ConnectionException: Parameter 'heartbeat' is out of range.
getHeartbeatInterval after constructor: 250
getHeartbeatInterval after constructor: 0
==DONE==
