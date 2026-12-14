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
#ifndef PHP_AMQP_H
#define PHP_AMQP_H

#ifdef HAVE_CONFIG_H
    #include "config.h"
#endif

#include <stdbool.h>

/* True global resources - no need for thread safety here */
extern zend_class_entry *amqp_exception_class_entry, *amqp_connection_exception_class_entry,
    *amqp_channel_exception_class_entry, *amqp_exchange_exception_class_entry, *amqp_queue_exception_class_entry,
    *amqp_value_exception_class_entry;

typedef struct _amqp_connection_resource amqp_connection_resource;
typedef struct _amqp_connection_object amqp_connection_object;
typedef struct _amqp_channel_object amqp_channel_object;
typedef struct _amqp_channel_resource amqp_channel_resource;
typedef struct _amqp_channel_callbacks amqp_channel_callbacks;
typedef struct _amqp_callback_bucket amqp_callback_bucket;
typedef struct _amqp_pending_confirm amqp_pending_confirm;
typedef struct _amqp_stream_lifetime amqp_stream_lifetime;

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

extern zend_module_entry amqp_module_entry;
#define phpext_amqp_ptr &amqp_module_entry

#ifdef PHP_WIN32
    #define PHP_AMQP_API __declspec(dllexport)
#else
    #define PHP_AMQP_API
#endif

#ifdef ZTS
    #include "TSRM.h"
#endif

#include "php_amqp_version.h"

#define PHP_AMQP_DECLARE_PROPERTY_TYPE(type, nullable) (zend_type) ZEND_TYPE_INIT_CODE(type, nullable, 0)
#define PHP_AMQP_DECLARE_PROPERTY_OBJ_TYPE(class_name, nullable)                                                       \
    (zend_type) ZEND_TYPE_INIT_CLASS(class_name, nullable, 0)
#if PHP_VERSION_ID < 80600
    #define zend_ini_long_literal(name) zend_ini_long((name), sizeof("" name) - 1, 0)
    #define zend_ini_string_literal(name) zend_ini_string((name), sizeof("" name) - 1, 0)
    #define zend_ini_double_literal(name) zend_ini_double((name), sizeof("" name) - 1, 0)
#endif
#define PHP_AMQP_NULLABLE_DEFAULT_INIT(val, nullable)                                                                  \
    zval val;                                                                                                          \
    if (nullable) {                                                                                                    \
        ZVAL_NULL(&val);                                                                                               \
    } else {                                                                                                           \
        ZVAL_UNDEF(&val);                                                                                              \
    }
#define PHP_AMQP_DECLARE_TYPED_PROPERTY_ZVAL(class_entry, name, flags, type_info, val)                                 \
    {                                                                                                                  \
        zend_string *__name = zend_string_init(ZEND_STRL(name), 1);                                                    \
        zend_declare_typed_property(class_entry, __name, &(val), flags, NULL, type_info);                              \
        zend_string_release(__name);                                                                                   \
    }
#define PHP_AMQP_DECLARE_TYPED_PROPERTY(class_entry, name, flags, type, nullable)                                      \
    {                                                                                                                  \
        PHP_AMQP_NULLABLE_DEFAULT_INIT(__val, nullable);                                                               \
        PHP_AMQP_DECLARE_TYPED_PROPERTY_ZVAL(                                                                          \
            class_entry,                                                                                               \
            name,                                                                                                      \
            flags,                                                                                                     \
            PHP_AMQP_DECLARE_PROPERTY_TYPE(type, nullable),                                                            \
            __val                                                                                                      \
        )                                                                                                              \
    }
/* Throws like PHP does when the readonly property is initialized already, e.g. when __construct() is called again.
 * Checked before writing, a failed write of a temporary string would leak it */
