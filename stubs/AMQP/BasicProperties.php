<?php

namespace AMQP;

/**
 * stub class representing AMQP\BasicProperties from pecl-amqp
 */
readonly class BasicProperties
{
    private ?string $contentType;

    private ?string $contentEncoding;

    private int $deliveryMode;

    private int $priority;

    private ?string $correlationId;

    private ?string $replyTo;

    private ?string $expiration;

    private ?string $messageId;

    private ?int $timestamp;

    private ?string $type;

    private ?string $userId;

    private ?string $appId;

    private ?string $clusterId;

    public function __construct(
        ?string $contentType = null,
        ?string $contentEncoding = null,
        array $headers = [],
        DeliveryMode|int $deliveryMode = DeliveryMode::Transient,
        int $priority = 0,
        ?string $correlationId = null,
        ?string $replyTo = null,
        ?string $expiration = null,
        ?string $messageId = null,
        ?int $timestamp = null,
        ?string $type = null,
        ?string $userId = null,
        ?string $appId = null,
        ?string $clusterId = null
    ) {
    }

    /**
     * Get the message content type.
     *
     * @return string|null The content type of the message.
     */
    public function getContentType(): ?string
    {
    }

    /**
     * Get the content encoding of the message.
     *
     * @return string|null The content encoding of the message.
     */
    public function getContentEncoding(): ?string
    {
    }

    /**
     * Get the headers of the message.
     *
     * Converts the header table to PHP values on every call, which loses the AMQP types. Use getHeaderTable() to
     * keep them.
     *
     * @return array An array of key value pairs associated with the message.
     *
     * @throws Exceptions\Exception If the headers nest deeper than amqp.deserialization_depth.
     * @throws Exceptions\ValueException If a value cannot be represented, e.g. a decimal on 32-bit PHP.
     */
    public function getHeaders(): array
    {
    }

    /**
     * Get the headers of the message with their AMQP types.
     *
     * Received headers keep the types and exact values they arrived with, so publishing the table forwards them
     * unchanged. Headers passed to the constructor have the types publishing them would give them.
     *
     * @throws Exceptions\ValueException If a received value cannot be represented, e.g. a decimal on 32-bit PHP.
     */
    public function getHeaderTable(): Values\HeaderTable
    {
    }

    /**
     * Get the delivery mode of the message.
     *
     * @return int The delivery mode of the message.
     */
    public function getDeliveryMode(): int
    {
    }

    /**
     * Get the priority of the message.
     *
     * @return int The message priority.
     */
    public function getPriority(): int
    {
    }

    /**
     * Get the message correlation id.
     *
     * @return string|null The correlation id of the message.
     */
    public function getCorrelationId(): ?string
    {
    }

    /**
     * Get the reply-to address of the message.
     *
     * @return string|null The contents of the reply to field.
     */
    public function getReplyTo(): ?string
    {
    }

    /**
     * Get the expiration of the message.
     *
     * @return string|null The message expiration.
     */
    public function getExpiration(): ?string
    {
    }

    /**
     * Get the message id of the message.
     *
     * @return string|null The message id
     */
    public function getMessageId(): ?string
    {
    }

    /**
     * Get the timestamp of the message.
     *
     * @return int|null The message timestamp.
     */
    public function getTimestamp(): ?int
    {
    }

    /**
     * Get the message type.
     *
     * @return string|null The message type.
     */
    public function getType(): ?string
    {
    }

    /**
     * Get the message user id.
     *
     * @return string|null The message user id.
     */
    public function getUserId(): ?string
    {
    }

    /**
     * Get the application id of the message.
     *
     * @return string|null The application id of the message.
     */
    public function getAppId(): ?string
    {
    }

    /**
     * Get the cluster id of the message.
     *
     * @return string|null The cluster id of the message.
     */
    public function getClusterId(): ?string
    {
    }

    /**
     * Writes the properties under their plain names. Properties added by subclasses are written as PHP writes them.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
    }

    /**
     * Restores the properties, also from data serialized by 2.x under the deprecated class name.
     *
     * Calls __wakeup() of a subclass afterwards, unless the subclass overrides __unserialize(). Unlike with __wakeup()
     * on its own, objects of the extension containing this one, directly or through other objects, are not restored yet.
     *
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
    }
}
