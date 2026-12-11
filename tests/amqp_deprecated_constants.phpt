--TEST--
Global AMQP_* constants replaced by enums and flags are deprecated but keep their values
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
$replacements = [
    'AMQP_NOPARAM' => 0,
    'AMQP_JUST_CONSUME' => 1,
    'AMQP_DURABLE' => 2,
    'AMQP_PASSIVE' => 4,
    'AMQP_EXCLUSIVE' => 8,
    'AMQP_AUTODELETE' => 16,
    'AMQP_INTERNAL' => 32,
    'AMQP_NOLOCAL' => 64,
    'AMQP_AUTOACK' => 128,
    'AMQP_IFEMPTY' => 256,
    'AMQP_IFUNUSED' => 512,
    'AMQP_MANDATORY' => 1024,
    'AMQP_IMMEDIATE' => 2048,
    'AMQP_MULTIPLE' => 4096,
    'AMQP_NOWAIT' => 8192,
    'AMQP_REQUEUE' => 16384,
    'AMQP_NB_CONSUME' => 32768,
    'AMQP_EX_TYPE_DIRECT' => AMQP\ExchangeType::Direct->value,
    'AMQP_EX_TYPE_FANOUT' => AMQP\ExchangeType::Fanout->value,
    'AMQP_EX_TYPE_TOPIC' => AMQP\ExchangeType::Topic->value,
    'AMQP_EX_TYPE_HEADERS' => AMQP\ExchangeType::Headers->value,
    'AMQP_SASL_METHOD_PLAIN' => AMQP\SaslMethod::Plain->value,
    'AMQP_SASL_METHOD_EXTERNAL' => AMQP\SaslMethod::External->value,
    'AMQP_DELIVERY_MODE_TRANSIENT' => AMQP\DeliveryMode::Transient->value,
    'AMQP_DELIVERY_MODE_PERSISTENT' => AMQP\DeliveryMode::Persistent->value,
];

$deprecations = [];
set_error_handler(function (int $errno, string $message) use (&$deprecations) {
    $deprecations[] = $message;
    return true;
}, E_DEPRECATED);

foreach ($replacements as $name => $value) {
    if (constant($name) !== $value) {
        echo 'Mismatch for ', $name, PHP_EOL;
    }
}
echo count($deprecations), ' deprecations for ', count($replacements), ' constants', PHP_EOL;

$deprecations = [];
var_dump(AMQP_DURABLE);
var_dump(AMQP_EXTENSION_VERSION_MAJOR >= 3, PHP_AMQP_MAX_CHANNELS, AMQP_OS_SOCKET_TIMEOUT_ERRNO > 0);
var_dump($deprecations);
?>
--EXPECT--
25 deprecations for 25 constants
int(2)
bool(true)
int(256)
bool(true)
array(1) {
  [0]=>
  string(35) "Constant AMQP_DURABLE is deprecated"
}