static zend_always_inline bool php_amqp_readonly_property_initialized(
    zend_object *object,
    zend_class_entry *scope,
    const char *name,
    size_t name_len
)
{
    zend_property_info *info = zend_hash_str_find_ptr(&scope->properties_info, name, name_len);

    if (info && !Z_ISUNDEF_P(OBJ_PROP(object, info->offset))) {
        zend_readonly_property_modification_error(info);
        return true;
    }

    return false;
}

/* Readonly properties have no default, every way of creating the object initializes them exactly once */
#define PHP_AMQP_DECLARE_READONLY_PROPERTY(class_entry, name, type, nullable)                                          \
    {                                                                                                                  \
        zval __val;                                                                                                    \
        ZVAL_UNDEF(&__val);                                                                                            \
        PHP_AMQP_DECLARE_TYPED_PROPERTY_ZVAL(                                                                          \
            class_entry,                                                                                               \
            name,                                                                                                      \
            ZEND_ACC_PRIVATE | ZEND_ACC_READONLY,                                                                      \
            PHP_AMQP_DECLARE_PROPERTY_TYPE(type, nullable),                                                            \
            __val                                                                                                      \
        )                                                                                                              \
    }
#define PHP_AMQP_DECLARE_TYPED_PROPERTY_WITH_DEFAULT(class_entry, name, flags, type, nullable, init)                   \
    {                                                                                                                  \
        zval __val;                                                                                                    \
        ZVAL_UNDEF(&__val);                                                                                            \
        init(&__val);                                                                                                  \
        PHP_AMQP_DECLARE_TYPED_PROPERTY_ZVAL(                                                                          \
            class_entry,                                                                                               \
            name,                                                                                                      \
            flags,                                                                                                     \
            PHP_AMQP_DECLARE_PROPERTY_TYPE(type, nullable),                                                            \
            __val                                                                                                      \
        )                                                                                                              \
    }
/* ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE() with the class name as string literal: clang lexes a namespace separator
 * followed by N or U outside of a string literal as universal character name, e.g. AMQP\\Flags\\NackFlags */
