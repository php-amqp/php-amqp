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
#include "zend_enum.h"
#include "zend_exceptions.h"
#include "Zend/zend_interfaces.h"

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
    #include <rabbitmq-c/framing.h>
#else
    #include <amqp.h>
    #include <amqp_framing.h>
#endif

#ifdef PHP_WIN32
    #include "win32/unistd.h"
    #include <stdint.h>
    #include "win32/signal.h"
#else
    #include <signal.h>
    #include <stdint.h>
    #include <unistd.h>
#endif

#if HAVE_INTTYPES_H
    #include <inttypes.h>
#endif

#include "amqp_basic_properties.h"
#include "php_amqp.h"
#include "amqp_deprecated_aliases.h"
#include "amqp_enums.h"
#include "amqp_timestamp.h"
#include "amqp_decimal.h"
#include "amqp_serialization.h"
#include "amqp_type.h"
#include "amqp_header_table.h"

void php_amqp_basic_properties_table_to_zval_internal(amqp_table_t *table, zval *result, zend_ulong depth);
void php_amqp_basic_properties_array_to_zval_internal(amqp_array_t *array, zval *result, zend_ulong depth);
bool php_amqp_basic_properties_value_to_zval_internal(amqp_field_value_t *value, zval *result, zend_ulong depth);

zend_class_entry *amqp_basic_properties_class_entry;
#define this_ce amqp_basic_properties_class_entry

static zend_object_handlers amqp_basic_properties_object_handlers;

static inline amqp_basic_properties_object *php_amqp_basic_properties_object_fetch(zend_object *obj)
{
    return (amqp_basic_properties_object *) ((char *) obj - offsetof(amqp_basic_properties_object, zo));
}

static zend_object *amqp_basic_properties_ctor(zend_class_entry *ce)
{
    amqp_basic_properties_object *properties = (amqp_basic_properties_object *)
        ecalloc(1, sizeof(amqp_basic_properties_object) + zend_object_properties_size(ce));

    zend_object_std_init(&properties->zo, ce);
    object_properties_init(&properties->zo, ce);

    properties->zo.handlers = &amqp_basic_properties_object_handlers;

    return &properties->zo;
}

static void amqp_basic_properties_free(zend_object *object)
{
    amqp_basic_properties_object *properties = php_amqp_basic_properties_object_fetch(object);

    if (properties->header_table) {
        php_amqp_type_free_amqp_table(properties->header_table);
        properties->header_table = NULL;
    }

    zend_object_std_dtor(&properties->zo);
}

static zend_object *amqp_basic_properties_clone(zend_object *object)
{
    zend_object *clone = amqp_basic_properties_ctor(object->ce);
    amqp_basic_properties_object *source = php_amqp_basic_properties_object_fetch(object);

    zend_objects_clone_members(clone, object);

    if (source->header_table) {
        php_amqp_basic_properties_object_fetch(clone)->header_table =
            php_amqp_type_copy_amqp_table(source->header_table);
    }

    return clone;
}

/* var_dump() shows the headers where the headers property used to be, right after contentEncoding */
static HashTable *amqp_basic_properties_get_properties_for(zend_object *object, zend_prop_purpose purpose)
{
    HashTable *properties, *result;
    zend_property_info *after;
    zend_string *key;
    zval *value;

    if (purpose != ZEND_PROP_PURPOSE_DEBUG) {
        return zend_std_get_properties_for(object, purpose);
    }

    properties = zend_std_get_properties(object);
    after = zend_hash_str_find_ptr(&this_ce->properties_info, ZEND_STRL("contentEncoding"));
    result = zend_new_array(zend_hash_num_elements(properties) + 1);

    ZEND_HASH_FOREACH_STR_KEY_VAL_IND(properties, key, value)
    Z_TRY_ADDREF_P(value);
    zend_hash_add_new(result, key, value);

    if (after && key && zend_string_equals(key, after->name)) {
        zval headers;
        zend_string *headers_key =
            zend_mangle_property_name(ZSTR_VAL(this_ce->name), ZSTR_LEN(this_ce->name), ZEND_STRL("headers"), 0);

        php_amqp_basic_properties_headers(object, &headers);
        zend_hash_add_new(result, headers_key, &headers);
        zend_string_release(headers_key);
    }
ZEND_HASH_FOREACH_END ();

return result;
}

