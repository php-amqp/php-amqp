# Rector rules for php-amqp

[Rector](https://getrector.com) rules migrating code between major versions of the
[php-amqp](https://github.com/php-amqp/php-amqp) extension.

This repository is a read-only split of the `rector/` directory of [php-amqp/php-amqp](https://github.com/php-amqp/php-amqp).
Report issues and send pull requests there.

## Installation

```shell
composer require --dev php-amqp/rector-amqp
```

## Usage

```php
use PhpAmqp\Rector\Set\AmqpSetList;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/src'])
    ->withSets([AmqpSetList::AMQP_30]);
```

## Sets

### `AmqpSetList::AMQP_30`

Migrates code written for php-amqp 2.x to the 3.0 API:

- Renames the classes moved into the `AMQP` namespace, e.g. `AMQPChannel` to `AMQP\Channel`, and removes imports of the
  old names.
- Replaces flag constants passed to the methods taking flags with the flag enums, e.g.
  `$queue->setFlags(AMQP_DURABLE | AMQP_EXCLUSIVE)` with `$queue->setFlags(Durable::Flag | Exclusive::Flag)`, and
  `null` flags with `None::Flag`.
- Replaces the exchange type, delivery mode and SASL method constants with the backing value of the enum case, e.g.
  `AMQP_EX_TYPE_TOPIC` with `AMQP\ExchangeType::Topic->value`.

Flag constants used as ints, e.g. assigned to a variable first or combined with `AMQP_IMMEDIATE`, are left in place, as
is code using the `int` returned by the 2.x `getFlags()`. The extension reports both as deprecated, review them by hand.
See [UPGRADING.md](https://github.com/php-amqp/php-amqp/blob/develop-3.x/UPGRADING.md) for all changes.