#define PHP_AMQP_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(pass_by_ref, name, class_name, allow_null, default_value)             \
    {#name, ZEND_TYPE_INIT_CLASS_CONST(class_name, allow_null, _ZEND_ARG_INFO_FLAGS(pass_by_ref, 0, 0)), default_value},

#define PHP_AMQP_DECLARE_TYPED_PROPERTY_OBJ(class_entry, name, flags, class_name, nullable)                            \
    {                                                                                                                  \
        PHP_AMQP_NULLABLE_DEFAULT_INIT(__val, nullable);                                                               \
        zend_string *__class_name = zend_string_init(ZEND_STRL(class_name), 1);                                        \
        PHP_AMQP_DECLARE_TYPED_PROPERTY_ZVAL(                                                                          \
            class_entry,                                                                                               \
            name,                                                                                                      \
            flags,                                                                                                     \
            PHP_AMQP_DECLARE_PROPERTY_OBJ_TYPE(__class_name, nullable),                                                \
            __val                                                                                                      \
        );                                                                                                             \
    }

/* Channels, queues, exchanges and connection IO hold either an AMQPConnection or an AMQP\Connection */
#define PHP_AMQP_DECLARE_TYPED_PROPERTY_CONNECTION(class_entry)                                                        \
    {                                                                                                                  \
        zval __val;                                                                                                    \
        ZVAL_UNDEF(&__val);                                                                                            \
        zend_type_list *__list = malloc(ZEND_TYPE_LIST_SIZE(2));                                                       \
        __list->num_types = 2;                                                                                         \
        __list->types[0] = (zend_type) ZEND_TYPE_INIT_CLASS(zend_string_init(ZEND_STRL("AMQPConnection"), 1), 0, 0);   \
        __list->types[1] = (zend_type) ZEND_TYPE_INIT_CLASS(zend_string_init(ZEND_STRL("AMQP\\Connection"), 1), 0, 0); \
        PHP_AMQP_DECLARE_TYPED_PROPERTY_ZVAL(                                                                          \
            class_entry,                                                                                               \
            "connection",                                                                                              \
            ZEND_ACC_PRIVATE,                                                                                          \
            (zend_type) ZEND_TYPE_INIT_UNION(__list, 0),                                                               \
            __val                                                                                                      \
        );                                                                                                             \
    }

/* Each operation owns its message until it throws or clears the error. Initialize with {0}. */
typedef struct {
    char *message;
    zend_long code;
} php_amqp_error;

#include "amqp_connection_resource.h"

#define AMQP_NOPARAM 0
/* Where is 1?*/
#define AMQP_JUST_CONSUME 1
#define AMQP_DURABLE 2
#define AMQP_PASSIVE 4
#define AMQP_EXCLUSIVE 8
#define AMQP_AUTODELETE 16
#define AMQP_INTERNAL 32
#define AMQP_NOLOCAL 64
#define AMQP_AUTOACK 128
#define AMQP_IFEMPTY 256
#define AMQP_IFUNUSED 512
#define AMQP_MANDATORY 1024
#define AMQP_IMMEDIATE 2048
#define AMQP_MULTIPLE 4096
#define AMQP_NOWAIT 8192
#define AMQP_REQUEUE 16384
#define AMQP_NB_CONSUME 32768

/* passive, durable, auto-delete, internal, no-wait (see https://www.rabbitmq.com/amqp-0-9-1-reference.html#exchange.declare) */
#define PHP_AMQP_EXCHANGE_FLAGS (AMQP_PASSIVE | AMQP_DURABLE | AMQP_AUTODELETE | AMQP_INTERNAL)

/* passive, durable, exclusive, auto-delete, no-wait (see https://www.rabbitmq.com/amqp-0-9-1-reference.html#queue.declare) */
/* We don't support no-wait flag */
#define PHP_AMQP_QUEUE_FLAGS (AMQP_PASSIVE | AMQP_DURABLE | AMQP_EXCLUSIVE | AMQP_AUTODELETE)

#define AMQP_EX_TYPE_DIRECT "direct"
#define AMQP_EX_TYPE_FANOUT "fanout"
#define AMQP_EX_TYPE_TOPIC "topic"
#define AMQP_EX_TYPE_HEADERS "headers"

#define PHP_AMQP_CONNECTION_RES_NAME "AMQP Connection Resource"

struct _amqp_pending_confirm {
    amqp_method_number_t id;
    uint64_t delivery_tag;
    amqp_boolean_t multiple;
    amqp_boolean_t requeue;
};

/* A checked-out transport is OPEN. Teardown enters CLOSING before draining channels, then either
 * returns a persistent transport to IDLE or destroys it. FAILED transports skip protocol shutdown. */
typedef enum {
    PHP_AMQP_CONNECTION_OPENING,
    PHP_AMQP_CONNECTION_OPEN,
    PHP_AMQP_CONNECTION_CLOSING,
    PHP_AMQP_CONNECTION_IDLE,
    PHP_AMQP_CONNECTION_FAILED
} php_amqp_connection_state;

typedef enum {
    PHP_AMQP_CHANNEL_CLOSED,
    PHP_AMQP_CHANNEL_OPENING,
    PHP_AMQP_CHANNEL_OPEN,
    PHP_AMQP_CHANNEL_CLOSING
} php_amqp_channel_state;

/* A slot outlives its PHP channel when the broker has not confirmed channel.close. */
typedef enum { PHP_AMQP_SLOT_FREE, PHP_AMQP_SLOT_ATTACHED, PHP_AMQP_SLOT_RESERVED } php_amqp_slot_state;

typedef struct {
    amqp_channel_resource *channel;
    php_amqp_slot_state state;
} php_amqp_channel_slot;

struct _amqp_channel_resource {
    uint64_t generation;
    php_amqp_channel_state state;
    amqp_channel_t channel_id;
    amqp_connection_resource *connection_resource;
    amqp_channel_object *parent;
    /* basic.ack and basic.nack read while waiting on another channel of the same connection, replayed by waitForConfirm() */
    amqp_pending_confirm *pending_confirms;
    size_t pending_confirms_head;
    size_t pending_confirms_count;
    size_t pending_confirms_size;
};

struct _amqp_callback_bucket {
    zend_fcall_info fci;
    zend_fcall_info_cache fcc;
};

struct _amqp_channel_callbacks {
    amqp_callback_bucket basic_return;
    amqp_callback_bucket basic_ack;
    amqp_callback_bucket basic_nack;
};


/* NOTE: due to how internally PHP works with custom object, zend_object position in structure matters */
struct _amqp_channel_object {
    amqp_channel_callbacks callbacks;
    zval *gc_data;
    int gc_data_count;
    amqp_channel_resource *channel_resource;
    HashTable *ack_consumers;       /* tags of active consumers started without AMQP_AUTOACK */
    HashTable *cancelled_consumers; /* tags of such consumers cancelled while deliveries were still buffered locally */
    zend_object zo;
};

struct _amqp_connection_resource {
    php_amqp_connection_state state;
    bool is_persistent;
    zend_resource *resource;
    amqp_connection_object *parent;
    amqp_channel_t max_slots;
    amqp_channel_t used_slots;
    php_amqp_channel_slot *slots;
    amqp_connection_state_t connection_state;
    amqp_socket_t *socket;
    double read_timeout;                   /* last value applied with php_amqp_set_resource_read_timeout() */
    double write_timeout;                  /* last value applied with php_amqp_set_resource_write_timeout() */
    double rpc_timeout;                    /* last value applied with php_amqp_set_resource_rpc_timeout() */
    amqp_stream_lifetime *stream_lifetime; /* shared with the streams from AMQPConnectionIO::getStream() */
#ifndef PHP_WIN32
    pid_t owner_pid; /* process which opened the connection, see php_amqp_connection_resource_is_foreign() */
#endif
};

struct _amqp_connection_object {
    amqp_connection_resource *connection_resource;
    zend_object *pool; /* AMQP\ConnectionPool indexing this AMQP\Connection, not owned */
    zend_object zo;
};

#define DEFAULT_PORT "5672" /* default AMQP port */
#define DEFAULT_HOST "localhost"
#define DEFAULT_TIMEOUT ""
#define DEFAULT_READ_TIMEOUT "0"
#define DEFAULT_WRITE_TIMEOUT "0"
#define DEFAULT_CONNECT_TIMEOUT "0"
#define DEFAULT_RPC_TIMEOUT "0"
#define DEFAULT_VHOST "/"
#define DEFAULT_LOGIN "guest"
#define DEFAULT_PASSWORD "guest"
#define DEFAULT_AUTOACK "0" /* These are all strings to facilitate setting default ini values */
#define DEFAULT_PREFETCH_COUNT "3"
#define DEFAULT_PREFETCH_SIZE "0"
#define DEFAULT_GLOBAL_PREFETCH_COUNT "0"
#define DEFAULT_GLOBAL_PREFETCH_SIZE "0"
#define DEFAULT_SASL_METHOD AMQP_SASL_METHOD_PLAIN

/* Usually, default is 0 which means 65535, but underlying rabbitmq-c library pool allocates minimal pool for each channel,
 * so it takes a lot of memory to keep all that channels. Even after channel closing that buffer still keep memory allocation.
 */
/* #define DEFAULT_CHANNELS_PER_CONNECTION AMQP_DEFAULT_MAX_CHANNELS */
#define PHP_AMQP_PROTOCOL_MAX_CHANNELS 256

/* AMQP_DEFAULT_FRAME_SIZE 131072 */

#if PHP_AMQP_PROTOCOL_MAX_CHANNELS > 0
    #define PHP_AMQP_MAX_CHANNELS PHP_AMQP_PROTOCOL_MAX_CHANNELS
#else
    #define PHP_AMQP_MAX_CHANNELS                                                                                      \
        65535// Note that the maximum number of channels the protocol supports is 65535 (2^16, with the 0-channel reserved)
#endif

#define PHP_AMQP_MAX_FRAME_SIZE INT_MAX
#define PHP_AMQP_MAX_HEARTBEAT INT_MAX
#define PHP_AMQP_MAX_CREDENTIALS_LENGTH 1024
#define PHP_AMQP_MAX_IDENTIFIER_LENGTH 512
#define PHP_AMQP_MIN_PORT 1
#define PHP_AMQP_MAX_PORT 65535
#define PHP_AMQP_MAX_PREFETCH_COUNT UINT16_MAX
#define PHP_AMQP_MAX_PREFETCH_SIZE UINT32_MAX

#define PHP_AMQP_DEFAULT_CHANNEL_MAX PHP_AMQP_MAX_CHANNELS
#define PHP_AMQP_DEFAULT_FRAME_MAX AMQP_DEFAULT_FRAME_SIZE
#define PHP_AMQP_DEFAULT_HEARTBEAT AMQP_DEFAULT_HEARTBEAT

#define PHP_AMQP_STRINGIFY(value) PHP_AMQP_TO_STRING(value)
#define PHP_AMQP_TO_STRING(value) #value

#define DEFAULT_CHANNEL_MAX PHP_AMQP_STRINGIFY(PHP_AMQP_MAX_CHANNELS)
#define DEFAULT_FRAME_MAX PHP_AMQP_STRINGIFY(PHP_AMQP_DEFAULT_FRAME_MAX)
#define DEFAULT_HEARTBEAT PHP_AMQP_STRINGIFY(PHP_AMQP_DEFAULT_HEARTBEAT)
#define DEFAULT_CACERT ""
#define DEFAULT_CERT ""
#define DEFAULT_KEY ""
#define DEFAULT_VERIFY "1"
#define DEFAULT_DEFAULT_CA "0"
#define DEFAULT_SERIALIZATION_DEPTH "128"

#define IS_PASSIVE(bitmask) (AMQP_PASSIVE & (bitmask)) ? 1 : 0
#define IS_DURABLE(bitmask) (AMQP_DURABLE & (bitmask)) ? 1 : 0
#define IS_EXCLUSIVE(bitmask) (AMQP_EXCLUSIVE & (bitmask)) ? 1 : 0
#define IS_AUTODELETE(bitmask) (AMQP_AUTODELETE & (bitmask)) ? 1 : 0
#define IS_INTERNAL(bitmask) (AMQP_INTERNAL & (bitmask)) ? 1 : 0

#define PHP_AMQP_NOPARAMS()                                                                                            \
    if (zend_parse_parameters_none() == FAILURE) {                                                                     \
        RETURN_THROWS();                                                                                               \
    }

#define PHP_AMQP_RETURN_THIS_PROP(prop_name)                                                                           \
    zval *_zv = zend_read_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL(prop_name), 0, &rv);                         \
    RETURN_ZVAL(_zv, 1, 0);

