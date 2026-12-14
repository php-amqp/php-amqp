--TEST--
A library error during login does not inherit the previous broker reply code
--SKIPIF--
<?php
if (!extension_loaded("amqp")) print "skip AMQP extension is not loaded";
elseif (!function_exists('proc_open')) print "skip proc_open() is not available";
?>
--FILE--
<?php
use AMQP\{Channel, ConnectionInfo, ConnectionPool};
use AMQP\Exceptions\{ChannelException, ConnectionException};

$pool = new ConnectionPool();
foreach (['1', 'close-on-login'] as $mode) {
    $broker = proc_open(
        [PHP_BINARY, '-n', __DIR__ . '/_fake_broker.php.inc', $mode, '1', '1'],
        [1 => ['pipe', 'w']],
        $pipes
    );
    $port = (int) fgets($pipes[1]);
    try {
        $connection = $pool->connect(ConnectionInfo::create(['host' => '127.0.0.1', 'port' => $port, 'readTimeout' => 5]));
        (new Channel($connection))->close();
    } catch (ChannelException $e) {
        echo get_class($e), ' ', $e->getCode(), PHP_EOL;
        $pool->disconnect($connection);
    } catch (ConnectionException $e) {
        echo get_class($e), ' ', $e->getCode(), PHP_EOL;
    }
    fclose($pipes[1]);
    proc_close($broker);
}
?>
--EXPECT--
AMQP\Exceptions\ChannelException 406
AMQP\Exceptions\ConnectionException 0
