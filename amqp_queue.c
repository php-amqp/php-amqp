/*
  +----------------------------------------------------------------------+
  | PHP Version 5                                                        |
  +----------------------------------------------------------------------+
  | Copyright (c) 1997-2007 The PHP Group                                |
  +----------------------------------------------------------------------+
  | This source file is subject to version 3.01 of the PHP license,      |
  | that is bundled with this package in the file LICENSE, and is        |
  | available through the world-wide-web at the following url:           |
  | http://www.php.net/license/3_01.txt                                  |
  | If you did not receive a copy of the PHP license and are unable to   |
  | obtain it through the world-wide-web, please send a note to          |
  | license@php.net so we can mail you a copy immediately.               |
  +----------------------------------------------------------------------+
  | Author: Alexandre Kalendarev akalend@mail.ru Copyright (c) 2009-2010 |
  | Lead:                                                                |
  | - Pieter de Zwart                                                    |
  | Maintainers:                                                         |
  | - Brad Rodriguez                                                     |
  | - Jonathan Tansavatdi                                                |
  +----------------------------------------------------------------------+
*/
#ifdef HAVE_CONFIG_H
    #include "config.h"
#endif

#include "php.h"
#include "php_ini.h"
#include "zend_exceptions.h"

#ifdef PHP_WIN32
    #include <stdint.h>
    #include "win32/signal.h"
#else
    #include <signal.h>
    #include <stdint.h>
#endif
#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
    #include <rabbitmq-c/framing.h>
#else
    #include <amqp.h>
    #include <amqp_framing.h>
#endif

#ifdef PHP_WIN32
    #include "win32/unistd.h"
#else
    #include <unistd.h>
#endif

#include "php_amqp.h"
#include "amqp_deprecated_aliases.h"
#include "amqp_envelope.h"
#include "amqp_envelope_exception.h"
#include "amqp_connection.h"
#include "amqp_channel.h"
#include "amqp_connection.h"
#include "amqp_envelope.h"
#include "amqp_queue.h"
#include "amqp_flags.h"
#include "amqp_type.h"
#include "amqp_value.h"
#include "amqp_decimal.h"
#include "amqp_timestamp.h"

zend_class_entry *amqp_queue_class_entry;
zend_class_entry *amqp_queue_legacy_class_entry;

/* The class declaring the private properties of a queue, also for subclasses */
static zend_always_inline zend_class_entry *php_amqp_queue_class(zval *queue)
{
    return instanceof_function(Z_OBJCE_P(queue), amqp_queue_legacy_class_entry) ? amqp_queue_legacy_class_entry
                                                                                : amqp_queue_class_entry;
}
#define this_ce php_amqp_queue_class(getThis())

/* Queue names may contain any byte, so pass their length rather than relying on NUL termination */
#define PHP_AMQP_QUEUE_NAME_BYTES()                                                                                    \
    (PHP_AMQP_READ_THIS_PROP_STRLEN("name") ? php_amqp_type_char_to_amqp_long(                                         \
                                                  PHP_AMQP_READ_THIS_PROP_STR("name"),                                 \
                                                  PHP_AMQP_READ_THIS_PROP_STRLEN("name")                               \
                                              )                                                                        \
                                            : amqp_empty_bytes)

static void php_amqp_consumer_tag_add(HashTable **tags, amqp_bytes_t tag)
{
    if (!*tags) {
        ALLOC_HASHTABLE(*tags);
        zend_hash_init(*tags, 0, NULL, NULL, 0);
    }

    zend_hash_str_add_empty_element(*tags, (const char *) tag.bytes, tag.len);
}

static bool php_amqp_consumer_tag_del(HashTable *tags, amqp_bytes_t tag)
{
    return tags && zend_hash_str_del(tags, (const char *) tag.bytes, tag.len) == SUCCESS;
}

static bool php_amqp_consumer_tag_exists(HashTable *tags, amqp_bytes_t tag)
{
    return tags && zend_hash_str_exists(tags, (const char *) tag.bytes, tag.len);
}

/* {{{ proto AMQPQueue::__construct(AMQPChannel channel)
AMQPQueue constructor
*/
static PHP_METHOD(amqp_queue_class, __construct)
{
    zval rv;

    zval arguments;

    zval *channelObj;
    amqp_channel_resource *channel_resource;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "O", &channelObj, amqp_channel_class_entry) == FAILURE) {
        RETURN_THROWS();
    }

    ZVAL_UNDEF(&arguments);
    array_init(&arguments);
    zend_update_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("arguments"), &arguments);
    zval_ptr_dtor(&arguments);

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(channelObj);
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not create queue.");

    zend_update_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("channel"), channelObj);
    zend_update_property(
        this_ce,
        Z_OBJ_P(getThis()),
        ZEND_STRL("connection"),
        PHP_AMQP_READ_OBJ_PROP(amqp_channel_class_entry, channelObj, "connection")
    );
}
/* }}} */


/* {{{ proto AMQPQueue::getName()
Get the queue name */
static PHP_METHOD(amqp_queue_class, getName)
{
    zval rv;

    PHP_AMQP_NOPARAMS()

    if (PHP_AMQP_READ_THIS_PROP_STRLEN("name") > 0) {
        PHP_AMQP_RETURN_THIS_PROP("name");
    } else {
        RETURN_NULL();
    }
}
/* }}} */


/* {{{ proto AMQPQueue::setName(string name)
Set the queue name */
static PHP_METHOD(amqp_queue_class, setName)
{
    char *name = NULL;
    size_t name_len = 0;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s", &name, &name_len) == FAILURE) {
        RETURN_THROWS();
    }

    if (name_len < 1 || name_len > 255) {
        /* Verify that the name is not null and not an empty string */
        zend_throw_exception(
            amqp_queue_exception_class_entry,
            "Invalid queue name given, must be between 1 and 255 characters long.",
            0
        );
        return;
    }

    /* Set the queue name */
    zend_update_property_stringl(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("name"), name, name_len);
}
/* }}} */


/* {{{ proto AMQP\Queue::getFlags()
Get the queue parameters */
static zend_long php_amqp_queue_flags(INTERNAL_FUNCTION_PARAMETERS)
{
    zval rv;

    zend_long flags = AMQP_NOPARAM;

    if (PHP_AMQP_READ_THIS_PROP_BOOL("passive")) {
        flags |= AMQP_PASSIVE;
    }

    if (PHP_AMQP_READ_THIS_PROP_BOOL("durable")) {
        flags |= AMQP_DURABLE;
    }

    if (PHP_AMQP_READ_THIS_PROP_BOOL("exclusive")) {
        flags |= AMQP_EXCLUSIVE;
    }

    if (PHP_AMQP_READ_THIS_PROP_BOOL("autoDelete")) {
        flags |= AMQP_AUTODELETE;
    }

    return flags;
}

