# Changes in 3.0.0

## PHP 8.3 or later is required

Support for PHP 7.4, 8.0, 8.1 and 8.2 has been removed.

## Classes moved into the `AMQP` namespace

All classes moved into the `AMQP` namespace. The old names remain as aliases of the same classes, so `instanceof`,
type declarations and `catch` blocks keep working with either name. The aliases are deprecated and will be removed in
4.0.

Three old classes are not aliases but separate, deprecated classes keeping their 2.x API:

- `AMQPConnection`, see [New connection API](#new-connection-api).
- `AMQPQueue` and `AMQPExchange`, which keep taking and returning `int` flags. `AMQP\Queue` and `AMQP\Exchange` take
  the [flag enums](#flags) instead. An `AMQPQueue` is not an `AMQP\Queue`, so code passing queues or exchanges
  between functions needs to move to the new names together.

| Old name                  | New name                              |
|---------------------------|---------------------------------------|
| `AMQPBasicProperties`     | `AMQP\BasicProperties`                |
| `AMQPChannel`             | `AMQP\Channel`                        |
| `AMQPChannelException`    | `AMQP\Exceptions\ChannelException`    |
| `AMQPConnectionException` | `AMQP\Exceptions\ConnectionException` |
| `AMQPConnectionIO`        | `AMQP\ConnectionIO`                   |
| `AMQPDecimal`             | `AMQP\Values\Decimal`                 |
| `AMQPEnvelope`            | `AMQP\Envelope`                       |
| `AMQPEnvelopeException`   | `AMQP\Exceptions\EnvelopeException`   |
| `AMQPException`           | `AMQP\Exceptions\Exception`           |
| `AMQPExchange`            | `AMQP\Exchange` (separate class)      |
| `AMQPExchangeException`   | `AMQP\Exceptions\ExchangeException`   |
| `AMQPQueue`               | `AMQP\Queue` (separate class)         |
| `AMQPQueueException`      | `AMQP\Exceptions\QueueException`      |
| `AMQPTimestamp`           | `AMQP\Values\Timestamp`               |
| `AMQPValue`               | `AMQP\Values\Value`                   |
| `AMQPValueException`      | `AMQP\Exceptions\ValueException`      |

Code using an old name raises `E_DEPRECATED` when it is compiled, e.g. "Class AMQPQueue is deprecated, use AMQP\Queue
instead". The check covers `new`, `catch`, `instanceof`, type declarations, `extends`/`implements`, `::class`, static
access and `use` imports. Names built at runtime (`new $class`, `class_exists('AMQPQueue')`) are not detected.
Set `amqp.deprecate_aliases=0` to silence the warnings while migrating.

The warning is raised once per compilation. With opcache, cached files do not compile again, so the warning only shows
on the first request after a cache reset unless `opcache.record_warnings=1` is set.

## Automated migration with Rector

[`php-amqp/rector-amqp`](https://github.com/php-amqp/rector-amqp) provides a [Rector](https://getrector.com) set
renaming the deprecated classes and replacing the deprecated global constants with the flag enums and enums:

```shell
composer require --dev php-amqp/rector-amqp
```

```php
use PhpAmqp\Rector\Set\AmqpSetList;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/src'])
    ->withSets([AmqpSetList::AMQP_30]);
```

Flag constants passed directly to a method taking flags become flag enums, e.g.
`$queue->setFlags(AMQP_DURABLE | AMQP_EXCLUSIVE)` becomes `$queue->setFlags(Durable::Flag | Exclusive::Flag)`, and
`null` flags become `None::Flag`. Rector leaves flag constants used as ints alone, e.g. assigned to a variable first or
combined with `AMQP_IMMEDIATE`, and cannot rewrite code using the `int` returned by `getFlags()`. Since it renames
`AMQPQueue` and `AMQPExchange` too, review these places by hand: the deprecation warning of the remaining constants
points to them. Enum constants become the backing value of the case (`AMQP\ExchangeType::Topic->value`), which works
everywhere the constant did. Drop `->value` where a method accepts the enum.

### Breaking: class names in output

`get_class()`, `::class` on an instance, `var_dump()`, `var_export()`, reflection and error messages report the new
names, e.g. `get_class($e)` returns `AMQP\Exceptions\QueueException` instead of `AMQPQueueException`. Code comparing
class name strings needs to be updated, `instanceof` checks do not.

### Serialization

`AMQP\BasicProperties`, `AMQP\Envelope`, `AMQP\Values\Decimal` and `AMQP\Values\Timestamp` implement
`__serialize()` and `__unserialize()`. Their properties are written under plain names such as `contentType`, so the
format does not depend on class names. Objects serialized by 2.x unserialize into the new classes with their values.

A subclass's own properties are serialized as PHP does. Its `__wakeup()` is still called after unserializing, unless it
overrides `__unserialize()`. Since PHP calls `__unserialize()` one object at a time, `__wakeup()` sees the objects
nested in its own, but not yet another `AMQP\BasicProperties` or `AMQP\Envelope` containing it, which is only
possible through a mutable object in between. A public property of a subclass named like a property of these classes,
e.g. `$body`, makes `serialize()` throw an `Error`.

### Breaking: readonly value classes

`AMQP\BasicProperties`, `AMQP\Envelope`, `AMQP\Values\Decimal` and `AMQP\Values\Timestamp` are readonly classes:

- A subclass, also of `AMQPBasicProperties` or `AMQPEnvelope`, has to be declared `readonly` itself, otherwise it fails
  with a fatal error when the class is declared. Its properties are readonly as well.
- Dynamic properties throw an `Error`.
- Calling `__construct()` on an already constructed object throws an `Error`.

### Breaking: exact timestamps

`AMQP\Values\Timestamp` holds the exact unsigned 64-bit wire value. Before, it held a float, which rounds values above
2^53, so forwarding a received timestamp header could change it, e.g. from `9007199254740993` to `9007199254740992`.

```diff
- __construct(float $timestamp)
+ __construct(int|float|string $timestamp)
```

```diff
- getTimestamp(): float
+ getTimestamp(): string
```

- `getTimestamp()` and `__toString()` return the value as a string of decimal digits. Cast it with `(int)` where it
  fits into an int, or use it as a string, e.g. with BCMath or GMP.
- The constructor accepts a string of decimal digits, which keeps values above 2^53 exact. Signs, whitespace, decimal
  points and exponents are rejected with an `AMQP\Exceptions\ValueException`, as are values above
  `18446744073709551615`.
- A float is rounded down as before. `Timestamp::MAX`, which is 2^64 as a float, is stored as `18446744073709551615`,
  the value it has always been sent as.
- Serialized objects hold the string. Objects serialized by 2.x unserialize with their float converted and rounded down.

## New connection API

`AMQPConnection` mixes configuration and the connection itself, and its setters only take effect when reconnecting.
It is deprecated in favor of three classes:

- `AMQP\ConnectionInfo`: an immutable description of a connection, created with `ConnectionInfo::parse()` from an
  `amqp://` or `amqps://` URI or with `ConnectionInfo::create()` from an array. Settings are read from public readonly
  properties and changed with methods of the same name, which return a copy.
- `AMQP\ConnectionPool`: turns `ConnectionInfo` into connections. Connecting again with equal info returns the open
  connection. Persistent connections are requested with `ConnectionInfo::persistent(true)` instead of `pconnect()`.
- `AMQP\Connection`: an open connection. Only its timeouts can be adjusted. The pool then returns it for the adjusted
  info.

```php
use AMQP\Channel;
use AMQP\ConnectionInfo;
use AMQP\ConnectionPool;

$pool = new ConnectionPool();
$connection = $pool->connect(ConnectionInfo::parse('amqp://guest:guest@localhost/%2F?heartbeat=30'));
$channel = new Channel($connection);
```

`AMQP\Channel` accepts both `AMQPConnection` and `AMQP\Connection`. Therefore `getConnection()` of `AMQP\Channel`,
`AMQP\Exchange` and `AMQP\Queue` now returns `AMQPConnection|AMQP\Connection`.

When TLS is enabled, supply both the client certificate and its private key or omit both. If you supply only one,
`AMQP\ConnectionPool::connect()` and the legacy `AMQPConnection` methods throw `AMQP\Exceptions\ConnectionException`
at connect time. You can still set the two paths separately on `AMQP\ConnectionInfo`.

| `AMQPConnection`                                        | `AMQP\ConnectionInfo`                     |
|---------------------------------------------------------|-------------------------------------------|
| `host`, `setHost()`                                     | `host`, `host()`                          |
| `port`, `setPort()`                                     | `port`, `port()`                          |
| `vhost`, `setVhost()`                                   | `vhost`, `vhost()`                        |
| `login`, `setLogin()`                                   | `login`, `login()`                        |
| `password`, `setPassword()`                             | `password`, `password()`                  |
| `connect_timeout`                                       | `connectTimeout`, `connectTimeout()`      |
| `read_timeout`, `setReadTimeout()`                      | `readTimeout`, `readTimeout()`            |
| `write_timeout`, `setWriteTimeout()`                    | `writeTimeout`, `writeTimeout()`          |
| `rpc_timeout`, `setRpcTimeout()`                        | `rpcTimeout`, `rpcTimeout()`              |
| `heartbeat`                                             | `heartbeatInterval`, `heartbeatInterval()` |
| `frame_max`                                             | `maximumFrameSize`, `maximumFrameSize()`  |
| `channel_max`                                           | `maximumChannelCount`, `maximumChannelCount()` |
| `connection_name`, `setConnectionName()`                | `connectionName`, `connectionName()`      |
| `sasl_method`, `setSaslMethod()`                        | `saslMethod`, `saslMethod()`              |
| `cacert`, `setCACert()`                                 | `tlsCaCertificate`, `tlsCaCertificate()`  |
| `default_ca`, `enableDefaultCa()`                       | `tlsDefaultCaCertificates`, `tlsDefaultCaCertificates()` |
| `cert`, `setCert()`                                     | `tlsClientCertificate`, `tlsClientCertificate()` |
| `key`, `setKey()`                                       | `tlsClientCertificateKey`, `tlsClientCertificateKey()` |
| `verify`, `setVerify()`                                 | `tlsVerification`, `tlsVerification()`    |
| `pconnect()`                                            | `persistent`, `persistent()`              |

| `AMQPConnection`                                        | `AMQP\ConnectionPool` and `AMQP\Connection` |
|---------------------------------------------------------|----------------------------------------------|
| `connect()`, `pconnect()`                               | `ConnectionPool::connect()`                  |
| `disconnect()`, `pdisconnect()`                         | `ConnectionPool::disconnect()`               |
| `reconnect()`, `preconnect()`                           | `ConnectionPool::connect()` after `disconnect()` |
| `isConnected()`                                         | `Connection::isConnected()`                  |
| `setReadTimeout()` while connected                      | `Connection::adjustReadTimeout()`            |
| `setWriteTimeout()` while connected                     | `Connection::adjustWriteTimeout()`           |
| `setRpcTimeout()` while connected                       | `Connection::adjustRpcTimeout()`             |
| `getUsedChannels()`, `getMaxChannels()`, `getMaxFrameSize()`, `getHeartbeatInterval()` | the same methods of `Connection` |
| `io()`                                                  | `Connection::io()`                           |

### NUL bytes in connection settings

The host, virtual host, login, password, connection name and TLS certificate and key paths cannot contain NUL
bytes. Previously librabbitmq stopped at the first NUL byte, so the broker could receive a different value from
the one stored in PHP.

`AMQP\ConnectionInfo::create()`, `parse()` and the corresponding withers throw `ValueError` before pool lookup.
This includes `%00` in URI components and query parameters. The legacy `AMQPConnection` constructor and setters
throw `AMQP\Exceptions\ConnectionException`. These errors identify the field without printing its value.
`ini_set()` rejects the same input for `amqp.host`, `amqp.vhost`, `amqp.login`, `amqp.password`, `amqp.cacert`,
`amqp.cert` and `amqp.key` and leaves the previous setting in place.

## Typed header values

`getHeaders()` turns received headers into plain PHP values, which loses their AMQP types: publishing them again sends
a byte array as a long string, an 8-bit integer as a 64-bit one, a single precision float as a double and an empty
table as an array. A UInt64 beyond `PHP_INT_MAX` loses precision as a float.

`AMQP\BasicProperties::getHeaderTable()`, and so `AMQP\Envelope::getHeaderTable()`, returns the received headers as an
immutable `AMQP\Values\HeaderTable` with one value object per field type, keeping types and exact values. Publishing
the table, also nested in an array, writes every field with its type:

```php
use AMQP\Values\Int32;

$headers = $envelope->getHeaderTable()->with('attempt', new Int32(2))->without('error');
$exchange->publish($envelope->getBody(), $envelope->getRoutingKey(), headers: ['headers' => $headers]);
```

| Tag | Class in `AMQP\Values` | Plain value publishing writes with this type |
|-----|------------------------|----------------------------------------------|
| `t` | `Boolean`              | `bool`                                       |
| `b` | `Int8`                 |                                              |
| `B` | `UInt8`                |                                              |
| `s` | `Int16`                |                                              |
| `u` | `UInt16`               |                                              |
| `I` | `Int32`                |                                              |
| `i` | `UInt32`               |                                              |
| `l` | `Int64`                | `int`                                        |
| `L` | `UInt64`               |                                              |
| `f` | `Float32`              |                                              |
| `d` | `Float64`              | `float`                                      |
| `D` | `Decimal`              |                                              |
| `S` | `LongString`           | `string`                                     |
| `x` | `Bytes`                |                                              |
| `A` | `FieldArray`           | an array without string keys                 |
| `F` | `HeaderTable`          | an array with a string key                   |
| `T` | `Timestamp`            |                                              |
| `V` | `_Void`                | `null`                                       |

The classes are final and readonly and implement `AMQP\Values\Value`, so they can be used wherever plain values are,
e.g. as queue arguments. PHP reserves `Void`, hence `_Void`. The integer types declare their range as `MIN` and `MAX`,
a bound beyond `PHP_INT_MAX` as a string of decimal digits, e.g. `UInt64::MAX`. `getValue()` returns the plain value,
a `UInt64` beyond `PHP_INT_MAX` as a string of decimal digits. `HeaderTable` and `FieldArray` take plain values as
well and infer their types like publishing does, see the table above. `HeaderTable::encode()` and
`HeaderTable::decode()` write and read the AMQP field table wire format.

RabbitMQ reads the `L` tag as a signed 64-bit integer and forwards a `UInt64` as `Int64`. Other brokers may differ.

`AMQP\BasicProperties` keeps the headers only as a header table, there is no `headers` property any more.
`getHeaders()`, `getHeader()` and `hasHeader()` read the table and return the same plain values as before:

- Received headers are kept as received and converted when `getHeaders()` or `getHeaderTable()` is called. A header
  that cannot be converted, e.g. nested deeper than `amqp.deserialization_depth` or a decimal beyond `PHP_INT_MAX` on
  32-bit PHP, now throws from these methods instead of on receive.
- Headers passed to the constructor get the types publishing them would. Fields publishing ignores, e.g. objects that
  are no `AMQP\Values\Value` or numeric names, are dropped with a warning in the constructor, and a value object such
  as `new Int32(2)` reads back from `getHeaders()` as its plain value.
- `var_dump()` still shows the headers, `(array)` casts and `var_export()` no longer do.
- `serialize()` writes the headers under `headerTable` as an `AMQP\Values\HeaderTable`, so they keep their types.
  `unserialize()` also reads data with a `headers` array, written by 2.x or before this change.

## Enums

- `AMQP\ExchangeType` replaces the `AMQP_EX_TYPE_*` constants. `AMQP\Exchange::setType()` accepts a case or, for
  exchange types of broker plugins, a string.
- `AMQP\DeliveryMode` replaces the `AMQP_DELIVERY_MODE_*` constants. The `AMQP\BasicProperties` constructor and the
  `delivery_mode` attribute of `AMQP\Exchange::publish()` accept a case or an int.
- `AMQP\SaslMethod` replaces the `AMQP_SASL_METHOD_*` constants in `AMQP\ConnectionInfo`.

### Breaking: subclasses overriding `setType()`

`AMQP\Exchange::setType()` and `AMQPExchange::setType()` widened their parameter type to accept the enum:

```diff
- public function setType(?string $exchangeType): void
+ public function setType(\AMQP\ExchangeType|string|null $exchangeType): void
```

A subclass overriding `setType()` with the 2.x signature fails with a fatal error when the class is declared, since a
parameter type cannot be narrower than the parent's. Update the override before deploying 3.0:

```php
class MyExchange extends \AMQPExchange
{
    public function setType(\AMQP\ExchangeType|string|null $exchangeType): void
    {
        parent::setType($exchangeType);
    }
}
```

No other method of the classes existing in 2.x changed its signature in a way that breaks subclasses; constructors are
exempt from signature checks. Subclasses of `AMQPQueue` and `AMQPExchange` keep the `int` flags API.

## Flags

`AMQP\Queue` and `AMQP\Exchange` take flags as enums in the `AMQP\Flags` namespace instead of `int` bitmasks. Each flag
is an enum with the single case `Flag`, combined with `|`:

```php
use AMQP\Flags\{AutoAck, Durable, Exclusive, Requeue};

$queue->setFlags(Durable::Flag | Exclusive::Flag);
$queue->consume($callback, AutoAck::Flag);
$queue->nack($envelope->getDeliveryTag(), Requeue::Flag);
```

| 2.x constant         | Flag          | Accepted by                                              |
|----------------------|---------------|----------------------------------------------------------|
| `AMQP_NOPARAM`       | `None`        | every method taking flags, the default                   |
| `AMQP_DURABLE`       | `Durable`     | `Queue::setFlags()`, `Exchange::setFlags()`              |
| `AMQP_PASSIVE`       | `Passive`     | `Queue::setFlags()`, `Exchange::setFlags()`              |
| `AMQP_AUTODELETE`    | `AutoDelete`  | `Queue::setFlags()`, `Exchange::setFlags()`              |
| `AMQP_EXCLUSIVE`     | `Exclusive`   | `Queue::setFlags()`                                      |
| `AMQP_INTERNAL`      | `Internal`    | `Exchange::setFlags()`                                   |
| `AMQP_AUTOACK`       | `AutoAck`     | `Queue::consume()`, `Queue::get()`                       |
| `AMQP_NOLOCAL`       | `NoLocal`     | `Queue::consume()`                                       |
| `AMQP_JUST_CONSUME`  | `JustConsume` | `Queue::consume()`                                       |
| `AMQP_NB_CONSUME`    | `NonBlocking` | `Queue::consume()`                                       |
| `AMQP_MULTIPLE`      | `Multiple`    | `Queue::ack()`, `Queue::nack()`                          |
| `AMQP_REQUEUE`       | `Requeue`     | `Queue::nack()`, `Queue::reject()`                       |
| `AMQP_IFUNUSED`      | `IfUnused`    | `Queue::delete()`, `Exchange::delete()`                  |
| `AMQP_IFEMPTY`       | `IfEmpty`     | `Queue::delete()`                                        |
| `AMQP_MANDATORY`     | `Mandatory`   | `Exchange::publish()`                                    |
| `AMQP_IMMEDIATE`     | -             | RabbitMQ rejects it since 3.0                            |
| `AMQP_NOWAIT`        | -             | never used by the extension                              |

Each method declares an interface listing its flags, e.g. `setFlags(QueueFlags $flags = None::Flag)`, `nack(int
$deliveryTag, NackFlags $flags = None::Flag)`. Passing a flag a method does not accept is a `TypeError`.

- `|` combines flags into an object implementing the interfaces of all methods accepting all of them. Combining flags
  no method accepts together, e.g. `Durable::Flag | AutoAck::Flag`, throws a `TypeError`.
- `&` keeps the flags set on both sides, `^` the flags set on one side only. `~` inverts flags, only to remove flags with
  `&`: `$flags &= ~Exclusive::Flag`.
- `None::Flag`, also the result of a combination without flags left, is false in a boolean context, every other flag is
  true. `if ($flags & Durable::Flag)` works like it did with ints, `$flags->has(Durable::Flag)` reads better.
- `toArray()` lists the enum cases in declaration order regardless of operand order. `None::Flag->toArray()`
  returns `[]`. A complement lists the excluded cases.
- Operators share identical combinations within a request. For example, `(Durable::Flag | Exclusive::Flag)
  === (Exclusive::Flag | Durable::Flag)`. Cloning and adding dynamic properties throw an `Error`.
- `serialize()` stores the enum cases under `flags` for sets and `except` for complements. `unserialize()`
  returns the original case for a single enum and a fresh object for a set or complement. A restored set is
  therefore `!==` the original. Compare their `toArray()` results for membership. Operators still return shared
  objects, so `($restored | None::Flag) === $original` for a set originally built with `|`.
- `getFlags()` returns the flags, `None::Flag` when none is set, never `null` or an `int`. Methods do not accept `null`
  or `int` flags.
- Without flags, `AMQP\Queue::get()` and `AMQP\Queue::consume()` do not acknowledge automatically. The
  `amqp.auto_ack` INI setting only applies to `AMQPQueue`.

The global constants replaced by enums and flags keep their values but are deprecated: using one raises
`E_DEPRECATED` ("Constant AMQP_DURABLE is deprecated"). `AMQP_EXTENSION_VERSION*`, `AMQP_OS_SOCKET_TIMEOUT_ERRNO` and
`PHP_AMQP_MAX_CHANNELS` are not deprecated.

# Breaking changes in 2.0.0

## `AMQPBasicProperties` breaking changes

### Public method type changes

```diff
  __construct(
-     string $content_type = '',
+     ?string $contentType = null,
-     string $content_encoding = '',
+     ?string $contentEncoding = null,
      array $headers = [],
-     int $delivery_mode = 2,
+     int $deliveryMode = 1,
      int $priority = 0,
-     string $correlation_id = '',
+     ?string $correlationId = null,
-     string $reply_to = '',
+     ?string $replyTo = null,
-     string $expiration = '',
+     ?string $expiration = null,
-     string $message_id = '',
+     ?string $messageId = null,
-     int $timestamp = 0,
+     ?int $timestamp = null,
-     string $type = '',
+     ?string $type = null,
-     string $user_id = '',
+     ?string $userId = null,
-     string $app_id = '',
+     ?string $appId = null,
-     string $cluster_id = ''
+     ?string $clusterId = null
  )
```
```diff
- getContentType(): string
+ getContentType(): ?string

```
```diff
- getContentEncoding(): string
+ getContentEncoding(): ?string

```
```diff
- getCorrelationId(): string
+ getCorrelationId(): ?string

```
```diff
- getReplyTo(): string
+ getReplyTo(): ?string

```
```diff
- getExpiration(): string
+ getExpiration(): ?string

```
```diff
- getMessageId(): string
+ getMessageId(): ?string

```
```diff
- getTimestamp(): string
+ getTimestamp(): ?int

```
```diff
- getType(): string
+ getType(): ?string

```
```diff
- getUserId(): string
+ getUserId(): ?string

```
```diff
- getAppId(): string
+ getAppId(): ?string

```
```diff
- getClusterId(): string
+ getClusterId(): ?string

```

## `AMQPChannel` breaking changes

### Public method type changes

```diff
- commitTransaction(): bool
+ commitTransaction(): void

```
```diff
- qos(int $size, int $count, bool $global): bool
+ qos(int $size, int $count, bool $global = false): void

```
```diff
- rollbackTransaction(): bool
+ rollbackTransaction(): void

```
```diff
- setPrefetchCount(int $count): bool
+ setPrefetchCount(int $count): void

```
```diff
- setPrefetchSize(int $size): bool
+ setPrefetchSize(int $size): void

```
```diff
- setGlobalPrefetchCount(int $count): bool
+ setGlobalPrefetchCount(int $count): void

```
```diff
- setGlobalPrefetchSize(int $size): bool
+ setGlobalPrefetchSize(int $size): void

```
```diff
- startTransaction(): bool
+ startTransaction(): void

```
```diff
- setConfirmCallback(?callable $ack_callback = null, ?callable $nack_callback = null): void
+ setConfirmCallback(?callable $ackCallback, ?callable $nackCallback = null): void

```
```diff
- setReturnCallback(?callable $return_callback = null): void
+ setReturnCallback(?callable $returnCallback): void

```

### Parameter name changes

```diff
- __construct(AMQPConnection $amqp_connection)
+ __construct(AMQPConnection $connection)

```

## `AMQPConnection` breaking changes

### Change in semantics

* `connect()`, `pconnect()`, `disconnect()`, `set*()` etc. no longer return true or throw an exception but instead are void and throw

### Public method additions

 * `getConnectTimeout(): float`
 * `setConnectionName(?string $connectionName): void`
 * `getConnectionName(): ?string`

### Public method type changes

```diff
- connect(): bool
+ connect(): void

```
```diff
- disconnect(): bool
+ disconnect(): void

```
```diff
- pconnect(): bool
+ pconnect(): void

```
```diff
- pdisconnect(): bool
+ pdisconnect(): void

```
```diff
- reconnect(): bool
+ reconnect(): void

```
```diff
- preconnect(): bool
+ preconnect(): void

```
```diff
- setHost(string $host): bool
+ setHost(string $host): void

```
```diff
- setLogin(string $login): bool
+ setLogin(string $login): void

```
```diff
- setPassword(string $password): bool
+ setPassword(string $password): void

```
```diff
- setPort(int $port): bool
+ setPort(int $port): void

```
```diff
- setVhost(string $vhost): bool
+ setVhost(string $vhost): void

```
```diff
- setTimeout(float $timeout): bool
+ setTimeout(float $timeout): void

```
```diff
- setReadTimeout(float $timeout): bool
+ setReadTimeout(float $timeout): void

```
```diff
- setWriteTimeout(float $timeout): bool
+ setWriteTimeout(float $timeout): void

```
```diff
- setRpcTimeout(float $timeout): bool
+ setRpcTimeout(float $timeout): void

```
```diff
- getCACert(): string
+ getCACert(): ?string

```
```diff
- setCACert(string $cacert): void
+ setCACert(?string $cacert): void

```
```diff
- getCert(): string
+ getCert(): ?string

```
```diff
- setCert(string $cert): void
+ setCert(?string $cert): void

```
```diff
- getKey(): string
+ getKey(): ?string

```
```diff
- setKey(string $key): void
+ setKey(?string $key): void

```

### Parameter name changes

```diff
- setSaslMethod(int $method): void
+ setSaslMethod(int $saslMethod): void

```

## `AMQPDecimal` breaking changes

### Public method type changes

```diff
- __construct(unknown $exponent, unknown $significand)
+ __construct(int $exponent, int $significand)

```

## `AMQPEnvelope` breaking changes

### Public method type changes

```diff
- getConsumerTag(): string
+ getConsumerTag(): ?string

```
```diff
- getDeliveryTag(): string
+ getDeliveryTag(): ?int

```
```diff
- getExchangeName(): string
+ getExchangeName(): ?string

```
```diff
- getHeader(string $header_key): bool|string
+ getHeader(string $headerName): ?string

```

### Parameter name changes

```diff
- hasHeader(string $header_key): bool
+ hasHeader(string $headerName): bool

```

## `AMQPEnvelopeException` breaking changes

### Public method additions

 * `getEnvelope(): AMQPEnvelope`

## `AMQPExchange` breaking changes

### Change in semantics

* `declareExchange()`, `bind()` , etc. no longer return true or throw an exception but instead are void and throw
* `setArgument(string $argumentName, null)` no longer unsets the argument `$key` but sets it to `null` instead. To remove an argument use `removeArgument(string $argumentName)` instead
* `getArgument(string $argumentName)` now throws an `AMQPExchangeException` if the argument does not exist. It returned false previously 

### Public method additions

* `declare(): void`
* `removeArgument(string $argumentName): void`

### Public method type changes

```diff
- bind(string $exchange_name, string $routing_key = '', array $arguments = []): bool
+ bind(string $exchangeName, ?string $routingKey = null, array $arguments = []): void

```
```diff
- unbind(string $exchange_name, string $routing_key = '', array $arguments = []): bool
+ unbind(string $exchangeName, ?string $routingKey = null, array $arguments = []): void

```
```diff
- declareExchange(): bool
+ declareExchange(): void

```
```diff
- delete(string $exchangeName = null, int $flags = 0): bool
+ delete(?string $exchangeName = null, ?int $flags = null): void

```
```diff
- getArgument(string $key): bool|int|string
+ getArgument(string $argumentName): bool|float|int|string|null

```
```diff
- getName(): string
+ getName(): ?string

```
```diff
- getType(): string
+ getType(): ?string

```
```diff
- publish(string $message, string $routing_key = null, int $flags = 0, array $attributes = []): bool
+ publish(string $message, ?string $routingKey = null, ?int $flags = null, array $headers = []): void

```
```diff
- setArgument(string $key, int|string $value): bool
+ setArgument(string $argumentName, bool|float|int|string|null $argumentValue): void

```
```diff
- setArguments(array $arguments): bool
+ setArguments(array $arguments): void

```
```diff
- setName(string $exchange_name): void
+ setName(?string $exchangeName): void

```
```diff
- setType(string $exchange_type): void
+ setType(?string $exchangeType): void

```

### Parameter name changes

```diff
- __construct(AMQPChannel $amqp_channel)
+ __construct(AMQPChannel $channel)

```

```diff
- hasArgument(string $key): bool
+ hasArgument(string $argumentName): bool

```

## `AMQPQueue` breaking changes

### Change in semantics

* `declareQueue`, `ack()`, `nack()`, `bind()`, etc. etc. methods no longer return true or throw an exception but instead are void and throw
* `get()` now either return null instead of false if no message was received
* `setArgument(string $key, null)` no longer unsets the argument `$key` but sets it to `null` instead. To remove an argument use `removeArgument(string $key)` instead
* `getArgument(string $argumentName)` now throws an `AMQPQueueException` if the argument does not exist. It returned false previously

### Public method additions

* `declare(): int`
* `removeArgument(string $argumentName): void`

### Public method type changes

```diff
- ack(string $delivery_tag, int $flags = 0): bool
+ ack(int $deliveryTag, ?int $flags = null): void

```
```diff
- bind(string $exchange_name, string $routing_key = null, array $arguments = []): bool
+ bind(string $exchangeName, ?string $routingKey = null, array $arguments = []): void

```
```diff
- cancel(string $consumer_tag = ''): bool
+ cancel(string $consumerTag = ''): void

```
```diff
- consume(?callable $callback = null, int $flags = 0, string $consumerTag = null): void
+ consume(?callable $callback = null, ?int $flags = null, ?string $consumerTag = null): void

```
```diff
- delete(int $flags = 0): int
+ delete(?int $flags = null): int

```
```diff
- get(int $flags = 0): AMQPEnvelope|bool
+ get(?int $flags = null): ?AMQPEnvelope

```
```diff
- getArgument(string $key): bool|int|string
+ getArgument(string $argumentName): bool|float|int|string|null

```
```diff
- getName(): string
+ getName(): ?string

```
```diff
- nack(string $delivery_tag, int $flags = 0): bool
+ nack(int $deliveryTag, ?int $flags = null): void

```
```diff
- reject(string $delivery_tag, int $flags = 0): bool
+ reject(int $deliveryTag, ?int $flags = null): void

```
```diff
- purge(): bool
+ purge(): int

```
```diff
- setArgument(string $key, mixed $value): bool
+ setArgument(string $argumentName, bool|float|int|string|null $argumentValue): void

```
```diff
- setArguments(array $arguments): bool
+ setArguments(array $arguments): void

```
```diff
- setFlags(int $flags): bool
+ setFlags(?int $flags): void

```
```diff
- setName(string $queue_name): bool
+ setName(string $name): void

```
```diff
- unbind(string $exchange_name, string $routing_key = null, array $arguments = []): bool
+ unbind(string $exchangeName, ?string $routingKey = null, array $arguments = []): void

```

### Parameter name changes

```diff
- __construct(AMQPChannel $amqp_channel)
+ __construct(AMQPChannel $channel)

```

```diff
- hasArgument(string $key): bool
+ hasArgument(string $argumentName): bool

```

## `AMQPTimestamp` breaking changes

### Public constant changes

```diff
- const MIN = '0'
+ const MIN = 0.0

```

```diff
- const MAX = '18446744073709551616'
+ const MAX = 1.8446744073709552E+19

```

### Public method type changes

```diff
- __construct(string $timestamp)
+ __construct(float $timestamp)

```
```diff
- getTimestamp(): string
+ getTimestamp(): float

```
