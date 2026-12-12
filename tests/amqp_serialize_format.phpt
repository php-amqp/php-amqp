--TEST--
Value objects serialize their properties under plain names and call __wakeup() of subclasses after unserializing
--SKIPIF--
<?php if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded"; ?>
--FILE--
<?php
function show(callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage(), PHP_EOL;
    }
}

// The format does not depend on class or property mangling
echo str_replace("\0", '\0', serialize(new AMQP\Values\Decimal(2, 12345))), PHP_EOL;
echo str_replace("\0", '\0', serialize(new AMQP\Values\Timestamp(1700000000))), PHP_EOL;
echo str_replace("\0", '\0', serialize(new AMQP\BasicProperties(contentType: 'text/plain'))), PHP_EOL;

readonly class Message extends AMQP\Envelope
{
    public function __construct(
        private string $privateId,
        protected int $protectedCount,
        public ?Message $nested = null,
    ) {
        parent::__construct();
    }

    public function __wakeup(): void
    {
        echo 'wakeup ', $this->privateId, ': ', $this->protectedCount, ', nested ',
            $this->nested?->privateId ?? 'none', ', body "', $this->getBody(), '"', PHP_EOL;
    }
}

// Subclass properties of any visibility round-trip, nested objects are restored before the __wakeup() of their container
$message = unserialize(serialize(new Message('outer', 2, new Message('inner', 1))));
var_dump($message instanceof Message, $message->nested->getDeliveryMode());

// An object of the extension containing this one is not restored yet when __wakeup() runs
final class Box
{
    public ?AMQP\BasicProperties $owner = null;
}

readonly class Boxed extends AMQP\BasicProperties
{
    public function __construct(public Box $box)
    {
        parent::__construct(contentType: 'inner');
    }

    public function __wakeup(): void
    {
        show(fn () => print('owner: ' . $this->box->owner->getContentType() . PHP_EOL));
    }
}

readonly class Owner extends AMQP\BasicProperties
{
    public function __construct(public Boxed $boxed)
    {
        parent::__construct(contentType: 'owner');
    }
}

$box = new Box();
$box->owner = new Owner(new Boxed($box));
$owner = unserialize(serialize($box->owner));
var_dump($owner->getContentType(), $owner->boxed->box->owner === $owner);

// A subclass overriding __unserialize() restores itself, its __wakeup() is not called
readonly class Custom extends AMQP\BasicProperties
{
    public function __unserialize(array $data): void
    {
        echo 'custom __unserialize', PHP_EOL;
        parent::__unserialize($data);
    }

    public function __wakeup(): void
    {
        echo 'not called', PHP_EOL;
    }
}
var_dump(unserialize(serialize(new Custom(appId: 'app')))->getAppId());

// A public property of a subclass shadowing a property of the extension cannot be told apart from it
readonly class Shadowing extends AMQP\Envelope
{
    public function __construct(public string $body = 'shadow')
    {
        parent::__construct();
    }
}
show(fn () => serialize(new Shadowing()));

show(fn () => unserialize('O:20:"AMQP\BasicProperties":1:{s:7:"unknown";i:1;}'));
show(fn () => unserialize('O:20:"AMQP\BasicProperties":1:{i:0;i:1;}'));
// The same property under its plain and its 2.x name
show(fn () => unserialize(
    'O:20:"AMQP\BasicProperties":2:{s:5:"appId";s:1:"a";s:26:"' . "\0AMQPBasicProperties\0appId" . '";s:1:"b";}'
));
?>
--EXPECT--
O:19:"AMQP\Values\Decimal":2:{s:8:"exponent";i:2;s:11:"significand";i:12345;}
O:21:"AMQP\Values\Timestamp":1:{s:9:"timestamp";s:10:"1700000000";}
O:20:"AMQP\BasicProperties":14:{s:11:"contentType";s:10:"text/plain";s:15:"contentEncoding";N;s:7:"headers";a:0:{}s:12:"deliveryMode";i:1;s:8:"priority";i:0;s:13:"correlationId";N;s:7:"replyTo";N;s:10:"expiration";N;s:9:"messageId";N;s:9:"timestamp";N;s:4:"type";N;s:6:"userId";N;s:5:"appId";N;s:9:"clusterId";N;}
wakeup inner: 1, nested none, body ""
wakeup outer: 2, nested inner, body ""
bool(true)
int(1)
Error: Typed property AMQP\BasicProperties::$contentType must not be accessed before initialization
string(5) "owner"
bool(true)
custom __unserialize
string(3) "app"
Error: Cannot serialize Shadowing, property $body shadows a property of the same name
Error: Cannot create dynamic property AMQP\BasicProperties::$unknown
ValueError: AMQP\BasicProperties::__unserialize(): Argument #1 ($data) must only have string keys
Error: Cannot modify readonly property AMQP\BasicProperties::$appId