static PHP_METHOD(amqp_queue_class, getFlags)
{
    PHP_AMQP_NOPARAMS()

    php_amqp_flags_from_long(return_value, php_amqp_queue_flags(INTERNAL_FUNCTION_PARAM_PASSTHRU));
}

static PHP_METHOD(amqp_queue_legacy_class, getFlags)
{
    PHP_AMQP_NOPARAMS()

    RETURN_LONG(php_amqp_queue_flags(INTERNAL_FUNCTION_PARAM_PASSTHRU));
}
/* }}} */


/* {{{ proto AMQP\Queue::setFlags(AMQP\Flags\QueueFlags flags)
Set the queue parameters */
static void php_amqp_queue_set_flags(INTERNAL_FUNCTION_PARAMETERS, zend_long flags)
{
    flags = flags & PHP_AMQP_QUEUE_FLAGS;

    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("passive"), IS_PASSIVE(flags));
    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("durable"), IS_DURABLE(flags));
    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("exclusive"), IS_EXCLUSIVE(flags));
    zend_update_property_bool(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("autoDelete"), IS_AUTODELETE(flags));
}

static PHP_METHOD(amqp_queue_class, setFlags)
{
    zval *flags = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|O", &flags, amqp_queue_flags_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_set_flags(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM
    );
}

static PHP_METHOD(amqp_queue_legacy_class, setFlags)
{
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l!", &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_set_flags(INTERNAL_FUNCTION_PARAM_PASSTHRU, flags);
}
/* }}} */


/* {{{ proto AMQPQueue::getArgument(string key)
Get the queue argument referenced by key */
static PHP_METHOD(amqp_queue_class, getArgument)
{
    zval rv;
    zval *tmp = NULL;
    char *key;
    size_t key_len;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s", &key, &key_len) == FAILURE) {
        RETURN_THROWS();
    }

    if ((tmp = zend_hash_str_find(PHP_AMQP_READ_THIS_PROP_ARR("arguments"), key, key_len)) == NULL) {
        zend_throw_exception_ex(amqp_queue_exception_class_entry, 0, "The argument \"%s\" does not exist", key);
        return;
    }

    RETURN_ZVAL(tmp, 1, 0);
}
/* }}} */

/* {{{ proto AMQPQueue::hasArgument(string key) */
static PHP_METHOD(amqp_queue_class, hasArgument)
{
    zval rv;

    char *key;
    size_t key_len;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s", &key, &key_len) == FAILURE) {
        RETURN_THROWS();
    }

    RETURN_BOOL(zend_hash_str_find(PHP_AMQP_READ_THIS_PROP_ARR("arguments"), key, key_len) != NULL);
}
/* }}} */


/* {{{ proto AMQPQueue::getArguments
Get the queue arguments */
static PHP_METHOD(amqp_queue_class, getArguments)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("arguments");
}
/* }}} */

/* {{{ proto AMQPQueue::setArguments(array args)
Overwrite all queue arguments with given args */
static PHP_METHOD(amqp_queue_class, setArguments)
{
    zval *zvalArguments;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "a/", &zvalArguments) == FAILURE) {
        RETURN_THROWS();
    }

    zend_update_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("arguments"), zvalArguments);
}
/* }}} */


/* {{{ proto AMQPQueue::setArgument(key, value)
Get the queue name */
static PHP_METHOD(amqp_queue_class, setArgument)
{
    zval rv;

    char *key = NULL;
    size_t key_len = 0;
    zval *value = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "sz", &key, &key_len, &value) == FAILURE) {
        RETURN_THROWS();
    }

    switch (Z_TYPE_P(value)) {
        case IS_OBJECT:
            if (!instanceof_function(Z_OBJCE_P(value), amqp_timestamp_class_entry) &&
                !instanceof_function(Z_OBJCE_P(value), amqp_decimal_class_entry) &&
                !instanceof_function(Z_OBJCE_P(value), amqp_value_class_entry)) {
                goto err;
            }
            // Intentional fall-through
        case IS_NULL:
        case IS_TRUE:
        case IS_FALSE:
        case IS_LONG:
        case IS_DOUBLE:
        case IS_STRING:
        case IS_ARRAY:
            Z_TRY_ADDREF_P(value);
            zend_hash_str_update(PHP_AMQP_READ_THIS_PROP_ARR_SEPARATED("arguments"), key, key_len, value);
            break;
        default:
        err:
            zend_throw_exception(
                amqp_queue_exception_class_entry,
                "The value parameter must be of type bool, int, double, string, null, array, AMQP\\Values\\Timestamp, "
                "AMQP\\Values\\Decimal, or an implementation of AMQP\\Values\\Value.",
                0
            );
            return;
    }
}
/* }}} */


/* {{{ proto AMQPQueue::removeArgument(key)
Get the queue name */
static PHP_METHOD(amqp_queue_class, removeArgument)
{
    zval rv;

    char *key = NULL;
    size_t key_len = 0;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "s", &key, &key_len) == FAILURE) {
        RETURN_THROWS();
    }

    if (zend_hash_str_exists_ind(PHP_AMQP_READ_THIS_PROP_ARR("arguments"), key, key_len)) {
        zend_hash_str_del_ind(PHP_AMQP_READ_THIS_PROP_ARR_SEPARATED("arguments"), key, key_len);
    }
}
/* }}} */

/* {{{ proto int AMQPQueue::declareQueue();
declare queue
*/
static PHP_METHOD(amqp_queue_class, declareQueue)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    amqp_table_t *arguments;
    zend_long message_count;

    PHP_AMQP_NOPARAMS()

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not declare queue.");

    arguments = php_amqp_type_convert_zval_to_amqp_table(
        PHP_AMQP_READ_THIS_PROP("arguments"),
        PHP_AMQP_READ_THIS_PROP("channel"),
        channel_resource->generation
    );
    if (!arguments) {
        RETURN_THROWS();
    }

    amqp_queue_declare_ok_t *r = amqp_queue_declare(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        PHP_AMQP_QUEUE_NAME_BYTES(),
        PHP_AMQP_READ_THIS_PROP_BOOL("passive"),
        PHP_AMQP_READ_THIS_PROP_BOOL("durable"),
        PHP_AMQP_READ_THIS_PROP_BOOL("exclusive"),
        PHP_AMQP_READ_THIS_PROP_BOOL("autoDelete"),
        *arguments
    );

    php_amqp_type_free_amqp_table(arguments);

    if (!r) {
        amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    message_count = r->message_count;

    /* Set the queue name, in case it is an autogenerated queue name */
    zend_update_property_stringl(
        this_ce,
        Z_OBJ_P(getThis()),
        ZEND_STRL("name"),
        (const char *) r->queue.bytes,
        r->queue.len
    );

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);

    RETURN_LONG(message_count);
}
/* }}} */


