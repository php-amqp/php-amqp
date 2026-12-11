--TEST--
AMQP\Flags: single case enums combined with |, &, ^ and ~
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
use AMQP\Flags\{AutoAck, Durable, Exclusive, Flag, Multiple, None, Passive, QueueFlags, ExchangeFlags, Requeue};

$flags = Durable::Flag | Exclusive::Flag;
var_dump($flags);
var_dump($flags instanceof QueueFlags, $flags instanceof ExchangeFlags);
echo "identical regardless of order: ", var_export($flags === (Exclusive::Flag | Durable::Flag), true), PHP_EOL;
echo get_class(Durable::Flag | Passive::Flag), PHP_EOL;
echo get_class(Requeue::Flag | Multiple::Flag), PHP_EOL;

echo "--- &\n";
var_dump(($flags & Durable::Flag) === Durable::Flag);
var_dump(($flags & Passive::Flag) === None::Flag, (bool) ($flags & Passive::Flag), (bool) ($flags & Durable::Flag));
var_dump(Durable::Flag & Durable::Flag);

echo "--- ^\n";
var_dump($flags ^ Durable::Flag, Durable::Flag ^ Durable::Flag);

echo "--- ~\n";
var_dump(~Durable::Flag);
var_dump($flags & ~Durable::Flag, ~~Durable::Flag === Durable::Flag);
var_dump((~Durable::Flag & ~Exclusive::Flag) === ~(Durable::Flag | Exclusive::Flag));
$copy = $flags;
$copy &= ~Exclusive::Flag;
var_dump($copy);
$copy |= Passive::Flag;
var_dump($copy === (Durable::Flag | Passive::Flag));

echo "--- has()\n";
var_dump($flags->has(Durable::Flag), $flags->has(Passive::Flag), $flags->has(None::Flag), Durable::Flag->has($flags));

