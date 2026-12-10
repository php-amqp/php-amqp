--TEST--
AMQP\BasicProperties delivery mode accepts enum cases and coerces scalars like an int parameter
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
var_dump((new AMQP\BasicProperties(deliveryMode: AMQP\DeliveryMode::Persistent))->getDeliveryMode());
var_dump((new AMQP\BasicProperties(deliveryMode: 1))->getDeliveryMode());
var_dump((new AMQP\BasicProperties(deliveryMode: "2"))->getDeliveryMode());
var_dump((new AMQP\BasicProperties(deliveryMode: true))->getDeliveryMode());

foreach (["persistent", [], new stdClass()] as $invalid) {
    try {
        new AMQP\BasicProperties(deliveryMode: $invalid);
    } catch (TypeError $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}

eval('declare(strict_types=1); try { new AMQP\BasicProperties(deliveryMode: "2"); } catch (TypeError $e) { echo $e->getMessage(), PHP_EOL; }');
?>
--EXPECT--
int(2)
int(1)
int(2)
int(1)
AMQP\BasicProperties::__construct(): Argument #4 ($deliveryMode) must be of type AMQP\DeliveryMode|int, string given
AMQP\BasicProperties::__construct(): Argument #4 ($deliveryMode) must be of type AMQP\DeliveryMode|int, array given
AMQP\BasicProperties::__construct(): Argument #4 ($deliveryMode) must be of type AMQP\DeliveryMode|int, stdClass given
AMQP\BasicProperties::__construct(): Argument #4 ($deliveryMode) must be of type AMQP\DeliveryMode|int, string given