/* {{{ proto int AMQPQueue::bind(string exchangeName, [string routingKey, array arguments]);
bind queue to exchange by routing key
*/
static PHP_METHOD(amqp_queue_class, bind)
{
    zval rv;

    zval *zvalArguments = NULL;

    amqp_channel_resource *channel_resource;

    char *exchange_name;
    size_t exchange_name_len;
    char *keyname = NULL;
    size_t keyname_len = 0;

    amqp_table_t *arguments = NULL;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "s|s!a",
            &exchange_name,
            &exchange_name_len,
            &keyname,
            &keyname_len,
            &zvalArguments
        ) == FAILURE) {
        RETURN_THROWS();
    }

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not bind queue.");

    if (zvalArguments) {
        arguments = php_amqp_type_convert_zval_to_amqp_table(
            zvalArguments,
            PHP_AMQP_READ_THIS_PROP("channel"),
            channel_resource->generation
        );
        if (!arguments) {
            RETURN_THROWS();
        }
    }

    amqp_queue_bind(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        PHP_AMQP_QUEUE_NAME_BYTES(),
        (exchange_name_len > 0 ? amqp_cstring_bytes(exchange_name) : amqp_empty_bytes),
        (keyname_len > 0 ? amqp_cstring_bytes(keyname) : amqp_empty_bytes),
        (arguments ? *arguments : amqp_empty_table)
    );

    if (arguments) {
        php_amqp_type_free_amqp_table(arguments);
    }

    amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_queue_exception_class_entry);
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        RETURN_THROWS();
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */


/* {{{ proto int AMQPQueue::get([bit flags=AMQP_NOPARAM]);
read messages from queue
return array (messages)
*/
static void php_amqp_queue_get(INTERNAL_FUNCTION_PARAMETERS, zend_long flags)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    zval message;

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not get messages from queue.");

    amqp_rpc_reply_t res = amqp_basic_get(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        PHP_AMQP_QUEUE_NAME_BYTES(),
        (AMQP_AUTOACK & flags) ? 1 : 0
    );

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_queue_exception_class_entry);
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    if (AMQP_BASIC_GET_EMPTY_METHOD == res.reply.id) {
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        RETURN_NULL();
    }

    assert(AMQP_BASIC_GET_OK_METHOD == res.reply.id);

    /* Fill the envelope from response */
    amqp_basic_get_ok_t *get_ok_method = res.reply.decoded;

    amqp_envelope_t envelope;

    envelope.channel = channel_resource->channel_id;
    envelope.consumer_tag = amqp_empty_bytes;
    envelope.delivery_tag = get_ok_method->delivery_tag;
    envelope.redelivered = get_ok_method->redelivered;
    envelope.exchange = amqp_bytes_malloc_dup(get_ok_method->exchange);
    envelope.routing_key = amqp_bytes_malloc_dup(get_ok_method->routing_key);

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);

    res = amqp_read_message(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        &envelope.message,
        0
    );

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_queue_exception_class_entry);
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        /* amqp_read_message() already released the message on failure, destroying the envelope would free it twice */
        amqp_bytes_free(envelope.exchange);
        amqp_bytes_free(envelope.routing_key);
        return;
    }

    ZVAL_UNDEF(&message);

    convert_amqp_envelope_to_zval(&envelope, &message);

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
    amqp_destroy_envelope(&envelope);

    RETVAL_ZVAL(&message, 1, 0);
    zval_ptr_dtor(&message);
}

static PHP_METHOD(amqp_queue_class, get)
{
    zval *flags = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|O", &flags, amqp_get_flags_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_get(INTERNAL_FUNCTION_PARAM_PASSTHRU, flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM);
}

static PHP_METHOD(amqp_queue_legacy_class, get)
{
    zend_long flags = zend_ini_long_literal("amqp.auto_ack") ? AMQP_AUTOACK : AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|l!", &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_get(INTERNAL_FUNCTION_PARAM_PASSTHRU, flags);
}
/* }}} */


