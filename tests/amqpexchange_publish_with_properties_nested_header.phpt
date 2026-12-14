--TEST--
AMQPExchange publish with properties - nested header values
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$cnn = new AMQPConnection();
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

$ex = new AMQP\Exchange($ch);
$ex->setName("exchange-" . bin2hex(random_bytes(32)));
$ex->setType(AMQP\ExchangeType::Fanout);
$ex->declareExchange();

$q = new AMQP\Queue($ch);
$q->setName('queue-' . bin2hex(random_bytes(32)));
$q->declareQueue();
$q->bind($ex->getName());

$headers = array(
    'nested' => array(
        'string'     => 'passed',
        999          => 'numeric works',
        'sub-nested' => array(
            'should' => 'works',
            42       => 'too'
        ),
    ),
);

$ex->publish('message', 'routing.key', AMQP\Flags\None::Flag, array('headers' => $headers));

$message = $q->get(AMQP\Flags\AutoAck::Flag);
var_dump($message->getHeaders());
var_dump($headers);
echo $message->getHeaders() === $headers ? 'same' : 'differs';
echo PHP_EOL, PHP_EOL;


$originalHeaders = array(
    'x-death' => array(
        array (
            'count' => 1,
            'reason' => 'rejected',
            'queue' => 'my_queue',
            'time' => 1410527691,
            'exchange' => 'my_exchange',
            'routing-keys' => array ('my_routing_key')
        )
    )
);

$ex->publish('message', 'routing.key', AMQP\Flags\None::Flag, array('headers' => $originalHeaders));

$message = $q->get(AMQP\Flags\AutoAck::Flag);
$messageHeaders = $message->getHeaders();
ksort($messageHeaders);
var_dump($originalHeaders);
var_dump($messageHeaders);
echo $messageHeaders['x-death'][0]['time']->getTimestamp() === (string) $originalHeaders['x-death'][0]['time'] ? "timestamp matches\n" : "timestamp differs\n";
unset($messageHeaders['x-death'][0]['time'], $originalHeaders['x-death'][0]['time']);
echo $messageHeaders === $originalHeaders ? "headers (except timestamp) identical\n" : "headers (except timestamp) also differ\n";
echo PHP_EOL, PHP_EOL;

?>
--EXPECT--
array(1) {
  ["nested"]=>
  array(3) {
    ["string"]=>
    string(6) "passed"
    [999]=>
    string(13) "numeric works"
    ["sub-nested"]=>
    array(2) {
      ["should"]=>
      string(5) "works"
      [42]=>
      string(3) "too"
    }
  }
}
array(1) {
  ["nested"]=>
  array(3) {
    ["string"]=>
    string(6) "passed"
    [999]=>
    string(13) "numeric works"
    ["sub-nested"]=>
    array(2) {
      ["should"]=>
      string(5) "works"
      [42]=>
      string(3) "too"
    }
  }
}
same

array(1) {
  ["x-death"]=>
  array(1) {
    [0]=>
    array(6) {
      ["count"]=>
      int(1)
      ["reason"]=>
      string(8) "rejected"
      ["queue"]=>
      string(8) "my_queue"
      ["time"]=>
      int(1410527691)
      ["exchange"]=>
      string(11) "my_exchange"
      ["routing-keys"]=>
      array(1) {
        [0]=>
        string(14) "my_routing_key"
      }
    }
  }
}
array(1) {
  ["x-death"]=>
  array(1) {
    [0]=>
    array(6) {
      ["count"]=>
      int(1)
      ["reason"]=>
      string(8) "rejected"
      ["queue"]=>
      string(8) "my_queue"
      ["time"]=>
      object(AMQP\Values\Timestamp)#10 (1) {
        ["timestamp":"AMQP\Values\Timestamp":private]=>
        string(10) "1410527691"
      }
      ["exchange"]=>
      string(11) "my_exchange"
      ["routing-keys"]=>
      array(1) {
        [0]=>
        string(14) "my_routing_key"
      }
    }
  }
}
timestamp matches
headers (except timestamp) identical