void php_amqp_basic_properties_to_zval(amqp_basic_properties_t *props, zval *obj)
{
    object_init_ex(obj, this_ce);

    php_amqp_basic_properties_extract(props, obj);
}

static void php_amqp_basic_properties_set_string_or_null(
    zend_object *obj,
    const char *name,
    size_t name_len,
    const char *value,
    size_t value_len
)
{
    if (value) {
        zend_update_property_stringl(this_ce, obj, name, name_len, value, value_len);
    } else {
        zend_update_property_null(this_ce, obj, name, name_len);
    }
}

static void php_amqp_basic_properties_set_header_table(zend_object *obj, amqp_table_t *table)
{
    amqp_basic_properties_object *properties = php_amqp_basic_properties_object_fetch(obj);

    if (properties->header_table) {
        php_amqp_type_free_amqp_table(properties->header_table);
    }
    properties->header_table = table;
}

void php_amqp_basic_properties_headers(zend_object *obj, zval *result)
{
    amqp_basic_properties_object *properties = php_amqp_basic_properties_object_fetch(obj);

    array_init(result);
    if (properties->header_table) {
        php_amqp_basic_properties_table_to_zval_internal(properties->header_table, result, 0);
    }
}

/* The last field of a name wins, like in the array of getHeaders() */
static amqp_field_value_t *php_amqp_basic_properties_find_header(zend_object *obj, const char *name, size_t name_len)
{
    amqp_table_t *table = php_amqp_basic_properties_object_fetch(obj)->header_table;

    if (!table) {
        return NULL;
    }

    for (int i = table->num_entries - 1; i >= 0; i--) {
        amqp_table_entry_t *entry = &table->entries[i];
        if (entry->key.len == name_len && memcmp(entry->key.bytes, name, name_len) == 0) {
            return &entry->value;
        }
    }

    return NULL;
}

bool php_amqp_basic_properties_has_header(zend_object *obj, const char *name, size_t name_len)
{
    return php_amqp_basic_properties_find_header(obj, name, name_len) != NULL;
}

void php_amqp_basic_properties_get_header(zend_object *obj, const char *name, size_t name_len, zval *result)
{
    amqp_field_value_t *value = php_amqp_basic_properties_find_header(obj, name, name_len);

    ZVAL_UNDEF(result);
    if (value && !php_amqp_basic_properties_value_to_zval_internal(value, result, 1) && !Z_ISUNDEF_P(result)) {
        zval_ptr_dtor(result);
        ZVAL_UNDEF(result);
    }
}

/* The properties are readonly, an AMQP\Envelope created with new initializes them to the constructor defaults */
void php_amqp_basic_properties_set_defaults(zval *obj)
{
    zend_object *object = Z_OBJ_P(obj);

    zend_update_property_null(this_ce, object, ZEND_STRL("contentType"));
    zend_update_property_null(this_ce, object, ZEND_STRL("contentEncoding"));
    zend_update_property_long(this_ce, object, ZEND_STRL("deliveryMode"), AMQP_DELIVERY_NONPERSISTENT);
    zend_update_property_long(this_ce, object, ZEND_STRL("priority"), 0);
    zend_update_property_null(this_ce, object, ZEND_STRL("correlationId"));
    zend_update_property_null(this_ce, object, ZEND_STRL("replyTo"));
    zend_update_property_null(this_ce, object, ZEND_STRL("expiration"));
    zend_update_property_null(this_ce, object, ZEND_STRL("messageId"));
    zend_update_property_null(this_ce, object, ZEND_STRL("timestamp"));
    zend_update_property_null(this_ce, object, ZEND_STRL("type"));
    zend_update_property_null(this_ce, object, ZEND_STRL("userId"));
    zend_update_property_null(this_ce, object, ZEND_STRL("appId"));
    zend_update_property_null(this_ce, object, ZEND_STRL("clusterId"));
}


