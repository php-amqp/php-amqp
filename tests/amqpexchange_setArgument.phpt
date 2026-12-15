--TEST--
AMQPExchange::setArgument() test
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$credentials = array();

$cnn = new AMQPConnection($credentials);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();

$ch = new AMQP\Channel($cnn);

$heartbeat   = 10;
$e_name_ae   = 'test.exchange.ae.' . bin2hex(random_bytes(32));
$e_name = 'test.exchange.' . bin2hex(random_bytes(32));

$ex_ae = new AMQP\Exchange($ch);
$ex_ae->setName($e_name_ae);
$ex_ae->setFlags(AMQP\Flags\AutoDelete::Flag);
$ex_ae->setType(AMQP\ExchangeType::Fanout);
$ex_ae->declareExchange();

var_dump($ex_ae);


$ex = new AMQP\Exchange($ch);
$ex->setName($e_name);
$ex->setFlags(AMQP\Flags\AutoDelete::Flag);
$ex->setType(AMQP\ExchangeType::Fanout);
// some real keys
$ex->setArgument("x-ha-policy", "all");
$ex->setArgument("alternate-exchange", $e_name_ae);
// some custom keys to test various cases
$ex->setArgument('x-empty-string', '');
$ex->setArgument('x-alternate-exchange-one-more-time', $e_name_ae);
$ex->setArgument('x-numeric-argument', $heartbeat * 10 * 1000);
$ex->setArgument('x-null-argument', null);
$ex->declareExchange();

var_dump($ex);
$ex->removeArgument('x-null-argument');
$ex->removeArgument('x-does-not-exist');
var_dump($ex);
?>
--EXPECTF--
object(AMQP\Exchange)#3 (9) {
  ["connection":"AMQP\Exchange":private]=>
  %a
  ["channel":"AMQP\Exchange":private]=>
  %a
  ["name":"AMQP\Exchange":private]=>
  string(%d) "test.exchange.ae.%s"
  ["type":"AMQP\Exchange":private]=>
  string(6) "fanout"
  ["passive":"AMQP\Exchange":private]=>
  bool(false)
  ["durable":"AMQP\Exchange":private]=>
  bool(false)
  ["autoDelete":"AMQP\Exchange":private]=>
  bool(true)
  ["internal":"AMQP\Exchange":private]=>
  bool(false)
  ["arguments":"AMQP\Exchange":private]=>
  array(0) {
  }
}
object(AMQP\Exchange)#6 (9) {
  ["connection":"AMQP\Exchange":private]=>
  %a
  ["channel":"AMQP\Exchange":private]=>
  %a
  ["name":"AMQP\Exchange":private]=>
  string(%d) "test.exchange.%s"
  ["type":"AMQP\Exchange":private]=>
  string(6) "fanout"
  ["passive":"AMQP\Exchange":private]=>
  bool(false)
  ["durable":"AMQP\Exchange":private]=>
  bool(false)
  ["autoDelete":"AMQP\Exchange":private]=>
  bool(true)
  ["internal":"AMQP\Exchange":private]=>
  bool(false)
  ["arguments":"AMQP\Exchange":private]=>
  array(6) {
    ["x-ha-policy"]=>
    string(3) "all"
    ["alternate-exchange"]=>
    string(%d) "test.exchange.ae.%s"
    ["x-empty-string"]=>
    string(0) ""
    ["x-alternate-exchange-one-more-time"]=>
    string(%d) "test.exchange.ae.%s"
    ["x-numeric-argument"]=>
    int(100000)
    ["x-null-argument"]=>
    NULL
  }
}
object(AMQP\Exchange)#6 (9) {
  ["connection":"AMQP\Exchange":private]=>
  %a
  ["channel":"AMQP\Exchange":private]=>
  %a
  ["name":"AMQP\Exchange":private]=>
  string(%d) "test.exchange.%s"
  ["type":"AMQP\Exchange":private]=>
  string(6) "fanout"
  ["passive":"AMQP\Exchange":private]=>
  bool(false)
  ["durable":"AMQP\Exchange":private]=>
  bool(false)
  ["autoDelete":"AMQP\Exchange":private]=>
  bool(true)
  ["internal":"AMQP\Exchange":private]=>
  bool(false)
  ["arguments":"AMQP\Exchange":private]=>
  array(5) {
    ["x-ha-policy"]=>
    string(3) "all"
    ["alternate-exchange"]=>
    string(%d) "test.exchange.ae.%s"
    ["x-empty-string"]=>
    string(0) ""
    ["x-alternate-exchange-one-more-time"]=>
    string(%d) "test.exchange.ae.%s"
    ["x-numeric-argument"]=>
    int(100000)
  }
}
