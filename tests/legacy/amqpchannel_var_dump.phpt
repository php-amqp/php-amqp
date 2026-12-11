--TEST--
AMQPChannel var_dump
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQPChannel($cnn);

var_dump($ch);
$cnn->disconnect();
var_dump($ch);

?>
--EXPECTF--
object(AMQP\Channel)#2 (6) {
  ["connection":"AMQP\Channel":private]=>
  object(AMQPConnection)#1 (19) {
    ["login":"AMQPConnection":private]=>
    string(5) "guest"
    ["password":"AMQPConnection":private]=>
    string(5) "guest"
    ["host":"AMQPConnection":private]=>
    string(%d) "%s"
    ["vhost":"AMQPConnection":private]=>
    string(1) "/"
    ["port":"AMQPConnection":private]=>
    int(5672)
    ["readTimeout":"AMQPConnection":private]=>
    float(0)
    ["writeTimeout":"AMQPConnection":private]=>
    float(0)
    ["connectTimeout":"AMQPConnection":private]=>
    float(0)
    ["rpcTimeout":"AMQPConnection":private]=>
    float(0)
    ["frameMax":"AMQPConnection":private]=>
    int(131072)
    ["channelMax":"AMQPConnection":private]=>
    int(256)
    ["heartbeat":"AMQPConnection":private]=>
    int(0)
    ["cacert":"AMQPConnection":private]=>
    NULL
    ["key":"AMQPConnection":private]=>
    NULL
    ["cert":"AMQPConnection":private]=>
    NULL
    ["verify":"AMQPConnection":private]=>
    bool(true)
    ["defaultCa":"AMQPConnection":private]=>
    bool(false)
    ["saslMethod":"AMQPConnection":private]=>
    int(0)
    ["connectionName":"AMQPConnection":private]=>
    NULL
  }
  ["prefetchCount":"AMQP\Channel":private]=>
  int(3)
  ["prefetchSize":"AMQP\Channel":private]=>
  int(0)
  ["globalPrefetchCount":"AMQP\Channel":private]=>
  int(0)
  ["globalPrefetchSize":"AMQP\Channel":private]=>
  int(0)
  ["consumers":"AMQP\Channel":private]=>
  array(0) {
  }
}
object(AMQP\Channel)#2 (6) {
  ["connection":"AMQP\Channel":private]=>
  object(AMQPConnection)#1 (19) {
    ["login":"AMQPConnection":private]=>
    string(5) "guest"
    ["password":"AMQPConnection":private]=>
    string(5) "guest"
    ["host":"AMQPConnection":private]=>
    string(%d) "%s"
    ["vhost":"AMQPConnection":private]=>
    string(1) "/"
    ["port":"AMQPConnection":private]=>
    int(5672)
    ["readTimeout":"AMQPConnection":private]=>
    float(0)
    ["writeTimeout":"AMQPConnection":private]=>
    float(0)
    ["connectTimeout":"AMQPConnection":private]=>
    float(0)
    ["rpcTimeout":"AMQPConnection":private]=>
    float(0)
    ["frameMax":"AMQPConnection":private]=>
    int(131072)
    ["channelMax":"AMQPConnection":private]=>
    int(256)
    ["heartbeat":"AMQPConnection":private]=>
    int(0)
    ["cacert":"AMQPConnection":private]=>
    NULL
    ["key":"AMQPConnection":private]=>
    NULL
    ["cert":"AMQPConnection":private]=>
    NULL
    ["verify":"AMQPConnection":private]=>
    bool(true)
    ["defaultCa":"AMQPConnection":private]=>
    bool(false)
    ["saslMethod":"AMQPConnection":private]=>
    int(0)
    ["connectionName":"AMQPConnection":private]=>
    NULL
  }
  ["prefetchCount":"AMQP\Channel":private]=>
  int(3)
  ["prefetchSize":"AMQP\Channel":private]=>
  int(0)
  ["globalPrefetchCount":"AMQP\Channel":private]=>
  int(0)
  ["globalPrefetchSize":"AMQP\Channel":private]=>
  int(0)
  ["consumers":"AMQP\Channel":private]=>
  array(0) {
  }
}