/* {{{ proto array AMQPQueue::consume([callback, flags = <bitmask>, consumer_tag]);
consume the message
*/
static void php_amqp_queue_consume(
    INTERNAL_FUNCTION_PARAMETERS,
    zend_fcall_info fci,
    zend_fcall_info_cache fci_cache,
    zend_long flags,
    char *consumer_tag,
    size_t consumer_tag_len
)
{
    zval rv;

    zval current_channel_zv;

    zval *current_queue_zv = NULL;

    amqp_channel_resource *channel_resource;
    amqp_channel_resource *current_channel_resource;

    amqp_table_t *arguments;

    zval *channel_zv = PHP_AMQP_READ_THIS_PROP("channel");
    if (EG(exception)) {
        RETURN_THROWS();
    }
    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(channel_zv);
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not get channel.");
    uint64_t generation = channel_resource->generation;

    zval *consumers = zend_read_property(amqp_channel_class_entry, Z_OBJ_P(channel_zv), ZEND_STRL("consumers"), 0, &rv);

    if (IS_ARRAY != Z_TYPE_P(consumers)) {
        zend_throw_exception(
            amqp_queue_exception_class_entry,
            "Invalid channel consumers, forgot to call channel constructor?",
            0
        );
        RETURN_THROWS();
    }

    amqp_channel_object *channel = PHP_AMQP_GET_CHANNEL(channel_zv);


    if (!(AMQP_JUST_CONSUME & flags)) {
        /* Set up the consume loop */
        arguments = php_amqp_type_convert_zval_to_amqp_table(
            PHP_AMQP_READ_THIS_PROP("arguments"),
            PHP_AMQP_READ_THIS_PROP("channel"),
            channel_resource->generation
        );
        if (!arguments) {
            RETURN_THROWS();
        }

        amqp_basic_consume_ok_t *r = amqp_basic_consume(
            channel_resource->connection_resource->connection_state,
            channel_resource->channel_id,
            PHP_AMQP_QUEUE_NAME_BYTES(),
            (consumer_tag_len > 0 ? amqp_cstring_bytes(consumer_tag) : amqp_empty_bytes), /* Consumer tag */
            (AMQP_NOLOCAL & flags) ? 1 : 0,                                               /* No local */
            (AMQP_AUTOACK & flags) ? 1 : 0,                                               /* no_ack, aka AUTOACK */
            PHP_AMQP_READ_THIS_PROP_BOOL("exclusive"),
            *arguments
        );

        php_amqp_type_free_amqp_table(arguments);

        if (!r) {
            amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

            php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

            zend_throw_exception(amqp_queue_exception_class_entry, PHP_AMQP_G(error_message), PHP_AMQP_G(error_code));
            php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
            RETURN_THROWS();
        }

        char *key;
        key = estrndup((char *) r->consumer_tag.bytes, (unsigned) r->consumer_tag.len);

        if (zend_hash_str_find(Z_ARRVAL_P(consumers), key, r->consumer_tag.len) != NULL) {
            // This should never happen as AMQP server guarantees that consumer tag is unique within channel
            zend_throw_exception(amqp_exception_class_entry, "Duplicate consumer tag", 0);
            efree(key);
            RETURN_THROWS();
        }

        zval tmp;

        ZVAL_UNDEF(&tmp);
        ZVAL_COPY(&tmp, getThis());

        zend_hash_str_add(Z_ARRVAL_P(consumers), key, r->consumer_tag.len, &tmp);
        efree(key);

        if (!(AMQP_AUTOACK & flags)) {
            php_amqp_consumer_tag_add(&channel->ack_consumers, r->consumer_tag);
        }

        /* Set the consumer tag name, in case it is an autogenerated consumer tag name */
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(getThis()),
            ZEND_STRL("consumerTag"),
            (const char *) r->consumer_tag.bytes,
            (size_t) r->consumer_tag.len
        );
    }

    if (!ZEND_FCI_INITIALIZED(fci)) {
        /* Callback not set, we have nothing to do - real consuming may happen later */
        return;
    }

    struct timeval tv = {0};
    struct timeval *tv_ptr = &tv;

    /* With AMQP_NB_CONSUME the zero timeval only bounds the wait for the next basic.deliver frame. Once a delivery
     * started, librabbitmq reads its header and body frames to completion. */
    if (!(AMQP_NB_CONSUME & flags)) {
        double read_timeout = channel_resource->connection_resource->read_timeout;

        if (read_timeout > 0) {
            tv.tv_sec = (long int) read_timeout;
            tv.tv_usec = (long int) ((read_timeout - tv.tv_sec) * 1000000);
        } else {
            tv_ptr = NULL;
        }
    }

    while (1) {
        /* The consume callback below runs userland code that may close the channel
         * (clearing connection_resource); bail before dereferencing it again. */
        channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(channel_zv);
        if (!channel_resource || channel_resource->generation != generation || !channel_resource->connection_resource) {
            zend_throw_exception(
                amqp_queue_exception_class_entry,
                "Channel was disconnected during the consume callback.",
                0
            );
            return;
        }

        /* Initialize the message */
        zval message;

        amqp_envelope_t envelope;

        /* The callback may have forked: a child returning into this loop must not read from the parent's socket */
        PHP_AMQP_VERIFY_CONNECTION_OWNER(
            channel_resource->connection_resource,
            "Could not consume messages from queue."
        );

        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);

        /* Deliveries of a cancelled consumer only ever come from the local frame queue, see cancel() */
        if (channel->cancelled_consumers &&
            !amqp_frames_enqueued(channel_resource->connection_resource->connection_state)) {
            zend_hash_clean(channel->cancelled_consumers);
        }

        amqp_rpc_reply_t res =
            amqp_consume_message(channel_resource->connection_resource->connection_state, &envelope, tv_ptr, 0);

        if (AMQP_RESPONSE_NORMAL != res.reply_type) {

            if (AMQP_RESPONSE_LIBRARY_EXCEPTION == res.reply_type) {

                // Special case consumer timeout: do not close connection but end consumption
                if (AMQP_STATUS_TIMEOUT == res.library_error) {
                    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);

                    // In non-blocking mode, no pending delivery is the expected way to end consumption
                    if (!(AMQP_NB_CONSUME & flags)) {
                        zend_throw_exception(amqp_queue_exception_class_entry, "Consumer timeout exceed", 0);
                    }
                    return;
                }

                // Handle a potentially recoverable error
                if (AMQP_STATUS_UNEXPECTED_STATE == res.library_error) {
                    int status = php_amqp_connection_resource_error_advanced(res, &PHP_AMQP_G(error_message), channel);
                    if (EG(exception)) {
                        return;
                    }
                    if (status >= PHP_AMQP_RESOURCE_RESPONSE_OK) {
                        continue;
                    }
                }
            }

            /* Other library errors carry no message yet, without this the exception would get a stale or empty one */
            if (AMQP_RESPONSE_LIBRARY_EXCEPTION == res.reply_type &&
                AMQP_STATUS_UNEXPECTED_STATE != res.library_error) {
                php_amqp_error_advanced(
                    res,
                    &PHP_AMQP_G(error_message),
                    channel_resource->connection_resource,
                    channel_resource,
                    0
                );
            }

            /* Mark connection resource as closed to prevent sending any further requests */
            channel_resource->connection_resource->is_connected = '\0';
            php_amqp_disconnect_force(channel_resource->connection_resource);
            php_amqp_zend_throw_exception_short(res, amqp_queue_exception_class_entry);
            php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);

            RETURN_THROWS();
        }

        // The channel comes from the broker, validate it before using it as a slot index
        if (envelope.channel == 0 || envelope.channel > channel_resource->connection_resource->max_slots) {
            zend_throw_exception_ex(
                amqp_queue_exception_class_entry,
                0,
                "Received delivery on invalid channel %d",
                envelope.channel
            );
            amqp_destroy_envelope(&envelope);

            /* Broker violated the protocol, the connection cannot be trusted anymore */
            channel_resource->connection_resource->is_connected = '\0';
            php_amqp_disconnect_force(channel_resource->connection_resource);
            php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);

            RETURN_THROWS();
        }

        ZVAL_UNDEF(&message);
        convert_amqp_envelope_to_zval(&envelope, &message);

        /* The channel id comes from the broker, only trust it within the negotiated range */
        if (envelope.channel > 0 && envelope.channel <= channel_resource->connection_resource->max_slots) {
            current_channel_resource = channel_resource->connection_resource->slots[envelope.channel - 1];
        } else {
            current_channel_resource = NULL;
        }

        if (!current_channel_resource) {
            // This should never happen, but just in case
            php_amqp_zend_throw_exception(
                res,
                amqp_queue_exception_class_entry,
                "Orphaned channel. Please, report a bug.",
                0
            );
            zval_ptr_dtor(&message);
            amqp_destroy_envelope(&envelope);
            break;
        }

        ZVAL_UNDEF(&current_channel_zv);
        ZVAL_OBJ(&current_channel_zv, &current_channel_resource->parent->zo);

        consumers =
            zend_read_property(amqp_channel_class_entry, Z_OBJ_P(&current_channel_zv), ZEND_STRL("consumers"), 0, &rv);

        if (IS_ARRAY != Z_TYPE_P(consumers)) {
            zend_throw_exception(
                amqp_queue_exception_class_entry,
                "Invalid channel consumers, forgot to call channel constructor?",
                0
            );
            zval_ptr_dtor(&message);
            amqp_destroy_envelope(&envelope);
            break;
        }

        char *key;
        key = estrndup((char *) envelope.consumer_tag.bytes, (unsigned) envelope.consumer_tag.len);

        if ((current_queue_zv = zend_hash_str_find(Z_ARRVAL_P(consumers), key, envelope.consumer_tag.len)) == NULL &&
            php_amqp_consumer_tag_exists(
                current_channel_resource->parent->cancelled_consumers,
                envelope.consumer_tag
            )) {
            /* Buffered before the consumer was cancelled: hand it back to the broker like a channel close would */
            int status = amqp_basic_reject(
                channel_resource->connection_resource->connection_state,
                envelope.channel,
                envelope.delivery_tag,
                1
            );

            zval_ptr_dtor(&message);
            amqp_destroy_envelope(&envelope);
            efree(key);

            if (status != AMQP_STATUS_OK) {
                /* Emulate library error */
                amqp_rpc_reply_t reject_res;
                reject_res.reply_type = AMQP_RESPONSE_LIBRARY_EXCEPTION;
                reject_res.library_error = status;

                php_amqp_error(
                    reject_res,
                    &PHP_AMQP_G(error_message),
                    channel_resource->connection_resource,
                    channel_resource
                );
                php_amqp_zend_throw_exception(
                    reject_res,
                    amqp_queue_exception_class_entry,
                    PHP_AMQP_G(error_message),
                    PHP_AMQP_G(error_code)
                );
                break;
            }

            continue;
        }

        if (current_queue_zv == NULL) {
            zval exception;
            ZVAL_UNDEF(&exception);
            object_init_ex(&exception, amqp_envelope_exception_class_entry);
            zend_update_property_string(
                zend_ce_exception,
                Z_OBJ_P(&exception),
                ZEND_STRL("message"),
                "Orphaned envelope"
            );
            zend_update_property(
                amqp_envelope_exception_class_entry,
                Z_OBJ_P(&exception),
                ZEND_STRL("envelope"),
                &message
            );

            zend_throw_exception_object(&exception);

            zval_ptr_dtor(&message);

            amqp_destroy_envelope(&envelope);
            efree(key);
            break;
        }

        efree(key);
        amqp_destroy_envelope(&envelope);

        /* Make the callback */
        zval params;
        zval retval;

        /* Build the parameter array */
        ZVAL_UNDEF(&params);
        array_init(&params);

        /* Dump it into the params array */
        add_index_zval(&params, 0, &message);
        Z_ADDREF_P(&message);

        /* Add a pointer to the queue: */
        add_index_zval(&params, 1, current_queue_zv);
        Z_ADDREF_P(current_queue_zv);


        /* Convert everything to be callable */
        zend_fcall_info_args(&fci, &params);
        /* Initialize the return value pointer */

        ZVAL_UNDEF(&retval);
        fci.retval = &retval;

        zend_call_function(&fci, &fci_cache);

        /* Check if user land function wants to bail */
        bool bail = EG(exception) || Z_TYPE_P(&retval) == IS_FALSE;

        /* Clean up our mess */
        zend_fcall_info_args_clear(&fci, 1);
        zval_ptr_dtor(&params);
        zval_ptr_dtor(&message);
        zval_ptr_dtor(&retval);

        if (bail || EG(exception)) {
            break;
        }
    }
}