#define PHP_AMQP_READ_OBJ_PROP(cls, obj, name) zend_read_property((cls), Z_OBJ_P(obj), ZEND_STRL(name), 0, &rv)
#define PHP_AMQP_READ_OBJ_PROP_DOUBLE(cls, obj, name) Z_DVAL_P(PHP_AMQP_READ_OBJ_PROP((cls), (obj), (name)))

#define PHP_AMQP_READ_THIS_PROP_CE(name, ce) zend_read_property((ce), Z_OBJ_P(getThis()), ZEND_STRL(name), 0, &rv)
#define PHP_AMQP_READ_THIS_PROP(name) zend_read_property(this_ce, Z_OBJ_P(getThis()), ZEND_STRL(name), 0, &rv)
#define PHP_AMQP_READ_THIS_PROP_BOOL(name) Z_TYPE_P(PHP_AMQP_READ_THIS_PROP(name)) == IS_TRUE
#define PHP_AMQP_READ_THIS_PROP_STR(name) Z_STRVAL_P(PHP_AMQP_READ_THIS_PROP(name))
#define PHP_AMQP_READ_THIS_PROP_STRLEN(name)                                                                           \
    (Z_TYPE_P(PHP_AMQP_READ_THIS_PROP(name)) == IS_STRING ? Z_STRLEN_P(PHP_AMQP_READ_THIS_PROP(name)) : 0)
