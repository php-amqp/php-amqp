--TEST--
Unserializing subclasses restores backed values without running property hooks and rejects virtual properties like PHP does
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (PHP_VERSION_ID < 80400) print "skip property hooks require PHP 8.4";
?>
--FILE--
<?php
class Properties extends AMQP\BasicProperties
{
    public int $attempts = 0 {
        set => $value + 1;
    }
}

class VirtualProperties extends AMQP\BasicProperties
{
    public int $virtual {
        get => 42;
    }
}

$properties = new Properties(contentType: 'text/plain');
$properties->attempts = 5;
var_dump($properties->attempts);

$copy = unserialize(serialize($properties));
var_dump($copy->attempts, $copy->getContentType());

// Payload naming a virtual property, which has no value to restore
$payload = serialize(new Properties());
$payload = str_replace(['O:10:"Properties"', 's:8:"attempts"'], ['O:17:"VirtualProperties"', 's:7:"virtual"'], $payload);
var_dump(unserialize($payload));
?>
--EXPECTF--
int(6)
int(6)
string(10) "text/plain"

Warning: unserialize(): Cannot unserialize value for virtual property VirtualProperties::$virtual in %s on line %d

Warning: unserialize(): Error at offset %d of %d bytes in %s on line %d
bool(false)