/* {{{ proto AMQPBasicProperties::__construct() */
static PHP_METHOD(AMQPBasicProperties, __construct)
{
    char *content_type = NULL;
    size_t content_type_len = 0;

    char *content_encoding = NULL;
    size_t content_encoding_len = 0;

    zval *headers = NULL;

    zval *delivery_mode_zv = NULL;
    zend_long delivery_mode = AMQP_DELIVERY_NONPERSISTENT;
    zend_long priority = 0;

    char *correlation_id = NULL;
    size_t correlation_id_len = 0;

    char *reply_to = NULL;
    size_t reply_to_len = 0;

    char *expiration = NULL;
    size_t expiration_len = 0;

    char *message_id = NULL;
    size_t message_id_len = 0;

    zend_long timestamp = 0;
    bool timestamp_is_null = 1;

    char *type = NULL;
    size_t type_len = 0;

    char *user_id = NULL;
    size_t user_id_len = 0;

    char *app_id = NULL;
    size_t app_id_len = 0;

    char *cluster_id = NULL;
    size_t cluster_id_len = 0;

    if (zend_parse_parameters(
            ZEND_NUM_ARGS(),
            "|s!s!azls!s!s!s!l!s!s!s!s!",
            /* s */ &content_type,
            &content_type_len,
            /* s */ &content_encoding,
            &content_encoding_len,
            /* a */ &headers,
            /* z */ &delivery_mode_zv,
            /* l */ &priority,
            /* s */ &correlation_id,
            &correlation_id_len,
            /* s */ &reply_to,
            &reply_to_len,
            /* s */ &expiration,
            &expiration_len,
            /* s */ &message_id,
            &message_id_len,
            /* l */ &timestamp,
            &timestamp_is_null,
            /* s */ &type,
            &type_len,
            /* s */ &user_id,
            &user_id_len,
            /* s */ &app_id,
            &app_id_len,
            /* s */ &cluster_id,
            &cluster_id_len
        ) == FAILURE) {
        RETURN_THROWS();
    }

    zend_object *object = Z_OBJ_P(getThis());

    if (php_amqp_readonly_property_initialized(object, this_ce, ZEND_STRL("contentType"))) {
        RETURN_THROWS();
    }

    /* The headers get the AMQP types publishing them would, before any property is written */
    amqp_table_t *header_table = NULL;
    if (headers && zend_hash_num_elements(Z_ARRVAL_P(headers)) > 0) {
        header_table = php_amqp_type_zval_to_amqp_table(headers);
        if (!header_table) {
            RETURN_THROWS();
        }
    }

    /* Every property is readonly and written exactly once, absent values as null */
    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("contentType"), content_type, content_type_len);
    php_amqp_basic_properties_set_string_or_null(
        object,
        ZEND_STRL("contentEncoding"),
        content_encoding,
        content_encoding_len
    );
    php_amqp_basic_properties_set_header_table(object, header_table);

    if (delivery_mode_zv) {
        zend_object *delivery_mode_case;
        bool delivery_mode_is_null;

        /* Coerces scalars to int like an int parameter, honoring strict_types */
        if (!zend_parse_arg_obj_or_long(
                delivery_mode_zv,
                &delivery_mode_case,
                amqp_delivery_mode_class_entry,
                &delivery_mode,
                &delivery_mode_is_null,
                false,
                4
            )) {
            if (!EG(exception)) {
                zend_argument_type_error(
                    4,
                    "must be of type AMQP\\DeliveryMode|int, %s given",
                    zend_zval_type_name(delivery_mode_zv)
                );
            }
            RETURN_THROWS();
        }

        if (delivery_mode_case) {
            delivery_mode = Z_LVAL_P(zend_enum_fetch_case_value(delivery_mode_case));
        }
    }

    zend_update_property_long(this_ce, object, ZEND_STRL("deliveryMode"), delivery_mode);
    zend_update_property_long(this_ce, object, ZEND_STRL("priority"), priority);

    php_amqp_basic_properties_set_string_or_null(
        object,
        ZEND_STRL("correlationId"),
        correlation_id,
        correlation_id_len
    );
    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("replyTo"), reply_to, reply_to_len);
    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("expiration"), expiration, expiration_len);
    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("messageId"), message_id, message_id_len);

    if (timestamp_is_null) {
        zend_update_property_null(this_ce, object, ZEND_STRL("timestamp"));
    } else {
        zend_update_property_long(this_ce, object, ZEND_STRL("timestamp"), timestamp);
    }

    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("type"), type, type_len);
    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("userId"), user_id, user_id_len);
    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("appId"), app_id, app_id_len);
    php_amqp_basic_properties_set_string_or_null(object, ZEND_STRL("clusterId"), cluster_id, cluster_id_len);
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getContentType() */
static PHP_METHOD(AMQPBasicProperties, getContentType)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("contentType");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getContentEncoding() */
static PHP_METHOD(AMQPBasicProperties, getContentEncoding)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("contentEncoding");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getHeaders() */
static PHP_METHOD(AMQPBasicProperties, getHeaders)
{
    PHP_AMQP_NOPARAMS()
    php_amqp_basic_properties_headers(Z_OBJ_P(getThis()), return_value);
}
/* }}} */