#define PHP_AMQP_READ_THIS_PROP_ARR(name) Z_ARRVAL_P(PHP_AMQP_READ_THIS_PROP(name))
/* Use when modifying the array in place: it may be shared with copies handed out to userland or be immutable */
#define PHP_AMQP_READ_THIS_PROP_ARR_SEPARATED(name) php_amqp_separate_array(PHP_AMQP_READ_THIS_PROP(name))
#define PHP_AMQP_READ_THIS_PROP_LONG(name) Z_LVAL_P(PHP_AMQP_READ_THIS_PROP(name))
#define PHP_AMQP_READ_THIS_PROP_DOUBLE(name) Z_DVAL_P(PHP_AMQP_READ_THIS_PROP(name))

static inline HashTable *php_amqp_separate_array(zval *array)
{
    /* Before PHP 8 array properties default to null and only become arrays in the constructor */
    if (Z_TYPE_P(array) != IS_ARRAY) {
        zval_ptr_dtor(array);
        array_init(array);
    } else {
        SEPARATE_ARRAY(array);
    }
    return Z_ARRVAL_P(array);
}


static inline amqp_connection_object *php_amqp_connection_object_fetch(zend_object *obj)
{
    return (amqp_connection_object *) ((char *) obj - offsetof(amqp_connection_object, zo));
}

