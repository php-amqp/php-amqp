# Changelog

Notable changes to PHP AMQP, newest release first. The entries are generated from
[conventional commit](https://www.conventionalcommits.org/) messages when a release is cut. Releases before 2.3.0 are
listed in the changelog of [package.xml](package.xml).

## 2.3.0 (2026-12-09)

### Features

- **connection:** Support the default CA certificates for TLS (#602) ([#670](https://github.com/php-amqp/php-amqp/issues/670))
- **exchange:** Treat various SSL and TCP errors as a more specific `AMQPConnectionException` instead of just `AMQPException` ([#571](https://github.com/php-amqp/php-amqp/issues/571))
- **queue:** Add AMQP_NB_CONSUME flag for non-blocking consume ([#651](https://github.com/php-amqp/php-amqp/issues/651))
- Add AMQPConnection::io() for event loop integration ([#605](https://github.com/php-amqp/php-amqp/issues/605))
- Support PHP 8.6 ([#643](https://github.com/php-amqp/php-amqp/issues/643))

### Bug fixes

- **build:** Check explicit librabbitmq prefixes during cross-compilation ([2ae354a](https://github.com/php-amqp/php-amqp/commit/2ae354a))
- **channel:** Keep confirms read for other channels of the same connection ([#713](https://github.com/php-amqp/php-amqp/issues/713))
- **channel:** Re-check channel between waitForConfirm/waitForBasicReturn iterations ([#647](https://github.com/php-amqp/php-amqp/issues/647))
- **channel:** Release previous channel when AMQPChannel::__construct() is called again ([#650](https://github.com/php-amqp/php-amqp/issues/650))
- **channel:** Revalidate channels after callbacks and preserve RPC results ([0da3b04](https://github.com/php-amqp/php-amqp/commit/0da3b04))
- **channel:** Route broker close frames to the originating channel ([84b4947](https://github.com/php-amqp/php-amqp/commit/84b4947))
- **channel:** Stop constructing the channel when registering its slot fails ([#665](https://github.com/php-amqp/php-amqp/issues/665))
- **channel:** Validate prefetch size and count in AMQPChannel::qos() ([#661](https://github.com/php-amqp/php-amqp/issues/661))
- **codec:** Preserve AMQP field values and validate wire lengths ([c5356b0](https://github.com/php-amqp/php-amqp/commit/c5356b0))
- **connection:** Do not use or close connection inherited by forked child process ([#641](https://github.com/php-amqp/php-amqp/issues/641))
- **connection:** Find free channel slots below the used slots count ([#653](https://github.com/php-amqp/php-amqp/issues/653))
- **connection:** Length-prefix strings in the persistent connection key ([#658](https://github.com/php-amqp/php-amqp/issues/658))
- **connection:** Let empty constructor cacert/cert/key override INI defaults ([#715](https://github.com/php-amqp/php-amqp/issues/715))
- **connection:** Parse setSaslMethod() argument into a zend_long ([#649](https://github.com/php-amqp/php-amqp/issues/649))
- **connection:** Release persistent checkout handles and reset RPC timeouts ([6b7d73e](https://github.com/php-amqp/php-amqp/commit/6b7d73e))
- **connection:** Validate TLS, SASL and timeout options ([f2ad239](https://github.com/php-amqp/php-amqp/commit/f2ad239))
- **exchange:** Fail publish when the broker already closed the connection ([#714](https://github.com/php-amqp/php-amqp/issues/714))
- **properties:** Compare unsigned 64 bit header values against ZEND_LONG_MAX ([#664](https://github.com/php-amqp/php-amqp/issues/664))
- **queue:** Avoid double free in AMQPQueue::get() when reading the body fails ([#648](https://github.com/php-amqp/php-amqp/issues/648))
- **queue:** Bounds-check the delivery channel id in AMQPQueue::consume() ([#652](https://github.com/php-amqp/php-amqp/issues/652))
- **queue:** Release the consume callback's return value ([#659](https://github.com/php-amqp/php-amqp/issues/659))
- **queue:** Release the converted message on consume() error paths ([#660](https://github.com/php-amqp/php-amqp/issues/660))
- **queue:** Report broker close reasons received while consuming ([#656](https://github.com/php-amqp/php-amqp/issues/656))
- **queue:** Requeue deliveries buffered for a cancelled consumer instead of throwing ([#671](https://github.com/php-amqp/php-amqp/issues/671))
- **queue:** Validate broker-supplied channel before indexing channel slots ([#657](https://github.com/php-amqp/php-amqp/issues/657))
- **timestamp:** Reject NAN and serialize AMQPTimestamp::MAX portably ([#662](https://github.com/php-amqp/php-amqp/issues/662))
- **transport:** Preserve SIGPIPE handling during publish and teardown ([c84ea39](https://github.com/php-amqp/php-amqp/commit/c84ea39))
- **type:** Keep the integer key buffer alive while it is used ([#663](https://github.com/php-amqp/php-amqp/issues/663))
- Abort requests when serializing headers or arguments throws ([#655](https://github.com/php-amqp/php-amqp/issues/655))
- Build publish headers table after the channel check ([#636](https://github.com/php-amqp/php-amqp/issues/636))
- Fix crash serializing integer-keyed arrays and guard against reentrancy ([#635](https://github.com/php-amqp/php-amqp/issues/635))
- Include verify flag in persistent connection hash key ([#632](https://github.com/php-amqp/php-amqp/issues/632))
- Let setArgument() overwrite arguments and separate the arguments array ([#654](https://github.com/php-amqp/php-amqp/issues/654))
- Make AMQPConnection and AMQPChannel not serializable ([#640](https://github.com/php-amqp/php-amqp/issues/640))
- Populate clusterId on received messages ([#637](https://github.com/php-amqp/php-amqp/issues/637))
- Re-check channel resource between consume iterations ([#634](https://github.com/php-amqp/php-amqp/issues/634))
- Reject TLS client cert/key without a CA certificate ([#633](https://github.com/php-amqp/php-amqp/issues/633))

Full list of changes: https://github.com/php-amqp/php-amqp/compare/v2.2.0...v2.3.0
