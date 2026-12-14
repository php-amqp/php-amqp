--TEST--
AMQPBasicProperties
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
require '_test_helpers.php.inc';

$props = new AMQPBasicProperties();
var_dump($props);
dump_methods($props);

echo PHP_EOL;

$props = new AMQPBasicProperties(
    "content_type",
    "content_encoding",
    array('test' => 'headers'),
    42,
    24,
    "correlation_id",
    "reply_to",
    "expiration",
    "message_id",
    99999,
    "type",
    "user_id",
    "app_id",
    "cluster_id"
);
var_dump($props);
dump_methods($props);


?>
--EXPECT--
object(AMQP\BasicProperties)#1 (14) {
  ["contentType":"AMQP\BasicProperties":private]=>
  NULL
  ["contentEncoding":"AMQP\BasicProperties":private]=>
  NULL
  ["headers":"AMQP\BasicProperties":private]=>
  array(0) {
  }
  ["deliveryMode":"AMQP\BasicProperties":private]=>
  int(1)
  ["priority":"AMQP\BasicProperties":private]=>
  int(0)
  ["correlationId":"AMQP\BasicProperties":private]=>
  NULL
  ["replyTo":"AMQP\BasicProperties":private]=>
  NULL
  ["expiration":"AMQP\BasicProperties":private]=>
  NULL
  ["messageId":"AMQP\BasicProperties":private]=>
  NULL
  ["timestamp":"AMQP\BasicProperties":private]=>
  NULL
  ["type":"AMQP\BasicProperties":private]=>
  NULL
  ["userId":"AMQP\BasicProperties":private]=>
  NULL
  ["appId":"AMQP\BasicProperties":private]=>
  NULL
  ["clusterId":"AMQP\BasicProperties":private]=>
  NULL
}
AMQP\BasicProperties
    getContentType():
        NULL
    getContentEncoding():
        NULL
    getHeaders():
        array(0) {
}
    getHeaderTable():
        object(AMQP\Values\HeaderTable)#2 (1) {
  ["fields":"AMQP\Values\HeaderTable":private]=>
  array(0) {
  }
}
    getDeliveryMode():
        int(1)
    getPriority():
        int(0)
    getCorrelationId():
        NULL
    getReplyTo():
        NULL
    getExpiration():
        NULL
    getMessageId():
        NULL
    getTimestamp():
        NULL
    getType():
        NULL
    getUserId():
        NULL
    getAppId():
        NULL
    getClusterId():
        NULL

object(AMQP\BasicProperties)#2 (14) {
  ["contentType":"AMQP\BasicProperties":private]=>
  string(12) "content_type"
  ["contentEncoding":"AMQP\BasicProperties":private]=>
  string(16) "content_encoding"
  ["headers":"AMQP\BasicProperties":private]=>
  array(1) {
    ["test"]=>
    string(7) "headers"
  }
  ["deliveryMode":"AMQP\BasicProperties":private]=>
  int(42)
  ["priority":"AMQP\BasicProperties":private]=>
  int(24)
  ["correlationId":"AMQP\BasicProperties":private]=>
  string(14) "correlation_id"
  ["replyTo":"AMQP\BasicProperties":private]=>
  string(8) "reply_to"
  ["expiration":"AMQP\BasicProperties":private]=>
  string(10) "expiration"
  ["messageId":"AMQP\BasicProperties":private]=>
  string(10) "message_id"
  ["timestamp":"AMQP\BasicProperties":private]=>
  int(99999)
  ["type":"AMQP\BasicProperties":private]=>
  string(4) "type"
  ["userId":"AMQP\BasicProperties":private]=>
  string(7) "user_id"
  ["appId":"AMQP\BasicProperties":private]=>
  string(6) "app_id"
  ["clusterId":"AMQP\BasicProperties":private]=>
  string(10) "cluster_id"
}
AMQP\BasicProperties
    getContentType():
        string(12) "content_type"
    getContentEncoding():
        string(16) "content_encoding"
    getHeaders():
        array(1) {
  ["test"]=>
  string(7) "headers"
}
    getHeaderTable():
        object(AMQP\Values\HeaderTable)#3 (1) {
  ["fields":"AMQP\Values\HeaderTable":private]=>
  array(1) {
    ["test"]=>
    object(AMQP\Values\LongString)#1 (1) {
      ["value":"AMQP\Values\LongString":private]=>
      string(7) "headers"
    }
  }
}
    getDeliveryMode():
        int(42)
    getPriority():
        int(24)
    getCorrelationId():
        string(14) "correlation_id"
    getReplyTo():
        string(8) "reply_to"
    getExpiration():
        string(10) "expiration"
    getMessageId():
        string(10) "message_id"
    getTimestamp():
        int(99999)
    getType():
        string(4) "type"
    getUserId():
        string(7) "user_id"
    getAppId():
        string(6) "app_id"
    getClusterId():
        string(10) "cluster_id"