static PHP_METHOD(amqp_queue_class, consume)
{
    zend_fcall_info fci = empty_fcall_info;
    zend_fcall_info_cache fci_cache = empty_fcall_info_cache;
    zval *flags = NULL;
    char *consumer_tag = NULL;
    size_t consumer_tag_len = 0;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "|f!Os!",
            &fci,
            &fci_cache,
            &flags,
            amqp_consume_flags_interface,
            &consumer_tag,
            &consumer_tag_len
        ) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_consume(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        fci,
        fci_cache,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM,
        consumer_tag,
        consumer_tag_len
    );
}

static PHP_METHOD(amqp_queue_legacy_class, consume)
{
    zend_fcall_info fci = empty_fcall_info;
    zend_fcall_info_cache fci_cache = empty_fcall_info_cache;
    char *consumer_tag = NULL;
    size_t consumer_tag_len = 0;
    zend_long flags = zend_ini_long_literal("amqp.auto_ack") ? AMQP_AUTOACK : AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "|f!l!s!",
            &fci,
            &fci_cache,
            &flags,
            &flags_is_null,
            &consumer_tag,
            &consumer_tag_len
        ) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_consume(INTERNAL_FUNCTION_PARAM_PASSTHRU, fci, fci_cache, flags, consumer_tag, consumer_tag_len);
}
/* }}} */


/* {{{ proto int AMQPQueue::ack(long deliveryTag, [bit flags=AMQP_NOPARAM]);
	acknowledge the message
*/
static void php_amqp_queue_ack(INTERNAL_FUNCTION_PARAMETERS, zend_long deliveryTag, zend_long flags)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not ack message.");

    /* NOTE: basic.ack is asynchronous and thus will not indicate failure if something goes wrong on the broker */
    int status = amqp_basic_ack(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        (uint64_t) deliveryTag,
        (AMQP_MULTIPLE & flags) ? 1 : 0
    );

    if (status != AMQP_STATUS_OK) {
        /* Emulate library error */
        amqp_rpc_reply_t res;
        res.reply_type = AMQP_RESPONSE_LIBRARY_EXCEPTION;
        res.library_error = status;

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }
}

static PHP_METHOD(amqp_queue_class, ack)
{
    zend_long deliveryTag = 0;
    zval *flags = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l|O", &deliveryTag, &flags, amqp_ack_flags_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_ack(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        deliveryTag,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM
    );
}

static PHP_METHOD(amqp_queue_legacy_class, ack)
{
    zend_long deliveryTag = 0;
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l|l!", &deliveryTag, &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_ack(INTERNAL_FUNCTION_PARAM_PASSTHRU, deliveryTag, flags);
}
/* }}} */


