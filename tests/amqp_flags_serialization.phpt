--TEST--
Flag sets and complements restore enum cases without replacing or mutating shared objects
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\Flags\{AutoAck, Complement, Durable, Exclusive, ExchangeFlags, None, Passive, QueueFlags, QueueFlagSet};

$set = Exclusive::Flag | Durable::Flag;
$except = ~Exclusive::Flag;
var_dump($set->toArray() === [Durable::Flag, Exclusive::Flag]);
var_dump($set->__serialize() === ['flags' => $set->toArray()], $except->__serialize() === ['except' => [Exclusive::Flag]]);
[$copy, $remove] = unserialize(serialize([$set, $except]));
var_dump($copy !== $set, $remove !== $except, $copy instanceof QueueFlags, $copy instanceof ExchangeFlags);
var_dump($copy->has(Exclusive::Flag), ($copy & $remove) === Durable::Flag);
var_dump(($copy | None::Flag) === $set, ~~$remove === $except);
var_dump(unserialize(serialize(~None::Flag))->toArray());
$mixed = unserialize(serialize(~Durable::Flag & ~AutoAck::Flag));
var_dump($mixed->toArray() === [Durable::Flag, AutoAck::Flag], ($copy & $mixed) === Exclusive::Flag);

foreach ([$set, $copy, $except, $remove, ~None::Flag] as $object) {
    try {
        $object->__unserialize($object->__serialize());
        echo "Reinitialized\n";
    } catch (Error $e) {
        echo $e->getMessage(), PHP_EOL;
    }
}

// Use the given properties as the payload for a concrete flag class.
function restore(string $class, array $data): object {
    $payload = serialize((object) $data);
    return unserialize(sprintf('O:%d:"%s"', strlen($class), $class) . substr($payload, strlen('O:8:"stdClass"')));
}

foreach ([
    [],
    ['except' => [Durable::Flag]],
    ['flags' => 10],
    ['flags' => [1 => Durable::Flag, 2 => Exclusive::Flag]],
    ['flags' => $set->toArray(), 'extra' => 1],
    ['flags' => []],
    ['flags' => [Exclusive::Flag]],
    ['flags' => [Durable::Flag, Exclusive::Flag, Durable::Flag]],
    ['flags' => [Durable::Flag, Exclusive::Flag, None::Flag]],
    ['flags' => [Durable::Flag, AutoAck::Flag]],
    ['flags' => [Durable::Flag, Passive::Flag]],
    ['flags' => [$set, Exclusive::Flag]],
    ['flags' => [Durable::Flag, 8]],
    ['flags' => [Durable::Flag, AMQP\SaslMethod::Plain]],
] as $index => $data) {
    try {
        restore(QueueFlagSet::class, $data);
        echo "Accepted invalid set $index\n";
    } catch (ValueError $e) {
    }
}
foreach ([$set->__serialize(), ['except' => [$set]], ['except' => [None::Flag]]] as $index => $data) {
    try {
        restore(Complement::class, $data);
        echo "Accepted invalid complement $index\n";
    } catch (ValueError $e) {
    }
}
echo "done\n";
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
array(0) {
}
bool(true)
bool(true)
AMQP\Flags\QueueFlagSet is already initialized
AMQP\Flags\QueueFlagSet is already initialized
AMQP\Flags\Complement is already initialized
AMQP\Flags\Complement is already initialized
AMQP\Flags\Complement is already initialized
done