/* {{{ proto AMQP\\Values\\HeaderTable AMQPBasicProperties::getHeaderTable()
Received headers keep their AMQP types, headers passed to the constructor have the types publishing them would */
static PHP_METHOD(AMQPBasicProperties, getHeaderTable)
{
    amqp_basic_properties_object *properties = php_amqp_basic_properties_object_fetch(Z_OBJ_P(getThis()));
    amqp_table_t empty = {0};

    PHP_AMQP_NOPARAMS()

    if (!php_amqp_header_table_from_amqp(
            properties->header_table ? properties->header_table : &empty,
            return_value,
            0
        )) {
        RETURN_THROWS();
    }
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getDeliveryMode() */
static PHP_METHOD(AMQPBasicProperties, getDeliveryMode)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("deliveryMode");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getPriority() */
static PHP_METHOD(AMQPBasicProperties, getPriority)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("priority");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getCorrelationId() */
static PHP_METHOD(AMQPBasicProperties, getCorrelationId)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("correlationId");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getReplyTo() */
static PHP_METHOD(AMQPBasicProperties, getReplyTo)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("replyTo");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getExpiration()
check amqp envelope */
static PHP_METHOD(AMQPBasicProperties, getExpiration)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("expiration");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getMessageId() */
static PHP_METHOD(AMQPBasicProperties, getMessageId)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("messageId");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getTimestamp() */
static PHP_METHOD(AMQPBasicProperties, getTimestamp)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("timestamp");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getType() */
static PHP_METHOD(AMQPBasicProperties, getType)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("type");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getUserId() */
static PHP_METHOD(AMQPBasicProperties, getUserId)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("userId");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getAppId() */
static PHP_METHOD(AMQPBasicProperties, getAppId)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("appId");
}
/* }}} */

/* {{{ proto AMQPBasicProperties::getClusterId() */
static PHP_METHOD(AMQPBasicProperties, getClusterId)
{
    zval rv;
    PHP_AMQP_NOPARAMS()
    PHP_AMQP_RETURN_THIS_PROP("clusterId");
}
/* }}} */

/* A plain name, or one mangled with this class like 2.x does, unless a subclass declares a property of that name */
static bool php_amqp_basic_properties_is_headers_key(zend_object *object, zend_string *key, const char *name)
{
    const char *class_name, *property_name;
    size_t property_name_len;
    bool result;

    zend_unmangle_property_name_ex(key, &class_name, &property_name, &property_name_len);

    if (property_name_len != strlen(name) || memcmp(property_name, name, property_name_len) != 0) {
        return false;
    }

    if (!class_name) {
        return !zend_hash_str_exists(&object->ce->properties_info, name, property_name_len);
    }

    if (class_name[0] == '*') {
        return false;
    }

    zend_string *declaring_class = zend_string_init(class_name, strlen(class_name), 0);
    result = zend_lookup_class_ex(declaring_class, NULL, ZEND_FETCH_CLASS_NO_AUTOLOAD) == this_ce;
    zend_string_release(declaring_class);

    return result;
}

/* {{{ proto array AMQP\\BasicProperties::__serialize()
Writes the properties under their plain names and the headers with their AMQP types under headerTable, see
__unserialize() */
static PHP_METHOD(AMQPBasicProperties, __serialize)
{
    amqp_basic_properties_object *properties = php_amqp_basic_properties_object_fetch(Z_OBJ_P(getThis()));
    zval header_table;

    PHP_AMQP_NOPARAMS()

    php_amqp_serialize_properties(Z_OBJ_P(getThis()), return_value);

    if (!EG(exception) && properties->header_table) {
        if (!php_amqp_header_table_from_amqp(properties->header_table, &header_table, 0)) {
            zval_ptr_dtor(return_value);
            RETURN_THROWS();
        }
        zend_hash_str_update(Z_ARRVAL_P(return_value), ZEND_STRL("headerTable"), &header_table);
    }
}
/* }}} */

