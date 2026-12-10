--TEST--
Unserializing related subclass objects restores all of them before their __wakeup() hooks run
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
?>
--FILE--
<?php
class Properties extends AMQP\BasicProperties
{
    public ?Properties $related = null;
    public string $label = '';

    public function __wakeup(): void
    {
        parent::__wakeup();
        echo $this->label, ' sees ', $this->related->label, ' with ', $this->related->getContentType(), PHP_EOL;
    }
}

$first = new Properties(contentType: 'text/plain');
$second = new Properties(contentType: 'application/json');
$first->label = 'first';
$second->label = 'second';
$first->related = $second;
$second->related = $first;

unserialize(serialize($first));
?>
--EXPECT--
second sees first with text/plain
first sees second with application/json