static inline amqp_channel_object *php_amqp_channel_object_fetch(zend_object *obj)
{
    return (amqp_channel_object *) ((char *) obj - offsetof(amqp_channel_object, zo));
}

#define PHP_AMQP_GET_CONNECTION(obj) php_amqp_connection_object_fetch(Z_OBJ_P(obj))
#define PHP_AMQP_GET_CHANNEL(obj) php_amqp_channel_object_fetch(Z_OBJ_P(obj))

#define PHP_AMQP_FETCH_CONNECTION(obj) php_amqp_connection_object_fetch(obj)
#define PHP_AMQP_FETCH_CHANNEL(obj) php_amqp_channel_object_fetch(obj)

#define PHP_AMQP_GET_CHANNEL_RESOURCE(obj)                                                                             \
    (IS_OBJECT == Z_TYPE_P(obj) ? (PHP_AMQP_GET_CHANNEL(obj))->channel_resource : NULL)

/* Connection inherited by a child process after fork() shares its socket with the parent and must not be used */
static inline bool php_amqp_connection_resource_is_foreign(const amqp_connection_resource *resource)
{
#ifdef PHP_WIN32
    return false;
#else
    return resource->owner_pid != getpid();
#endif
}

static inline bool php_amqp_connection_is_open(const amqp_connection_resource *resource)
{
    return resource && resource->state == PHP_AMQP_CONNECTION_OPEN;
}

static inline bool php_amqp_connection_is_usable(const amqp_connection_resource *resource)
{
    return php_amqp_connection_is_open(resource) && !php_amqp_connection_resource_is_foreign(resource);
}

static inline bool php_amqp_channel_is_open(const amqp_channel_resource *channel)
{
    return channel && channel->state == PHP_AMQP_CHANNEL_OPEN;
}

static inline bool php_amqp_channel_is_usable(const amqp_channel_resource *channel)
{
    return php_amqp_channel_is_open(channel) && php_amqp_connection_is_usable(channel->connection_resource);
}

/* Re-read the resource from its PHP object after user code runs. A replacement can reuse both the address
 * and the channel id. Callers check process ownership separately to report the fork-specific exception. */
