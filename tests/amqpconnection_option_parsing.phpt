--TEST--
TLS, SASL and timeout configuration reject ambiguous or unrepresentable values
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
foreach (['true', 'OFF', 'Yes', '0', true, false] as $v) {
    var_dump((new AMQPConnection(['verify' => $v]))->getVerify());
}
foreach (['on', 'off', 'Yes', '0'] as $v) {
    ini_set('amqp.verify', $v);
    var_dump((new AMQPConnection())->getVerify(), AMQP\ConnectionInfo::create([])->tlsVerification);
}
var_dump(ini_set('amqp.verify', 'maybe'), ini_set('amqp.sasl_method', '7'));
foreach ([['verify'=>'maybe'], ['sasl_method'=>7], ['sasl_method'=>'plain?'], ['read_timeout'=>INF]] as $option) {
    try { new AMQPConnection($option); } catch (AMQP\Exceptions\ConnectionException $e) { echo "rejected\n"; }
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
bool(true)
bool(false)
bool(false)
bool(true)
bool(true)
bool(false)
bool(false)
bool(false)
bool(false)
rejected
rejected
rejected
rejected
