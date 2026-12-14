--TEST--
AMQP\Values\Timestamp header keeps its exact 64-bit value when forwarded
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

$q = new AMQP\Queue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();

$ex = new AMQP\Exchange($ch);

$values = [
    '0',
    '9007199254740992',
    '9007199254740993',
    '9223372036854775807',
    '9223372036854775808',
    '18446744073709551614',
    '18446744073709551615',
];

$headers = [];
foreach ($values as $i => $value) {
    $headers['t' . $i] = new AMQP\Values\Timestamp($value);
}
$headers['int'] = new AMQP\Values\Timestamp(PHP_INT_MAX);
$headers['nested'] = ['list' => [new AMQP\Values\Timestamp('9007199254740993')]];

$ex->publish('message', $q->getName(), AMQP\Flags\None::Flag, ['headers' => $headers]);
usleep(100000);
$received = $q->get(AMQP\Flags\AutoAck::Flag)->getHeaders();

/* Forward the decoded headers unchanged */
$ex->publish('message', $q->getName(), AMQP\Flags\None::Flag, ['headers' => $received]);
usleep(100000);
$forwarded = $q->get(AMQP\Flags\AutoAck::Flag)->getHeaders();

foreach ($values as $i => $value) {
    $timestamp = $forwarded['t' . $i];
    echo $value, ' ', $timestamp->getTimestamp(), ' ', (string) $timestamp, ' ', $timestamp->getTimestamp() === $value ? 'same' : 'differs', "\n";
}
var_dump($forwarded['int']->getTimestamp() === (string) PHP_INT_MAX);
var_dump($forwarded['nested']['list'][0]->getTimestamp());
var_dump($forwarded == $headers);
?>
==DONE==
--EXPECT--
0 0 0 same
9007199254740992 9007199254740992 9007199254740992 same
9007199254740993 9007199254740993 9007199254740993 same
9223372036854775807 9223372036854775807 9223372036854775807 same
9223372036854775808 9223372036854775808 9223372036854775808 same
18446744073709551614 18446744073709551614 18446744073709551614 same
18446744073709551615 18446744073709551615 18446744073709551615 same
bool(true)
string(16) "9007199254740993"
bool(true)
==DONE==