/* {{{ proto void AMQP\\BasicProperties::__unserialize(array data)
Also accepts data serialized before the headers moved to the header table, and data serialized by 2.x, which mangles the
properties with the deprecated class name */
static PHP_METHOD(AMQPBasicProperties, __unserialize)
{
    HashTable *data;
    zend_object *object = Z_OBJ_P(getThis());
    zval *header_table = NULL, *headers = NULL, rest;
    zend_string *key;
    zval *value;
    amqp_table_t *table = NULL;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "h", &data) == FAILURE) {
        RETURN_THROWS();
    }

    if (php_amqp_readonly_property_initialized(object, this_ce, ZEND_STRL("contentType"))) {
        RETURN_THROWS();
    }

    /* The headers are no property, take them out before restoring the properties */
    array_init_size(&rest, zend_hash_num_elements(data));
    ZEND_HASH_FOREACH_STR_KEY_VAL(data, key, value)
        if (key && php_amqp_basic_properties_is_headers_key(object, key, "headerTable")) {
            header_table = value;
            continue;
        }
        if (key && php_amqp_basic_properties_is_headers_key(object, key, "headers")) {
            headers = value;
            continue;
        }
        Z_TRY_ADDREF_P(value);
        if (key) {
            zend_hash_add_new(Z_ARRVAL(rest), key, value);
        } else {
            zend_hash_next_index_insert_new(Z_ARRVAL(rest), value);
        }
    ZEND_HASH_FOREACH_END();

    php_amqp_unserialize_properties(object, Z_ARRVAL(rest));
    zval_ptr_dtor(&rest);

    if (EG(exception)) {
        RETURN_THROWS();
    }

    if (header_table) {
        ZVAL_DEREF(header_table);
        if (Z_TYPE_P(header_table) != IS_OBJECT || Z_OBJCE_P(header_table) != amqp_header_table_class_entry) {
            zend_value_error(
                "%s::__unserialize(): Argument #1 ($data) must hold an AMQP\\Values\\HeaderTable as headerTable",
                ZSTR_VAL(object->ce->name)
            );
            RETURN_THROWS();
        }
    } else if (headers) {
        ZVAL_DEREF(headers);
        if (Z_TYPE_P(headers) != IS_ARRAY) {
            zend_value_error(
                "%s::__unserialize(): Argument #1 ($data) must hold an array as headers",
                ZSTR_VAL(object->ce->name)
            );
            RETURN_THROWS();
        }
        if (zend_hash_num_elements(Z_ARRVAL_P(headers)) == 0) {
            headers = NULL;
        }
    }

    if (header_table || headers) {
        table = php_amqp_type_zval_to_amqp_table(header_table ? header_table : headers);
        if (!table) {
            RETURN_THROWS();
        }
    }

    php_amqp_basic_properties_set_header_table(object, table);
}
/* }}} */

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_basic_properties_class_serialize, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_unserialize,
    ZEND_SEND_BY_VAL,
    1,
    IS_VOID,
    0
)
    ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_basic_properties_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, contentType, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, contentEncoding, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, headers, IS_ARRAY, 0, "[]")
    ZEND_ARG_OBJ_TYPE_MASK(0, deliveryMode, AMQP\\DeliveryMode, MAY_BE_LONG, "AMQP\\DeliveryMode::Transient")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, priority, IS_LONG, 0, "0")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, correlationId, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, replyTo, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, expiration, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, messageId, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, timestamp, IS_LONG, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, type, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, userId, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, appId, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, clusterId, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getContentType,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getContentEncoding,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(
    arginfo_amqp_basic_properties_class_getHeaderTable,
    ZEND_SEND_BY_VAL,
    0,
    AMQP\\Values\\HeaderTable,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getHeaders,
    ZEND_SEND_BY_VAL,
    0,
    IS_ARRAY,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getDeliveryMode,
    ZEND_SEND_BY_VAL,
    0,
    IS_LONG,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getPriority,
    ZEND_SEND_BY_VAL,
    0,
    IS_LONG,
    0
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getCorrelationId,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getReplyTo,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getExpiration,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getMessageId,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getTimestamp,
    ZEND_SEND_BY_VAL,
    0,
    IS_LONG,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_basic_properties_class_getType, ZEND_SEND_BY_VAL, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getUserId,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_basic_properties_class_getAppId, ZEND_SEND_BY_VAL, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(
    arginfo_amqp_basic_properties_class_getClusterId,
    ZEND_SEND_BY_VAL,
    0,
    IS_STRING,
    1
)
ZEND_END_ARG_INFO()


zend_function_entry amqp_basic_properties_class_functions[] = {
        PHP_ME(AMQPBasicProperties, __construct, arginfo_amqp_basic_properties_class__construct, ZEND_ACC_PUBLIC | ZEND_ACC_CTOR)

        PHP_ME(AMQPBasicProperties, getContentType, arginfo_amqp_basic_properties_class_getContentType, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getContentEncoding, arginfo_amqp_basic_properties_class_getContentEncoding, ZEND_ACC_PUBLIC)

        PHP_ME(AMQPBasicProperties, getHeaders, arginfo_amqp_basic_properties_class_getHeaders, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getHeaderTable, arginfo_amqp_basic_properties_class_getHeaderTable, ZEND_ACC_PUBLIC)

        PHP_ME(AMQPBasicProperties, getDeliveryMode, arginfo_amqp_basic_properties_class_getDeliveryMode, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getPriority, arginfo_amqp_basic_properties_class_getPriority, ZEND_ACC_PUBLIC)

        PHP_ME(AMQPBasicProperties, getCorrelationId, arginfo_amqp_basic_properties_class_getCorrelationId, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getReplyTo, arginfo_amqp_basic_properties_class_getReplyTo, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getExpiration, arginfo_amqp_basic_properties_class_getExpiration, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getMessageId, arginfo_amqp_basic_properties_class_getMessageId, ZEND_ACC_PUBLIC)

        PHP_ME(AMQPBasicProperties, getTimestamp, arginfo_amqp_basic_properties_class_getTimestamp, ZEND_ACC_PUBLIC)

        PHP_ME(AMQPBasicProperties, getType, arginfo_amqp_basic_properties_class_getType, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getUserId, arginfo_amqp_basic_properties_class_getUserId, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getAppId, arginfo_amqp_basic_properties_class_getAppId, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, getClusterId, arginfo_amqp_basic_properties_class_getClusterId, ZEND_ACC_PUBLIC)

        PHP_ME(AMQPBasicProperties, __serialize, arginfo_amqp_basic_properties_class_serialize, ZEND_ACC_PUBLIC)
        PHP_ME(AMQPBasicProperties, __unserialize, arginfo_amqp_basic_properties_class_unserialize, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

PHP_MINIT_FUNCTION(amqp_basic_properties)
{
    zend_class_entry ce;

    INIT_NS_CLASS_ENTRY(ce, "AMQP", "BasicProperties", amqp_basic_properties_class_functions);
    ce.ce_flags |= ZEND_ACC_READONLY_CLASS | ZEND_ACC_NO_DYNAMIC_PROPERTIES;
    ce.create_object = amqp_basic_properties_ctor;
    this_ce = zend_register_internal_class(&ce);

    memcpy(&amqp_basic_properties_object_handlers, zend_get_std_object_handlers(), sizeof(zend_object_handlers));
    amqp_basic_properties_object_handlers.offset = offsetof(amqp_basic_properties_object, zo);
    amqp_basic_properties_object_handlers.free_obj = amqp_basic_properties_free;
    amqp_basic_properties_object_handlers.clone_obj = amqp_basic_properties_clone;
    amqp_basic_properties_object_handlers.get_properties_for = amqp_basic_properties_get_properties_for;
    php_amqp_register_deprecated_alias("AMQPBasicProperties", this_ce);

    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "contentType", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "contentEncoding", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "deliveryMode", IS_LONG, 0);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "priority", IS_LONG, 0);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "correlationId", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "replyTo", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "expiration", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "messageId", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "timestamp", IS_LONG, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "type", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "userId", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "appId", IS_STRING, 1);
    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "clusterId", IS_STRING, 1);

    return SUCCESS;
}

