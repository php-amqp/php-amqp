--TEST--
Persistent checkout releases its request-local resource
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
?>
--INI--
amqp.deprecate_aliases=0
error_reporting=E_ALL & ~E_DEPRECATED
--FILE--
<?php
$count = function () {
    return count(array_filter(get_resources(), function ($resource) {
        return get_resource_type($resource) === 'AMQP Connection Resource';
    }));
};
$before = $count();
for ($i = 0; $i < 3; ++$i) {
    $c = new AMQPConnection(['host' => getenv('PHP_AMQP_HOST')]);
    $c->pconnect();
    var_dump($count() === $before + 1);
    unset($c);
    var_dump($count() === $before);
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
