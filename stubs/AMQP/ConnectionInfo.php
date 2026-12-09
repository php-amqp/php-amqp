<?php

namespace AMQP;

use SensitiveParameter;
use TypeError;
use ValueError;

/**
 * Immutable description of a broker connection, turned into a Connection by ConnectionPool::connect().
 *
 * Read a setting from its property, derive a copy with a changed setting from the method of the same name:
 *
 *     $info = ConnectionInfo::parse('amqps://user:password@broker.example.org/production?heartbeat=30');
 *     $info = $info->readTimeout(5.0)->connectionName('billing-worker');
 *     echo $info->heartbeatInterval; // 30
 *
 * Settings not given fall back to the amqp.* INI settings.
 */
final readonly class ConnectionInfo
{
    public string $host;

    public int $port;

    public string $vhost;

    public string $login;

    public string $password;

    public float $connectTimeout;

    public float $readTimeout;

    public float $writeTimeout;

    public float $rpcTimeout;

    public int $heartbeatInterval;

    public int $maximumFrameSize;

    public int $maximumChannelCount;

    public ?string $connectionName;

    public SaslMethod $saslMethod;

    public ?string $tlsCaCertificate;

    public bool $tlsDefaultCaCertificates;

    public ?string $tlsClientCertificate;

    public ?string $tlsClientCertificateKey;

    public bool $tlsVerification;

    public bool $persistent;

    private function __construct()
    {
    }

    /**
     * Create connection info, with the given settings keyed by property name.
     *
     *     ConnectionInfo::create(['host' => 'broker.example.org', 'readTimeout' => 5.0]);
     *
     * @param array<string, mixed> $parameters
     *
     * @throws ValueError If a key is unknown or a value is out of range.
     * @throws TypeError If a value has the wrong type.
     */
    public static function create(#[SensitiveParameter] array $parameters = []): static
    {
    }

    /**
     * Create connection info from an AMQP URI, see https://www.rabbitmq.com/docs/uri-spec.
     *
     *     amqp[s]://[login[:password]@]host[:port][/vhost][?parameter=value&...]
     *
     * The amqps scheme defaults to port 5671 and enables TLS with the default CA certificates, unless "cacertfile"
     * is given. Encode a "/" in the vhost as %2F, the vhost named "/" is "/%2F". Without a vhost, the default is used.
     *
     * Supported query parameters: heartbeat, connection_timeout (in milliseconds), channel_max, frame_max,
     * auth_mechanism (plain or external), cacertfile, certfile, keyfile, verify (verify_peer or verify_none),
     * and specific to this extension: read_timeout, write_timeout, rpc_timeout (in seconds), connection_name and
     * persistent (true or false).
     *
     * @throws ValueError If the URI is invalid, a parameter is unknown or a value is out of range.
     */
    public static function parse(#[SensitiveParameter] string $connectionString): static
    {
    }

    /**
     * @throws ValueError If the host is empty or longer than 512 characters.
     */
    public function host(string $host): static
    {
    }

    /**
     * @throws ValueError If the port is not between 1 and 65535.
     */
    public function port(int $port): static
    {
    }

    /**
     * @throws ValueError If the vhost is longer than 512 characters.
     */
    public function vhost(string $vhost): static
    {
    }

    /**
     * @throws ValueError If the login is longer than 1024 characters.
     */
    public function login(string $login): static
    {
    }

    /**
     * @throws ValueError If the password is longer than 1024 characters.
     */
    public function password(#[SensitiveParameter] string $password): static
    {
    }

    /**
     * @param float $connectTimeout In seconds, 0 for no timeout.
     *
     * @throws ValueError If the timeout is negative.
     */
    public function connectTimeout(float $connectTimeout): static
    {
    }

    /**
     * @param float $readTimeout In seconds, 0 for no timeout.
     *
     * @throws ValueError If the timeout is negative.
     */
    public function readTimeout(float $readTimeout): static
    {
    }

    /**
     * @param float $writeTimeout In seconds, 0 for no timeout.
     *
     * @throws ValueError If the timeout is negative.
     */
    public function writeTimeout(float $writeTimeout): static
    {
    }

    /**
     * @param float $rpcTimeout In seconds, 0 for no timeout.
     *
     * @throws ValueError If the timeout is negative.
     */
    public function rpcTimeout(float $rpcTimeout): static
    {
    }

    /**
     * @param int $heartbeatInterval In seconds, 0 to disable heartbeats. The broker may negotiate a different value.
     *
     * @throws ValueError If the interval is out of range.
     */
    public function heartbeatInterval(int $heartbeatInterval): static
    {
    }

    /**
     * @param int $maximumFrameSize In bytes. The broker may negotiate a lower value.
     *
     * @throws ValueError If the size is out of range.
     */
    public function maximumFrameSize(int $maximumFrameSize): static
    {
    }

    /**
     * @param int $maximumChannelCount The broker may negotiate a lower value.
     *
     * @throws ValueError If the count is not between 1 and PHP_AMQP_MAX_CHANNELS.
     */
    public function maximumChannelCount(int $maximumChannelCount): static
    {
    }

    /**
     * @param string|null $connectionName Shown in the management UI of the broker.
     */
    public function connectionName(?string $connectionName): static
    {
    }

    public function saslMethod(SaslMethod $saslMethod): static
    {
    }

    /**
     * @param string|null $tlsCaCertificate Path to the CA certificate in PEM format, enables TLS.
     */
    public function tlsCaCertificate(?string $tlsCaCertificate): static
    {
    }

    /**
     * @param bool $tlsDefaultCaCertificates Verify the broker with the CA certificates of the system, enables TLS.
     *                                       Requires librabbitmq 0.14.0 or later.
     */
    public function tlsDefaultCaCertificates(bool $tlsDefaultCaCertificates): static
    {
    }

    /**
     * @param string|null $tlsClientCertificate Path to the client certificate in PEM format.
     */
    public function tlsClientCertificate(?string $tlsClientCertificate): static
    {
    }

    /**
     * @param string|null $tlsClientCertificateKey Path to the client key in PEM format.
     */
    public function tlsClientCertificateKey(?string $tlsClientCertificateKey): static
    {
    }

    /**
     * @param bool $tlsVerification Verify the certificate and host name of the broker.
     */
    public function tlsVerification(bool $tlsVerification): static
    {
    }

    /**
     * @param bool $persistent Keep the connection open after the request, for reuse by later requests of the same process.
     */
    public function persistent(bool $persistent): static
    {
    }
}