/* {{{ proto int AMQPQueue::nack(long deliveryTag, [bit flags=AMQP_NOPARAM]);
	acknowledge the message
*/
static void php_amqp_queue_nack(INTERNAL_FUNCTION_PARAMETERS, zend_long deliveryTag, zend_long flags)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not nack message.");

    /* NOTE: basic.nack is asynchronous and thus will not indicate failure if something goes wrong on the broker */
    int status = amqp_basic_nack(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        (uint64_t) deliveryTag,
        (AMQP_MULTIPLE & flags) ? 1 : 0,
        (AMQP_REQUEUE & flags) ? 1 : 0
    );

    if (status != AMQP_STATUS_OK) {
        /* Emulate library error */
        amqp_rpc_reply_t res;
        res.reply_type = AMQP_RESPONSE_LIBRARY_EXCEPTION;
        res.library_error = status;

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }
}

static PHP_METHOD(amqp_queue_class, nack)
{
    zend_long deliveryTag = 0;
    zval *flags = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l|O", &deliveryTag, &flags, amqp_nack_flags_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_nack(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        deliveryTag,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM
    );
}

static PHP_METHOD(amqp_queue_legacy_class, nack)
{
    zend_long deliveryTag = 0;
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l|l!", &deliveryTag, &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_nack(INTERNAL_FUNCTION_PARAM_PASSTHRU, deliveryTag, flags);
}
/* }}} */


/* {{{ proto int AMQPQueue::reject(long deliveryTag, [bit flags=AMQP_NOPARAM]);
	acknowledge the message
*/
static void php_amqp_queue_reject(INTERNAL_FUNCTION_PARAMETERS, zend_long deliveryTag, zend_long flags)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not reject message.");

    /* NOTE: basic.reject is asynchronous and thus will not indicate failure if something goes wrong on the broker */
    int status = amqp_basic_reject(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        (uint64_t) deliveryTag,
        (AMQP_REQUEUE & flags) ? 1 : 0
    );

    if (status != AMQP_STATUS_OK) {
        /* Emulate library error */
        amqp_rpc_reply_t res;
        res.reply_type = AMQP_RESPONSE_LIBRARY_EXCEPTION;
        res.library_error = status;

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }
}

static PHP_METHOD(amqp_queue_class, reject)
{
    zend_long deliveryTag = 0;
    zval *flags = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l|O", &deliveryTag, &flags, amqp_reject_flags_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_reject(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        deliveryTag,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM
    );
}

static PHP_METHOD(amqp_queue_legacy_class, reject)
{
    zend_long deliveryTag = 0;
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "l|l!", &deliveryTag, &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_reject(INTERNAL_FUNCTION_PARAM_PASSTHRU, deliveryTag, flags);
}
/* }}} */


/* {{{ proto int AMQPQueue::purge();
purge queue
*/
static PHP_METHOD(amqp_queue_class, purge)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    PHP_AMQP_NOPARAMS()

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not purge queue.");

    amqp_queue_purge_ok_t *r = amqp_queue_purge(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        PHP_AMQP_QUEUE_NAME_BYTES()
    );

    if (!r) {
        amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    RETVAL_LONG(r->message_count);
    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */


/* {{{ proto int AMQPQueue::cancel([string consumerTag]);
cancel queue to consumer
*/
static PHP_METHOD(amqp_queue_class, cancel)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    char *consumer_tag = NULL;
    size_t consumer_tag_len = 0;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|s", &consumer_tag, &consumer_tag_len) == FAILURE) {
        RETURN_THROWS();
    }

    zval *channel_zv = PHP_AMQP_READ_THIS_PROP("channel");
    if (EG(exception)) {
        RETURN_THROWS();
    }
    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(channel_zv);
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not cancel queue.");

    zval *consumers = zend_read_property(amqp_channel_class_entry, Z_OBJ_P(channel_zv), ZEND_STRL("consumers"), 0, &rv);
    bool previous_consumer_tag_exists = (bool) (IS_STRING == Z_TYPE_P(PHP_AMQP_READ_THIS_PROP("consumerTag")));

    if (IS_ARRAY != Z_TYPE_P(consumers)) {
        zend_throw_exception(
            amqp_queue_exception_class_entry,
            "Invalid channel consumers, forgot to call channel constructor?",
            0
        );
        RETURN_THROWS();
    }


    if (!consumer_tag_len && (!previous_consumer_tag_exists || !PHP_AMQP_READ_THIS_PROP_STRLEN("consumerTag"))) {
        return;
    }

    amqp_basic_cancel_ok_t *r = amqp_basic_cancel(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        consumer_tag_len > 0 ? amqp_cstring_bytes(consumer_tag)
                             : amqp_cstring_bytes(PHP_AMQP_READ_THIS_PROP_STR("consumerTag"))
    );

    if (!r) {
        amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    if (!consumer_tag_len ||
        (previous_consumer_tag_exists && strcmp(consumer_tag, PHP_AMQP_READ_THIS_PROP_STR("consumerTag")) == 0)) {
        zend_update_property_null(this_ce, Z_OBJ_P(getThis()), ZEND_STRL("consumerTag"));
    }

    zend_hash_str_del_ind(Z_ARRVAL_P(consumers), r->consumer_tag.bytes, r->consumer_tag.len);

    /* The broker sends cancel-ok after the last delivery to this consumer, and while waiting for it librabbitmq queues
     * every frame it reads. So deliveries still pending for this consumer can only be in that local queue, and once it
     * is empty, none can show up anymore. Remember the tag until then so consume() can requeue them instead of
     * failing with an orphaned envelope. */
    amqp_channel_object *channel = PHP_AMQP_GET_CHANNEL(channel_zv);
    if (php_amqp_consumer_tag_del(channel->ack_consumers, r->consumer_tag) &&
        amqp_frames_enqueued(channel_resource->connection_resource->connection_state)) {
        php_amqp_consumer_tag_add(&channel->cancelled_consumers, r->consumer_tag);
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */

/* {{{ proto int AMQPQueue::recover([boolean requeue]);
recover messages already delivered to the consumer
*/
static PHP_METHOD(amqp_queue_class, recover)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    bool requeue = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|b", &requeue) == FAILURE) {
        RETURN_THROWS();
    }

    zval *channel_zv = PHP_AMQP_READ_THIS_PROP("channel");

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(channel_zv);
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not recover messages.");

    amqp_basic_recover_ok_t *r = amqp_basic_recover(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        requeue
    );

    if (!r) {
        amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */

/* {{{ proto int AMQPQueue::unbind(string exchangeName, [string routingKey, array arguments]);
unbind queue from exchange
*/
static PHP_METHOD(amqp_queue_class, unbind)
{
    zval rv;

    zval *zvalArguments = NULL;
    amqp_channel_resource *channel_resource;

    char *exchange_name;
    size_t exchange_name_len;
    char *keyname = NULL;
    size_t keyname_len = 0;

    amqp_table_t *arguments = NULL;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "s|s!a",
            &exchange_name,
            &exchange_name_len,
            &keyname,
            &keyname_len,
            &zvalArguments
        ) == FAILURE) {
        RETURN_THROWS();
    }

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not unbind queue.");

    if (zvalArguments) {
        arguments = php_amqp_type_convert_zval_to_amqp_table(
            zvalArguments,
            PHP_AMQP_READ_THIS_PROP("channel"),
            channel_resource->generation
        );
        if (!arguments) {
            RETURN_THROWS();
        }
    }

    amqp_queue_unbind(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        PHP_AMQP_QUEUE_NAME_BYTES(),
        (exchange_name_len > 0 ? amqp_cstring_bytes(exchange_name) : amqp_empty_bytes),
        (keyname_len > 0 ? amqp_cstring_bytes(keyname) : amqp_empty_bytes),
        (arguments ? *arguments : amqp_empty_table)
    );

    if (arguments) {
        php_amqp_type_free_amqp_table(arguments);
    }

    amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

    if (PHP_AMQP_MAYBE_ERROR(res, channel_resource, channel_resource->connection_resource)) {
        php_amqp_zend_throw_exception_short(res, amqp_queue_exception_class_entry);
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
}
/* }}} */


/* {{{ proto int AMQPQueue::delete([long flags = AMQP_NOPARAM]]);
delete queue and return the number of messages deleted in it
*/
static void php_amqp_queue_delete(INTERNAL_FUNCTION_PARAMETERS, zend_long flags)
{
    zval rv;

    amqp_channel_resource *channel_resource;

    zend_long message_count;

    channel_resource = PHP_AMQP_GET_CHANNEL_RESOURCE(PHP_AMQP_READ_THIS_PROP("channel"));
    PHP_AMQP_VERIFY_CHANNEL_RESOURCE(channel_resource, "Could not delete queue.");

    amqp_queue_delete_ok_t *r = amqp_queue_delete(
        channel_resource->connection_resource->connection_state,
        channel_resource->channel_id,
        PHP_AMQP_QUEUE_NAME_BYTES(),
        (AMQP_IFUNUSED & flags) ? 1 : 0,
        (AMQP_IFEMPTY & flags) ? 1 : 0
    );

    if (!r) {
        amqp_rpc_reply_t res = amqp_get_rpc_reply(channel_resource->connection_resource->connection_state);

        php_amqp_error(res, &PHP_AMQP_G(error_message), channel_resource->connection_resource, channel_resource);

        php_amqp_zend_throw_exception(
            res,
            amqp_queue_exception_class_entry,
            PHP_AMQP_G(error_message),
            PHP_AMQP_G(error_code)
        );
        php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);
        return;
    }

    message_count = r->message_count;

    php_amqp_maybe_release_buffers_on_channel(channel_resource->connection_resource, channel_resource);

    RETURN_LONG(message_count);
}

