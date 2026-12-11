--TEST--
AMQPConnection constructor - explicit empty or null TLS parameters override INI defaults
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
amqp.cacert=/ini/cacert.pem
amqp.cert=/ini/cert.pem
amqp.key=/ini/key.pem
--FILE--
<?php
$c = new AMQPConnection();
var_dump($c->getCACert(), $c->getCert(), $c->getKey());

$c = new AMQPConnection(['cacert' => '', 'cert' => '', 'key' => '']);
var_dump($c->getCACert(), $c->getCert(), $c->getKey());

$c = new AMQPConnection(['cacert' => null, 'cert' => null, 'key' => null]);
var_dump($c->getCACert(), $c->getCert(), $c->getKey());

$c = new AMQPConnection(['cacert' => '/arg/cacert.pem']);
var_dump($c->getCACert());

$cert = 123;
$c = new AMQPConnection(['cert' => &$cert]);
var_dump($c->getCert(), $cert);
?>
--EXPECT--
string(15) "/ini/cacert.pem"
string(13) "/ini/cert.pem"
string(12) "/ini/key.pem"
string(0) ""
string(0) ""
string(0) ""
NULL
NULL
NULL
string(15) "/arg/cacert.pem"
string(3) "123"
int(123)
