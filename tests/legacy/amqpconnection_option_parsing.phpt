--TEST--
TLS, SASL and timeout configuration reject ambiguous or unrepresentable values
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
foreach (['true', 'OFF', 'Yes', '0', true, false] as $v) {
    var_dump((new AMQPConnection(['verify' => $v]))->getVerify());
}
ini_set('amqp.verify', 'on');
var_dump((new AMQPConnection())->getVerify());
var_dump(ini_set('amqp.verify', 'maybe'), ini_set('amqp.sasl_method', '7'));
foreach ([['verify'=>'maybe'], ['sasl_method'=>7], ['sasl_method'=>'plain?'], ['read_timeout'=>INF]] as $option) {
    try { new AMQPConnection($option); } catch (AMQPConnectionException $e) { echo "rejected\n"; }
}
?>
--EXPECT--
bool(true)
bool(false)
bool(true)
bool(false)
bool(true)
bool(false)
bool(true)
bool(false)
bool(false)
rejected
rejected
rejected
rejected