static inline bool php_amqp_channel_is_current(const amqp_channel_resource *channel, uint64_t generation)
{
    return php_amqp_channel_is_open(channel) && channel->generation == generation &&
           php_amqp_connection_is_open(channel->connection_resource);
}

static inline bool php_amqp_channel_can_resume(const amqp_channel_resource *channel, uint64_t generation)
{
    return php_amqp_channel_is_current(channel, generation) &&
           !php_amqp_connection_resource_is_foreign(channel->connection_resource);
}

#ifdef PHP_WIN32
    #define PHP_AMQP_VERIFY_CONNECTION_OWNER(resource, error)
#else
    #define PHP_AMQP_VERIFY_CONNECTION_OWNER(resource, error)                                                          \
        if (php_amqp_connection_resource_is_foreign(resource)) {                                                       \
            zend_throw_exception_ex(                                                                                   \
                amqp_connection_exception_class_entry,                                                                 \
                0,                                                                                                     \
                "%s Connection was opened in process %ld and cannot be used in forked process %ld.",                   \
                error,                                                                                                 \
                (long) (resource)->owner_pid,                                                                          \
                (long) getpid()                                                                                        \
            );                                                                                                         \
            return;                                                                                                    \
        }
#endif

#define PHP_AMQP_VERIFY_CONNECTION_ERROR(error, reason)                                                                \
    char verify_connection_error_tmp[255];                                                                             \
    snprintf(verify_connection_error_tmp, 255, "%s %s", error, reason);                                                \
    zend_throw_exception(amqp_connection_exception_class_entry, verify_connection_error_tmp, 0);                       \
    return;

#define PHP_AMQP_VERIFY_CONNECTION(connection, error)                                                                  \
    if (!connection) {                                                                                                 \
        PHP_AMQP_VERIFY_CONNECTION_ERROR(error, "Stale reference to the connection object.")                           \
    }                                                                                                                  \
    if (!php_amqp_connection_is_open((connection)->connection_resource)) {                                             \
        PHP_AMQP_VERIFY_CONNECTION_ERROR(error, "No connection available.")                                            \
    }                                                                                                                  \
    PHP_AMQP_VERIFY_CONNECTION_OWNER((connection)->connection_resource, error)

#define PHP_AMQP_VERIFY_CHANNEL_ERROR(error, reason)                                                                   \
    char verify_channel_error_tmp[255];                                                                                \
    snprintf(verify_channel_error_tmp, 255, "%s %s", error, reason);                                                   \
    zend_throw_exception(amqp_channel_exception_class_entry, verify_channel_error_tmp, 0);                             \
    return;

#define PHP_AMQP_VERIFY_CHANNEL_RESOURCE(resource, error)                                                              \
    if (!resource) {                                                                                                   \
        PHP_AMQP_VERIFY_CHANNEL_ERROR(error, "Stale reference to the channel object.")                                 \
    }                                                                                                                  \
    if (!php_amqp_channel_is_open(resource)) {                                                                         \
        PHP_AMQP_VERIFY_CHANNEL_ERROR(error, "No channel available.")                                                  \
    }                                                                                                                  \
    if (!(resource)->connection_resource) {                                                                            \
        PHP_AMQP_VERIFY_CONNECTION_ERROR(error, "Stale reference to the connection object.")                           \
    }                                                                                                                  \
    if (!php_amqp_connection_is_open((resource)->connection_resource)) {                                               \
        PHP_AMQP_VERIFY_CONNECTION_ERROR(error, "No connection available.")                                            \
    }                                                                                                                  \
    PHP_AMQP_VERIFY_CONNECTION_OWNER((resource)->connection_resource, error)