static PHP_METHOD(amqp_queue_class, delete)
{
    zval *flags = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|O", &flags, amqp_queue_delete_flags_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_delete(
        INTERNAL_FUNCTION_PARAM_PASSTHRU,
        flags ? php_amqp_flags_to_long(Z_OBJ_P(flags)) : AMQP_NOPARAM
    );
}

static PHP_METHOD(amqp_queue_legacy_class, delete)
{
    zend_long flags = AMQP_NOPARAM;
    bool flags_is_null = 1;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "|l!", &flags, &flags_is_null) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_queue_delete(INTERNAL_FUNCTION_PARAM_PASSTHRU, flags);
}
/* }}} */

/* {{{ proto AMQPChannel::getChannel()
Get the AMQPChannel object in use */
static PHP_METHOD(amqp_queue_class, getChannel)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("channel");
}
/* }}} */

/* {{{ proto AMQPChannel::getConnection()
Get the AMQPConnection object in use */
static PHP_METHOD(amqp_queue_class, getConnection)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("connection");
}
/* }}} */

/* {{{ proto string AMQPChannel::getConsumerTag()
Get latest consumer tag*/
static PHP_METHOD(amqp_queue_class, getConsumerTag)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("consumerTag");
}

/* }}} */
/* amqp_queue_class ARG_INFO definition */
ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_queue_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 1)
    ZEND_ARG_OBJ_INFO(0, channel, AMQP\\Channel, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_getName, ZEND_SEND_BY_VAL, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_setName, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(
    arginfo_amqp_queue_class_getFlags,
    ZEND_SEND_BY_VAL,
    0,
    AMQP\\Flags\\QueueFlags,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_legacy_class_getFlags, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_setFlags, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\QueueFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_legacy_class_setFlags, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, flags, IS_LONG, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_queue_class_getArgument, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 1)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_getArguments, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_setArgument, ZEND_SEND_BY_VAL, 2, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
    ZEND_ARG_INFO(0, argumentValue)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_removeArgument, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_hasArgument, ZEND_SEND_BY_VAL, 1, _IS_BOOL, 0)
    ZEND_ARG_TYPE_INFO(0, argumentName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_setArguments, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_ARRAY_INFO(0, arguments, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_declareQueue, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_bind, ZEND_RETURN_VALUE, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, exchangeName, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, routingKey, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, arguments, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_queue_class_get, ZEND_SEND_BY_VAL, 0, AMQP\\Envelope, 1)
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\GetFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_queue_legacy_class_get, ZEND_SEND_BY_VAL, 0, AMQP\\Envelope, 1)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_consume, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, callback, IS_CALLABLE, 1, "null")
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\ConsumeFlags, 0, "AMQP\\Flags\\None::Flag")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, consumerTag, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_legacy_class_consume, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, callback, IS_CALLABLE, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, consumerTag, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_ack, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\AckFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_legacy_class_ack, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_nack, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
    PHP_AMQP_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, "AMQP\\Flags\\NackFlags", 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_legacy_class_nack, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_reject, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\RejectFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_legacy_class_reject, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, deliveryTag, IS_LONG, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_recover, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, requeue, _IS_BOOL, 0, "true")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_purge, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_cancel, ZEND_SEND_BY_VAL, 0, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, consumerTag, IS_STRING, 0, "\"\"")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_unbind, ZEND_RETURN_VALUE, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, exchangeName, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, routingKey, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, arguments, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_delete, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
    ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, flags, AMQP\\Flags\\QueueDeleteFlags, 0, "AMQP\\Flags\\None::Flag")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_legacy_class_delete, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, flags, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO(arginfo_amqp_queue_class_getChannel, AMQP\\Channel, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_TYPE_MASK_EX(arginfo_amqp_queue_class_getConnection, 0, 0, AMQPConnection|AMQP\\Connection, 0)
ZEND_END_ARG_INFO
()

    ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_queue_class_getConsumerTag, ZEND_SEND_BY_VAL, 0, IS_STRING, 1)
