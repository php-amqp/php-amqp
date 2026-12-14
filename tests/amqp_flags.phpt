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

echo "--- every subset of flags implements exactly the interfaces all of its flags accept\n";
$interfaces = array_values(array_filter(get_declared_interfaces(), fn ($c) => is_subclass_of($c, Flag::class)));
$enums = array_values(array_filter(get_declared_classes(), fn ($c) => enum_exists($c) && is_subclass_of($c, Flag::class) && $c !== None::class));
$sets = array_values(array_filter(get_declared_classes(), fn ($c) => !enum_exists($c) && is_subclass_of($c, Flag::class)));
echo count($enums), " flags, ", count($interfaces), " interfaces, ", count($sets), " flag set classes\n";
$interfacesOf = function (string|object $class) use ($interfaces): array {
    $implemented = array_values(array_intersect(class_implements($class), $interfaces));
    sort($implemented);
    return $implemented;
};
$setByInterfaces = [];
foreach ($sets as $set) {
    $setByInterfaces[implode(', ', $interfacesOf($set))][] = $set;
}
$combine = function (array $flags): Flag {
    $combined = None::Flag;
    foreach ($flags as $flag) {
        $combined = $combined | $flag;
    }
    return $combined;
};
$combineRight = function (array $flags) use (&$combineRight): Flag {
    return $flags ? $flags[0] | $combineRight(array_slice($flags, 1)) : None::Flag;
};
$mismatch = function (array $flags, string $problem, array $expected = [], array $actual = []) {
    echo "mismatch: ", implode(' | ', array_map(fn ($f) => $f::class, $flags)) ?: 'no flags', ": $problem";
    if ($expected || $actual) {
        echo ", expected [", implode(', ', $expected), "], got [", implode(', ', $actual), "]";
    }
    echo PHP_EOL;
};
$valid = $invalid = $mismatches = 0;
for ($subset = 0; $subset < 1 << count($enums); $subset++) {
    $flags = [];
    $expected = $interfaces;
    foreach ($enums as $i => $enum) {
        if ($subset & 1 << $i) {
            $flags[] = $enum::Flag;
            $expected = array_intersect($expected, $interfacesOf($enum));
        }
    }
    $expected = array_values($expected);
    sort($expected);

    if ($expected === []) {
        $invalid++;
        foreach ([$flags, array_reverse($flags)] as $order) {
            try {
                $combine($order);
                $mismatch($order, 'no TypeError');
                $mismatches++;
            } catch (TypeError $e) {
            }
        }
        continue;
    }

    $valid++;
    try {
        $combined = $combine($flags);
    } catch (TypeError $e) {
        $mismatch($flags, 'TypeError: ' . $e->getMessage(), $expected);
        $mismatches++;
        continue;
    }
    $restored = unserialize(serialize($combined));
    if ($restored::class !== $combined::class || $restored->toArray() !== $flags || ($restored | None::Flag) !== $combined) {
        $mismatch($flags, 'serialization');
        $mismatches++;
    }
    $actual = $interfacesOf($combined);
    if ($actual !== $expected) {
        $mismatch($flags, 'interfaces', $expected, $actual);
        $mismatches++;
    }
    if (count($flags) === 0 && $combined !== None::Flag) {
        $mismatch($flags, 'not ' . None::class . '::Flag');
        $mismatches++;
    }
    if (count($flags) === 1 && $combined !== $flags[0]) {
        $mismatch($flags, 'not the flag itself');
        $mismatches++;
    }
    if (count($flags) > 1 && ($setByInterfaces[implode(', ', $expected)] ?? []) !== [$combined::class]) {
        $mismatch($flags, 'class', $setByInterfaces[implode(', ', $expected)] ?? [], [$combined::class]);
        $mismatches++;
    }
    foreach ($enums as $enum) {
        if ($combined->has($enum::Flag) !== in_array($enum::Flag, $flags, true)) {
            $mismatch($flags, 'has(' . $enum . '::Flag)');
            $mismatches++;
        }
    }
    $rotated = $flags ? [...array_slice($flags, 1), $flags[0]] : [];
    foreach ([array_reverse($flags), $rotated] as $order) {
        if ($combine($order) !== $combined || $combineRight($order) !== $combined) {
            $mismatch($order, 'not identical to ' . implode(' | ', array_map(fn ($f) => $f::class, $flags)));
            $mismatches++;
        }
    }
}
echo 1 << count($enums), " subsets, $valid valid, $invalid without a common method, $mismatches mismatches\n";
var_dump(class_implements(None::Flag) == array_combine(array_merge($interfaces, [Flag::class, UnitEnum::class]), array_merge($interfaces, [Flag::class, UnitEnum::class])));

try {
    eval('enum Custom implements AMQP\Flags\QueueFlags { case A; public function toArray(): array { return []; } public function has(AMQP\Flags\Flag $flag): bool { return true; } }');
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
clone set: Error: Trying to clone an uncloneable object of class AMQP\Flags\QueueFlagSet
new set: Error: Call to private AMQP\Flags\QueueFlagSet::__construct() from global scope
dynamic property on set: Error: Cannot create dynamic property AMQP\Flags\QueueFlagSet::$metadata
dynamic property on complement: Error: Cannot create dynamic property AMQP\Flags\Complement::$metadata
bool(false)
bool(false)
bool(true)
--- every subset of flags implements exactly the interfaces all of its flags accept
14 flags, 10 interfaces, 6 flag set classes
16384 subsets, 46 valid, 16338 without a common method, 0 mismatches
bool(true)

Fatal error: Enum Custom cannot implement interface AMQP\Flags\Flag, use the flags in the AMQP\Flags namespace instead in %s on line %d