bool php_amqp_basic_properties_value_to_zval_internal(amqp_field_value_t *value, zval *result, zend_ulong depth)
{
    if (depth > PHP_AMQP_G(deserialization_depth)) {
        zend_throw_exception_ex(
            amqp_exception_class_entry,
            0,
            "Maximum deserialization depth limit of " ZEND_LONG_FMT " reached while deserializing value",
            PHP_AMQP_G(deserialization_depth)
        );
        return 0;
    }

    switch (value->kind) {
        case AMQP_FIELD_KIND_BOOLEAN:
            ZVAL_BOOL(result, value->value.boolean);
            break;

        case AMQP_FIELD_KIND_I8:
            ZVAL_LONG(result, value->value.i8);
            break;

        case AMQP_FIELD_KIND_U8:
            ZVAL_LONG(result, value->value.u8);
            break;

        case AMQP_FIELD_KIND_I16:
            ZVAL_LONG(result, value->value.i16);
            break;

        case AMQP_FIELD_KIND_U16:
            ZVAL_LONG(result, value->value.u16);
            break;

        case AMQP_FIELD_KIND_I32:
            ZVAL_LONG(result, value->value.i32);
            break;

        case AMQP_FIELD_KIND_U32:
            ZVAL_LONG(result, value->value.u32);
            break;

        case AMQP_FIELD_KIND_I64:
            ZVAL_LONG(result, value->value.i64);
            break;

        case AMQP_FIELD_KIND_U64:
            if (value->value.u64 > (uint64_t) ZEND_LONG_MAX) {
                ZVAL_DOUBLE(result, value->value.u64);
            } else {
                ZVAL_LONG(result, value->value.u64);
            }
            break;

        case AMQP_FIELD_KIND_F32:
            ZVAL_DOUBLE(result, value->value.f32);
            break;

        case AMQP_FIELD_KIND_F64:
            ZVAL_DOUBLE(result, value->value.f64);
            break;

        case AMQP_FIELD_KIND_UTF8:
        case AMQP_FIELD_KIND_BYTES:
            ZVAL_STRINGL(result, value->value.bytes.bytes, value->value.bytes.len);
            break;

        case AMQP_FIELD_KIND_VOID:
            ZVAL_NULL(result);
            break;

        case AMQP_FIELD_KIND_ARRAY:
            array_init(result);
            php_amqp_basic_properties_array_to_zval_internal(&(value->value.array), result, depth);
            break;

        case AMQP_FIELD_KIND_TABLE:
            array_init(result);
            php_amqp_basic_properties_table_to_zval_internal(&(value->value.table), result, depth);
            break;

        case AMQP_FIELD_KIND_TIMESTAMP:
            php_amqp_timestamp_init(result, value->value.u64);
            break;

        case AMQP_FIELD_KIND_DECIMAL: {
            zval e;
            zval n;
            ZVAL_UNDEF(&e);
            ZVAL_UNDEF(&n);

            ZVAL_LONG(&e, value->value.decimal.decimals);
#if SIZEOF_ZEND_LONG == 4
            if (value->value.decimal.value > ZEND_LONG_MAX) {
                zend_throw_exception(
                    amqp_value_exception_class_entry,
                    "AMQP decimal significand exceeds PHP_INT_MAX.",
                    0
                );
                return false;
            }
#endif
            ZVAL_LONG(&n, value->value.decimal.value);

            object_init_ex(result, amqp_decimal_class_entry);

            zend_call_method_with_2_params(
                Z_OBJ_P(result),
                amqp_decimal_class_entry,
                NULL,
                "__construct",
                NULL,
                &e,
                &n
            );

            zval_ptr_dtor(&e);
            zval_ptr_dtor(&n);
            break;
        }

        default:
            return 0;
    }

    return 1;
}