ZEND_END_ARG_INFO
()

    zend_function_entry amqp_queue_class_functions[] = {
    PHP_ME(amqp_queue_class, __construct,		arginfo_amqp_queue_class__construct,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, getName,			arginfo_amqp_queue_class_getName,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, setName,			arginfo_amqp_queue_class_setName,			ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, getFlags,			arginfo_amqp_queue_class_getFlags,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, setFlags,			arginfo_amqp_queue_class_setFlags,			ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, getArgument,		arginfo_amqp_queue_class_getArgument,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, getArguments,		arginfo_amqp_queue_class_getArguments,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, setArgument,		arginfo_amqp_queue_class_setArgument,		ZEND_ACC_PUBLIC)
	PHP_ME(amqp_queue_class, removeArgument,		arginfo_amqp_queue_class_removeArgument,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, setArguments,		arginfo_amqp_queue_class_setArguments,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, hasArgument,		arginfo_amqp_queue_class_hasArgument,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, declareQueue,		arginfo_amqp_queue_class_declareQueue,			ZEND_ACC_PUBLIC)
    PHP_MALIAS(amqp_queue_class, declare, declareQueue,		arginfo_amqp_queue_class_declareQueue,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, bind,				arginfo_amqp_queue_class_bind,				ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, get,				arginfo_amqp_queue_class_get,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, consume,			arginfo_amqp_queue_class_consume,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, ack,				arginfo_amqp_queue_class_ack,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, nack,				arginfo_amqp_queue_class_nack,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, reject,			arginfo_amqp_queue_class_reject,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, recover,				arginfo_amqp_queue_class_recover,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, purge,				arginfo_amqp_queue_class_purge,				ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, cancel,			arginfo_amqp_queue_class_cancel,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, delete,			arginfo_amqp_queue_class_delete,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, unbind,			arginfo_amqp_queue_class_unbind,			ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, getChannel,		arginfo_amqp_queue_class_getChannel,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, getConnection,		arginfo_amqp_queue_class_getConnection,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, getConsumerTag,	arginfo_amqp_queue_class_getConsumerTag,	ZEND_ACC_PUBLIC)

        {NULL, NULL, NULL}
};

zend_function_entry amqp_queue_legacy_class_functions[] = {
    PHP_ME(amqp_queue_class, __construct,		arginfo_amqp_queue_class__construct,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, getName,			arginfo_amqp_queue_class_getName,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, setName,			arginfo_amqp_queue_class_setName,			ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_legacy_class, getFlags,			arginfo_amqp_queue_legacy_class_getFlags,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_legacy_class, setFlags,			arginfo_amqp_queue_legacy_class_setFlags,			ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, getArgument,		arginfo_amqp_queue_class_getArgument,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, getArguments,		arginfo_amqp_queue_class_getArguments,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, setArgument,		arginfo_amqp_queue_class_setArgument,		ZEND_ACC_PUBLIC)
	PHP_ME(amqp_queue_class, removeArgument,		arginfo_amqp_queue_class_removeArgument,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, setArguments,		arginfo_amqp_queue_class_setArguments,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, hasArgument,		arginfo_amqp_queue_class_hasArgument,		ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, declareQueue,		arginfo_amqp_queue_class_declareQueue,			ZEND_ACC_PUBLIC)
    PHP_MALIAS(amqp_queue_class, declare, declareQueue,		arginfo_amqp_queue_class_declareQueue,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, bind,				arginfo_amqp_queue_class_bind,				ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_legacy_class, get,				arginfo_amqp_queue_legacy_class_get,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_legacy_class, consume,			arginfo_amqp_queue_legacy_class_consume,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_legacy_class, ack,				arginfo_amqp_queue_legacy_class_ack,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_legacy_class, nack,				arginfo_amqp_queue_legacy_class_nack,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_legacy_class, reject,			arginfo_amqp_queue_legacy_class_reject,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, recover,				arginfo_amqp_queue_class_recover,				ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, purge,				arginfo_amqp_queue_class_purge,				ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, cancel,			arginfo_amqp_queue_class_cancel,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_legacy_class, delete,			arginfo_amqp_queue_legacy_class_delete,			ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, unbind,			arginfo_amqp_queue_class_unbind,			ZEND_ACC_PUBLIC)

    PHP_ME(amqp_queue_class, getChannel,		arginfo_amqp_queue_class_getChannel,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, getConnection,		arginfo_amqp_queue_class_getConnection,		ZEND_ACC_PUBLIC)
    PHP_ME(amqp_queue_class, getConsumerTag,	arginfo_amqp_queue_class_getConsumerTag,	ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

static void php_amqp_queue_declare_properties(zend_class_entry *ce)
{
    PHP_AMQP_DECLARE_TYPED_PROPERTY_CONNECTION(ce);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_OBJ(ce, "channel", ZEND_ACC_PRIVATE, "AMQP\\Channel", 0);
    PHP_AMQP_DECLARE_TYPED_PROPERTY(ce, "name", ZEND_ACC_PRIVATE, IS_STRING, 1);
    PHP_AMQP_DECLARE_TYPED_PROPERTY(ce, "consumerTag", ZEND_ACC_PRIVATE, IS_STRING, 1);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "passive", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_FALSE);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "durable", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_FALSE);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "exclusive", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_FALSE);
    /* By default, the auto_delete flag should be set */
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "autoDelete", ZEND_ACC_PRIVATE, _IS_BOOL, 0, ZVAL_TRUE);
    PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(ce, "arguments", ZEND_ACC_PRIVATE, IS_ARRAY, 0, ZVAL_EMPTY_ARRAY);
}

PHP_MINIT_FUNCTION(amqp_queue)
{
    zend_class_entry ce;

    INIT_NS_CLASS_ENTRY(ce, "AMQP", "Queue", amqp_queue_class_functions);
    amqp_queue_class_entry = zend_register_internal_class(&ce);
    php_amqp_queue_declare_properties(amqp_queue_class_entry);

    /* The pre-namespace class keeps the int flags API */
    INIT_CLASS_ENTRY(ce, "AMQPQueue", amqp_queue_legacy_class_functions);
    amqp_queue_legacy_class_entry = zend_register_internal_class(&ce);
    php_amqp_queue_declare_properties(amqp_queue_legacy_class_entry);
    php_amqp_register_deprecated_class("AMQPQueue", amqp_queue_class_entry);

    return SUCCESS;
}