echo "--- errors\n";
$errors = [
    'no common method' => fn () => Durable::Flag | AutoAck::Flag,
    'no common method ^' => fn () => Durable::Flag ^ AutoAck::Flag,
    'int operand' => fn () => Durable::Flag | 4,
    'complement with |' => fn () => ~Durable::Flag | Exclusive::Flag,
    'complement with ^' => fn () => Exclusive::Flag ^ ~Durable::Flag,
    'inverted complement without common method' => fn () => ~(~Durable::Flag & ~AutoAck::Flag),
    'arithmetic' => fn () => Durable::Flag + Exclusive::Flag,
    'shift' => fn () => Durable::Flag << 1,
    'has(complement)' => fn () => $flags->has(~Durable::Flag),
    'cast to int' => fn () => (int) Durable::Flag,
    'serialize set' => fn () => serialize($flags),
    'clone set' => fn () => clone $flags,
    'new set' => fn () => new AMQP\Flags\QueueFlagSet(),
    'dynamic property on set' => function () use ($flags) { $flags->metadata = 'leaked'; },
    'dynamic property on complement' => function () { $complement = ~Durable::Flag; $complement->metadata = 'leaked'; },
];
foreach ($errors as $case => $callback) {
    try {
        var_dump($callback());
    } catch (Throwable $e) {
        echo $case, ': ', get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}
var_dump(property_exists(Exclusive::Flag | Durable::Flag, 'metadata'), property_exists(~Durable::Flag, 'metadata'));
$unchanged = $flags;
try {
    $unchanged |= AutoAck::Flag;
} catch (TypeError $e) {
}
var_dump($unchanged === $flags);

echo "--- every pair of flags implements exactly the interfaces both accept\n";
$interfaces = array_values(array_filter(get_declared_interfaces(), fn ($c) => is_subclass_of($c, Flag::class)));
$enums = array_values(array_filter(get_declared_classes(), fn ($c) => enum_exists($c) && is_subclass_of($c, Flag::class) && $c !== None::class));
echo count($enums), " flags, ", count($interfaces), " interfaces\n";
$mismatches = 0;
foreach ($enums as $a) {
    foreach ($enums as $b) {
        $expected = array_values(array_intersect(class_implements($a), class_implements($b), $interfaces));
        try {
            $combined = $a::Flag | $b::Flag;
            $actual = array_values(array_intersect(class_implements($combined), $interfaces));
        } catch (TypeError $e) {
            $actual = [];
        }
        sort($expected);
        sort($actual);
        if ($expected !== $actual) {
            echo "mismatch: $a | $b\n";
            $mismatches++;
        }
    }
}
echo $mismatches, " mismatches\n";
var_dump(class_implements(None::Flag) == array_combine(array_merge($interfaces, [Flag::class, UnitEnum::class]), array_merge($interfaces, [Flag::class, UnitEnum::class])));

try {
    eval('enum Custom implements AMQP\Flags\QueueFlags { case A; public function has(AMQP\Flags\Flag $flag): bool { return true; } }');
} catch (Throwable $e) {
}
?>
--EXPECTF--
object(AMQP\Flags\QueueFlagSet)#%d (1) {
  ["flags"]=>
  array(2) {
    [0]=>
    enum(AMQP\Flags\Durable::Flag)
    [1]=>
    enum(AMQP\Flags\Exclusive::Flag)
  }
}
bool(true)
bool(false)
identical regardless of order: true
AMQP\Flags\QueueAndExchangeFlagSet
AMQP\Flags\NackFlagSet
--- &
bool(true)
bool(true)
bool(false)
bool(true)
enum(AMQP\Flags\Durable::Flag)
--- ^
enum(AMQP\Flags\Exclusive::Flag)
enum(AMQP\Flags\None::Flag)
--- ~
object(AMQP\Flags\Complement)#%d (1) {
  ["except"]=>
  array(1) {
    [0]=>
    enum(AMQP\Flags\Durable::Flag)
  }
}
enum(AMQP\Flags\Exclusive::Flag)
bool(true)
bool(true)
enum(AMQP\Flags\Durable::Flag)
bool(true)
--- has()
bool(true)
bool(false)
bool(true)
bool(false)
--- errors
no common method: TypeError: Cannot combine AMQP\Flags\Durable | AMQP\Flags\AutoAck, the flags are not accepted by a common method
no common method ^: TypeError: Cannot combine AMQP\Flags\Durable | AMQP\Flags\AutoAck, the flags are not accepted by a common method
int operand: TypeError: Unsupported operand types: AMQP\Flags\Durable | int
complement with |: TypeError: AMQP\Flags\Complement can only be combined with &, e.g. $flags & ~AMQP\Flags\Durable
complement with ^: TypeError: AMQP\Flags\Complement can only be combined with &, e.g. $flags & ~AMQP\Flags\Durable
inverted complement without common method: TypeError: Cannot combine AMQP\Flags\Durable | AMQP\Flags\AutoAck, the flags are not accepted by a common method
arithmetic: TypeError: Unsupported operand types: AMQP\Flags\Durable + AMQP\Flags\Exclusive
shift: TypeError: Unsupported operand types: AMQP\Flags\Durable << int
has(complement): TypeError: AMQP\Flags\QueueFlagSet::has(): Argument #1 ($flag) must be of type AMQP\Flags\Flag, AMQP\Flags\Complement given

Warning: Object of class AMQP\Flags\Durable could not be converted to int in %s on line %d
int(1)
serialize set: Exception: Serialization of 'AMQP\Flags\QueueFlagSet' is not allowed
clone set: Error: Trying to clone an uncloneable object of class AMQP\Flags\QueueFlagSet
new set: Error: Call to private AMQP\Flags\QueueFlagSet::__construct() from global scope
dynamic property on set: Error: Cannot create dynamic property AMQP\Flags\QueueFlagSet::$metadata
dynamic property on complement: Error: Cannot create dynamic property AMQP\Flags\Complement::$metadata
bool(false)
bool(false)
bool(true)
--- every pair of flags implements exactly the interfaces both accept
14 flags, 10 interfaces
0 mismatches
bool(true)

Fatal error: Enum Custom cannot implement interface AMQP\Flags\Flag, use the flags in the AMQP\Flags namespace instead in %s on line %d