void php_amqp_basic_properties_array_to_zval_internal(amqp_array_t *array, zval *result, zend_ulong depth)
{
    assert(Z_TYPE_P(result) == IS_ARRAY);

    int i;
    for (i = 0; i < array->num_entries; ++i) {
        zval result_nested;
        ZVAL_UNDEF(&result_nested);
        if (php_amqp_basic_properties_value_to_zval_internal(&(array->entries[i]), &result_nested, depth + 1)) {
            add_next_index_zval(result, &result_nested);
        } else if (!Z_ISUNDEF(result_nested)) {
            zval_ptr_dtor(&result_nested);
        }
    }
}

void php_amqp_basic_properties_table_to_zval_internal(amqp_table_t *table, zval *result, zend_ulong depth)
{
    int i;
    zval result_nested;

    assert(Z_TYPE_P(result) == IS_ARRAY);

    for (i = 0; i < table->num_entries; ++i) {
        amqp_table_entry_t *entry = &(table->entries[i]);
        ZVAL_UNDEF(&result_nested);
        if (php_amqp_basic_properties_value_to_zval_internal(&(entry->value), &result_nested, depth + 1)) {
            add_assoc_zval_ex(result, entry->key.bytes, entry->key.len, &result_nested);
        } else if (!Z_ISUNDEF(result_nested)) {
            zval_ptr_dtor(&result_nested);
        }
    }
}

