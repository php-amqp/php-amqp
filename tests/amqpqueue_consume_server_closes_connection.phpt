--TEST--
AMQPQueue::consume() reports the broker's reason when the broker closes the connection
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!getenv("PHP_AMQP_HOST")) print "skip PHP_AMQP_HOST environment variable is not set";
elseif (!@file_get_contents('http://guest:guest@' . getenv('PHP_AMQP_HOST') . ':15672/api/overview')) print "skip RabbitMQ management API is not reachable";
?>
--INI--
auto_prepend_file={PWD}/_legacy_connection.php.inc
--FILE--
<?php
$connectionName = 'test.connection.' . bin2hex(random_bytes(16));

$cnn = new AMQPConnection(['connection_name' => $connectionName]);
$cnn->setHost(getenv('PHP_AMQP_HOST'));
$cnn->connect();
$ch = new AMQP\Channel($cnn);

$q = new AMQP\Queue($ch);
$q->setName('test.queue.' . bin2hex(random_bytes(32)));
$q->setFlags(AMQP\Flags\AutoDelete::Flag);
$q->declareQueue();
(new AMQP\Exchange($ch))->publish('message', $q->getName());

function closeConnectionViaManagementApi(string $connectionName): void
{
    $api = 'http://guest:guest@' . getenv('PHP_AMQP_HOST') . ':15672/api/connections';
    foreach (json_decode(file_get_contents($api), true) as $connection) {
        if (($connection['client_properties']['connection_name'] ?? null) === $connectionName) {
            file_get_contents(
                $api . '/' . rawurlencode($connection['name']),
                false,
                stream_context_create(['http' => ['method' => 'DELETE']])
            );
            return;
        }
    }
    echo "connection not found\n";
}

try {
    $q->consume(function () use ($connectionName) {
        // The management API only lists the connection after its stats were collected
        for ($i = 0; $i < 50 && strpos(file_get_contents('http://guest:guest@' . getenv('PHP_AMQP_HOST') . ':15672/api/connections'), $connectionName) === false; $i++) {
            usleep(200000);
        }
        closeConnectionViaManagementApi($connectionName);
    });
} catch (AMQP\Exceptions\Exception $e) {
    echo get_class($e), ": ", $e->getMessage(), "\n";
}
var_dump($cnn->isConnected());
?>
==DONE==
--EXPECTF--
AMQP\Exceptions\ConnectionException: Server connection error: 320, message: CONNECTION_FORCED - %s
bool(false)
==DONE==