#define PHP_AMQP_VERIFY_CHANNEL_CONNECTION_RESOURCE(resource, error)                                                   \
    if (!resource) {                                                                                                   \
        PHP_AMQP_VERIFY_CHANNEL_ERROR(error, "Stale reference to the channel object.")                                 \
    }                                                                                                                  \
    if (!(resource)->connection_resource) {                                                                            \
        PHP_AMQP_VERIFY_CONNECTION_ERROR(error, "Stale reference to the connection object.")                           \
    }                                                                                                                  \
    if (!php_amqp_connection_is_open((resource)->connection_resource)) {                                               \
        PHP_AMQP_VERIFY_CONNECTION_ERROR(error, "No connection available.")                                            \
    }                                                                                                                  \
    PHP_AMQP_VERIFY_CONNECTION_OWNER((resource)->connection_resource, error)

#define AMQP_OBJECT_PROPERTIES_INIT(obj, ce) object_properties_init(&(obj), ce);


#define AMQP_ERROR_CATEGORY_MASK (1 << 29)

#define PHP_AMQP_RECURSION_DEPTH_LIMIT (1 << 7)

#ifdef PHP_WIN32
    #define AMQP_OS_SOCKET_TIMEOUT_ERRNO AMQP_ERROR_CATEGORY_MASK | WSAETIMEDOUT
#else
    #define AMQP_OS_SOCKET_TIMEOUT_ERRNO AMQP_ERROR_CATEGORY_MASK | EAGAIN
#endif

ZEND_BEGIN_MODULE_GLOBALS(amqp)
zend_long deserialization_depth;
zend_long serialization_depth;
uint64_t channel_generation;
bool deprecate_aliases;
HashTable *flag_sets;
HashTable *flag_complements;
ZEND_END_MODULE_GLOBALS(amqp)

ZEND_EXTERN_MODULE_GLOBALS(amqp)

#ifdef ZEND_MODULE_GLOBALS_ACCESSOR
    #define PHP_AMQP_G(v) ZEND_MODULE_GLOBALS_ACCESSOR(amqp, v)

    #if defined(ZTS) && defined(COMPILE_DL_WEAK)
ZEND_TSRMLS_CACHE_EXTERN();
    #endif
#else
    #ifdef ZTS
        #define PHP_AMQP_G(v) TSRMG(amqp_globals_id, zend_amqp_globals *, v)
    #else
        #define PHP_AMQP_G(v) (amqp_globals.v)
    #endif
#endif

void php_amqp_error_clear(php_amqp_error *error);
void php_amqp_throw_error(php_amqp_error *error, zend_class_entry *exception_ce);
void php_amqp_throw_reply_error(amqp_rpc_reply_t reply, php_amqp_error *error, zend_class_entry *exception_ce);
php_amqp_error php_amqp_process_error(
    amqp_rpc_reply_t reply,
    amqp_connection_resource *connection_resource,
    amqp_channel_resource *channel_resource
);
bool php_amqp_handle_reply_error(
    amqp_rpc_reply_t reply,
    amqp_connection_resource *connection_resource,
    amqp_channel_resource *channel_resource,
    zend_class_entry *exception_ce
);

static inline bool php_amqp_handle_channel_error(
    amqp_rpc_reply_t reply,
    amqp_channel_resource *channel,
    zend_class_entry *exception_ce
)
{
    return php_amqp_handle_reply_error(reply, channel->connection_resource, channel, exception_ce);
}

void php_amqp_maybe_release_buffers_on_channel(
    amqp_connection_resource *connection_resource,
    amqp_channel_resource *channel_resource
);

bool php_amqp_is_valid_identifier(zend_string *val);
bool php_amqp_is_valid_credential(zend_string *val);
bool php_amqp_is_valid_port(zend_long val);
bool php_amqp_is_valid_timeout(double timeout);
bool php_amqp_parse_verify(const char *text, size_t length, bool *verify);
bool php_amqp_is_valid_sasl_method(zend_long method);
bool php_amqp_is_valid_channel_max(zend_long val);
bool php_amqp_is_valid_frame_size_max(zend_long val);
bool php_amqp_is_valid_heartbeat(zend_long val);
bool php_amqp_is_valid_prefetch_count(zend_long val);
bool php_amqp_is_valid_prefetch_size(zend_long val);

#endif /* PHP_AMQP_H */
