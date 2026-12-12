--TEST--
AMQP\Values\Timestamp holds the exact value from int, float and string
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\Values\Timestamp;

foreach ([0, 2147483647, 0.0, 1.9, 9007199254740993.0, Timestamp::MAX, '0', '007', '9007199254740993', '18446744073709551615'] as $value) {
    var_dump((new Timestamp($value))->getTimestamp());
}

foreach ([-1, -0.5, NAN, INF, '', '-1', '+1', ' 1', '1.5', '1e3', '0x10', '18446744073709551616', '99999999999999999999'] as $value) {
    try {
        new Timestamp($value);
        echo "no exception\n";
    } catch (AMQP\Exceptions\ValueException $e) {
        echo $e->getMessage(), "\n";
    }
}

var_dump((new Timestamp(PHP_INT_MAX))->getTimestamp() === (string) PHP_INT_MAX);

try {
    new Timestamp([]);
} catch (TypeError $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}

$timestamp = new Timestamp('18446744073709551615');
var_dump(unserialize(serialize($timestamp)) == $timestamp);
var_dump(unserialize(serialize($timestamp))->getTimestamp());

/* 2.x serializes the timestamp as float under the deprecated class name */
var_dump(unserialize('O:13:"AMQPTimestamp":1:{s:24:"' . "\0" . 'AMQPTimestamp' . "\0" . 'timestamp";d:1488578462;}')->getTimestamp());
var_dump(unserialize('O:13:"AMQPTimestamp":1:{s:24:"' . "\0" . 'AMQPTimestamp' . "\0" . 'timestamp";d:1.8446744073709552E+19;}')->getTimestamp());

try {
    unserialize('O:21:"AMQP\Values\Timestamp":1:{s:9:"timestamp";s:3:"abc";}');
} catch (AMQP\Exceptions\ValueException $e) {
    echo $e->getMessage(), "\n";
}

try {
    unserialize('O:21:"AMQP\Values\Timestamp":1:{s:9:"timestamp";a:0:{}}');
} catch (TypeError $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
?>
==DONE==
--EXPECT--
string(1) "0"
string(10) "2147483647"
string(1) "0"
string(1) "1"
string(16) "9007199254740992"
string(20) "18446744073709551615"
string(1) "0"
string(1) "7"
string(16) "9007199254740993"
string(20) "18446744073709551615"
The timestamp parameter must be greater than 0.
The timestamp parameter must be greater than 0.
The timestamp parameter must be a number.
The timestamp parameter must be less than 18446744073709551616.
The timestamp parameter must be a string of decimal digits.
The timestamp parameter must be a string of decimal digits.
The timestamp parameter must be a string of decimal digits.
The timestamp parameter must be a string of decimal digits.
The timestamp parameter must be a string of decimal digits.
The timestamp parameter must be a string of decimal digits.
The timestamp parameter must be a string of decimal digits.
The timestamp parameter must be less than 18446744073709551616.
The timestamp parameter must be less than 18446744073709551616.
bool(true)
TypeError: AMQP\Values\Timestamp::__construct(): Argument #1 ($timestamp) must be of type string|int|float, array given
bool(true)
string(20) "18446744073709551615"
string(10) "1488578462"
string(20) "18446744073709551615"
The timestamp parameter must be a string of decimal digits.
TypeError: Cannot assign array to property AMQP\Values\Timestamp::$timestamp of type string
==DONE==
