--TEST--
AMQPExchange::publish() - attributes that can not be converted to strings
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
$ex = new AMQPExchange($ch);

$attributes = ['content_type', 'content_encoding', 'message_id', 'user_id', 'app_id', 'type', 'expiration', 'reply_to', 'correlation_id', 'headers'];
foreach ($attributes as $attribute) {
    try {
        $ex->publish('message', 'routing.key', AMQP_NOPARAM, [$attribute => new stdClass()]);
        echo $attribute, ': published', PHP_EOL;
    } catch (Throwable $e) {
        echo $attribute, ': ', get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}
var_dump($ch->isConnected());
?>
--EXPECT--
content_type: Error: Object of class stdClass could not be converted to string
content_encoding: Error: Object of class stdClass could not be converted to string
message_id: Error: Object of class stdClass could not be converted to string
user_id: Error: Object of class stdClass could not be converted to string
app_id: Error: Object of class stdClass could not be converted to string
type: Error: Object of class stdClass could not be converted to string
expiration: Error: Object of class stdClass could not be converted to string
reply_to: Error: Object of class stdClass could not be converted to string
correlation_id: Error: Object of class stdClass could not be converted to string
headers: published
bool(true)
