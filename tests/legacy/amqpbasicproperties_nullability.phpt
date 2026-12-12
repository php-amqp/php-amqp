--TEST--
AMQPBasicProperties - explicit nullability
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

$props = new AMQPBasicProperties(
    null,
    null,
    array('test' => 'headers'),
    42,
    24,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null,
    null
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
  array(1) {
    ["test"]=>
    string(7) "headers"
  }
  ["deliveryMode":"AMQP\BasicProperties":private]=>
  int(42)
  ["priority":"AMQP\BasicProperties":private]=>
  int(24)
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
        array(1) {
  ["test"]=>
  string(7) "headers"
}
    getHeaderTable():
        object(AMQP\Values\HeaderTable)#3 (1) {
  ["fields":"AMQP\Values\HeaderTable":private]=>
  array(1) {
    ["test"]=>
    object(AMQP\Values\LongString)#2 (1) {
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