void php_amqp_basic_properties_extract(amqp_basic_properties_t *props, zval *obj)
{
    if (props->_flags & AMQP_BASIC_CONTENT_TYPE_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("contentType"),
            (const char *) props->content_type.bytes,
            (size_t) props->content_type.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("contentType"));
    }

    if (props->_flags & AMQP_BASIC_CONTENT_ENCODING_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("contentEncoding"),
            (const char *) props->content_encoding.bytes,
            (size_t) props->content_encoding.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("contentEncoding"));
    }

    /* Copied as received, getHeaders() and getHeaderTable() convert it when called */
    if ((props->_flags & AMQP_BASIC_HEADERS_FLAG) && props->headers.num_entries > 0) {
        php_amqp_basic_properties_set_header_table(Z_OBJ_P(obj), php_amqp_type_copy_amqp_table(&props->headers));
    }

    if (props->_flags & AMQP_BASIC_DELIVERY_MODE_FLAG) {
        zend_update_property_long(this_ce, Z_OBJ_P(obj), ZEND_STRL("deliveryMode"), (zend_long) props->delivery_mode);
    } else {
        /* BC */
        zend_update_property_long(this_ce, Z_OBJ_P(obj), ZEND_STRL("deliveryMode"), AMQP_DELIVERY_NONPERSISTENT);
    }

    if (props->_flags & AMQP_BASIC_PRIORITY_FLAG) {
        zend_update_property_long(this_ce, Z_OBJ_P(obj), ZEND_STRL("priority"), (zend_long) props->priority);
    } else {
        /* BC */
        zend_update_property_long(this_ce, Z_OBJ_P(obj), ZEND_STRL("priority"), 0);
    }

    if (props->_flags & AMQP_BASIC_CORRELATION_ID_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("correlationId"),
            (const char *) props->correlation_id.bytes,
            (size_t) props->correlation_id.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("correlationId"));
    }

    if (props->_flags & AMQP_BASIC_REPLY_TO_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("replyTo"),
            (const char *) props->reply_to.bytes,
            (size_t) props->reply_to.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("replyTo"));
    }

    if (props->_flags & AMQP_BASIC_EXPIRATION_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("expiration"),
            (const char *) props->expiration.bytes,
            (size_t) props->expiration.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("expiration"));
    }

    if (props->_flags & AMQP_BASIC_MESSAGE_ID_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("messageId"),
            (const char *) props->message_id.bytes,
            (size_t) props->message_id.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("messageId"));
    }

    if (props->_flags & AMQP_BASIC_TIMESTAMP_FLAG) {
        zend_update_property_long(this_ce, Z_OBJ_P(obj), ZEND_STRL("timestamp"), (zend_long) props->timestamp);
    } else {
        /* BC */
        zend_update_property_long(this_ce, Z_OBJ_P(obj), ZEND_STRL("timestamp"), 0);
    }

    if (props->_flags & AMQP_BASIC_TYPE_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("type"),
            (const char *) props->type.bytes,
            (size_t) props->type.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("type"));
    }

    if (props->_flags & AMQP_BASIC_USER_ID_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("userId"),
            (const char *) props->user_id.bytes,
            (size_t) props->user_id.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("userId"));
    }

    if (props->_flags & AMQP_BASIC_APP_ID_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("appId"),
            (const char *) props->app_id.bytes,
            (size_t) props->app_id.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("appId"));
    }

    if (props->_flags & AMQP_BASIC_CLUSTER_ID_FLAG) {
        zend_update_property_stringl(
            this_ce,
            Z_OBJ_P(obj),
            ZEND_STRL("clusterId"),
            (const char *) props->cluster_id.bytes,
            (size_t) props->cluster_id.len
        );
    } else {
        /* BC */
        zend_update_property_null(this_ce, Z_OBJ_P(obj), ZEND_STRL("clusterId"));
    }
}
