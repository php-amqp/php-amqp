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
#include "zend_exceptions.h"
#include "php_amqp.h"
#include "amqp_deprecated_aliases.h"
#include "amqp_serialization.h"
#include <inttypes.h>
#include "amqp_value.h"

zend_class_entry *amqp_timestamp_class_entry;
#define this_ce amqp_timestamp_class_entry

static const double AMQP_TIMESTAMP_MAX = 0xFFFFFFFFFFFFFFFFp0;
static const double AMQP_TIMESTAMP_MIN = 0;

/* Converts an int, a float or a string of decimal digits to the exact wire value, throws if it is out of range */
static bool php_amqp_timestamp_from_zval(zval *value, uint64_t *timestamp)
{
    switch (Z_TYPE_P(value)) {
        case IS_LONG:
            if (Z_LVAL_P(value) < 0) {
                break;
            }

            *timestamp = (uint64_t) Z_LVAL_P(value);
            return true;

        case IS_DOUBLE:
            /* NAN compares false to everything and would pass the range checks below */
            if (zend_isnan(Z_DVAL_P(value))) {
                zend_throw_exception(amqp_value_exception_class_entry, "The timestamp parameter must be a number.", 0);
                return false;
            }

            if (Z_DVAL_P(value) < AMQP_TIMESTAMP_MIN) {
                break;
            }

            if (Z_DVAL_P(value) > AMQP_TIMESTAMP_MAX) {
                zend_throw_exception_ex(
                    amqp_value_exception_class_entry,
                    0,
                    "The timestamp parameter must be less than %0.f.",
                    AMQP_TIMESTAMP_MAX
                );
                return false;
            }

            /* AMQP\Values\Timestamp::MAX is 2^64, which is out of range for uint64_t and converts differently per
             * platform */
            *timestamp = Z_DVAL_P(value) >= AMQP_TIMESTAMP_MAX ? UINT64_MAX : (uint64_t) floor(Z_DVAL_P(value));
            return true;

        case IS_STRING: {
            uint64_t result = 0;

            if (Z_STRLEN_P(value) == 0) {
                zend_throw_exception(
                    amqp_value_exception_class_entry,
                    "The timestamp parameter must be a string of decimal digits.",
                    0
                );
                return false;
            }

            for (size_t i = 0; i < Z_STRLEN_P(value); i++) {
                char c = Z_STRVAL_P(value)[i];

                if (c < '0' || c > '9') {
                    zend_throw_exception(
                        amqp_value_exception_class_entry,
                        "The timestamp parameter must be a string of decimal digits.",
                        0
                    );
                    return false;
                }

                if (result > (UINT64_MAX - (uint64_t) (c - '0')) / 10) {
                    zend_throw_exception_ex(
                        amqp_value_exception_class_entry,
                        0,
                        "The timestamp parameter must be less than %0.f.",
                        AMQP_TIMESTAMP_MAX
                    );
                    return false;
                }

                result = result * 10 + (uint64_t) (c - '0');
            }

            *timestamp = result;
            return true;
        }

        default:
            zend_argument_type_error(1, "must be of type int|float|string, %s given", zend_zval_value_name(value));
            return false;
    }

    zend_throw_exception_ex(
        amqp_value_exception_class_entry,
        0,
        "The timestamp parameter must be greater than %0.f.",
        AMQP_TIMESTAMP_MIN
    );
    return false;
}

static zend_string *php_amqp_timestamp_to_string(uint64_t timestamp)
{
    char buf[21];
    int len = snprintf(buf, sizeof(buf), "%" PRIu64, timestamp);

    return zend_string_init(buf, (size_t) len, 0);
}

static void php_amqp_timestamp_set(zend_object *object, uint64_t timestamp)
{
    zend_string *str = php_amqp_timestamp_to_string(timestamp);
    zend_update_property_str(this_ce, object, ZEND_STRL("timestamp"), str);
    zend_string_release(str);
}

void php_amqp_timestamp_init(zval *result, uint64_t timestamp)
{
    object_init_ex(result, this_ce);
    php_amqp_timestamp_set(Z_OBJ_P(result), timestamp);
}

bool php_amqp_timestamp_get(zend_object *object, uint64_t *timestamp)
{
    zval rv;
    zval *value = zend_read_property(this_ce, object, ZEND_STRL("timestamp"), 0, &rv);

    if (EG(exception)) {
        return false;
    }

    return php_amqp_timestamp_from_zval(value, timestamp);
}

/* {{{ proto AMQP\Values\Timestamp::__construct(int|float|string $timestamp)
 */
static PHP_METHOD(amqp_timestamp_class, __construct)
{
    zval *value;
    uint64_t timestamp;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_NUMBER_OR_STR(value)
    ZEND_PARSE_PARAMETERS_END();

    if (!php_amqp_timestamp_from_zval(value, &timestamp)) {
        return;
    }

    php_amqp_timestamp_set(Z_OBJ_P(getThis()), timestamp);
}
/* }}} */


/* {{{ proto string AMQP\Values\Timestamp::getTimestamp()
Get the exact timestamp as a string of decimal digits */
static PHP_METHOD(amqp_timestamp_class, getTimestamp)
{
    zval rv;
    PHP_AMQP_NOPARAMS()

    PHP_AMQP_RETURN_THIS_PROP("timestamp");
}
/* }}} */


/* {{{ proto string AMQP\Values\Timestamp::__toString()
Return timestamp as string */
static PHP_METHOD(amqp_timestamp_class, __toString)
{
    zval rv;
    PHP_AMQP_NOPARAMS()

    PHP_AMQP_RETURN_THIS_PROP("timestamp");
}
/* }}} */

/* {{{ proto string AMQPTimestamp::toAmqpValue()
Return timestamp as AMQPValue */
static PHP_METHOD(amqp_timestamp_class, toAmqpValue)
{
    PHP_AMQP_NOPARAMS()

    RETURN_ZVAL(getThis(), 1, 0);
}
/* }}} */


/* {{{ proto array AMQP\\Values\\Timestamp::__serialize()
Writes the properties under their plain names, see __unserialize() */
static PHP_METHOD(amqp_timestamp_class, __serialize)
{
    PHP_AMQP_NOPARAMS()

    php_amqp_serialize_properties(Z_OBJ_P(getThis()), return_value);
}
/* }}} */

/* {{{ proto void AMQP\\Values\\Timestamp::__unserialize(array data)
Also accepts data serialized by 2.x, which mangles the properties with the deprecated class name */
static PHP_METHOD(amqp_timestamp_class, __unserialize)
{
    HashTable *data;

    zend_string *key;
    zval *value;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "h", &data) == FAILURE) {
        RETURN_THROWS();
    }

    /* 2.x writes the timestamp as float, restore it as the exact string the property holds */
    data = zend_array_dup(data);

    ZEND_HASH_FOREACH_STR_KEY_VAL(data, key, value)
        const char *class_name, *property_name;
        size_t property_name_len;
        uint64_t timestamp;

        if (!key) {
            continue;
        }

        zend_unmangle_property_name_ex(key, &class_name, &property_name, &property_name_len);
        if (property_name_len != sizeof("timestamp") - 1 ||
            memcmp(property_name, "timestamp", property_name_len) != 0) {
            continue;
        }

        ZVAL_DEREF(value);
        if (Z_TYPE_P(value) != IS_LONG && Z_TYPE_P(value) != IS_DOUBLE && Z_TYPE_P(value) != IS_STRING) {
            continue;
        }

        if (!php_amqp_timestamp_from_zval(value, &timestamp)) {
            zend_array_destroy(data);
            RETURN_THROWS();
        }

        zval_ptr_dtor(value);
        ZVAL_STR(value, php_amqp_timestamp_to_string(timestamp));
    ZEND_HASH_FOREACH_END();

    php_amqp_unserialize_properties(Z_OBJ_P(getThis()), data);
    zend_array_destroy(data);
}
/* }}} */

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_timestamp_class_serialize, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_timestamp_class_unserialize, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_timestamp_class_construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 1)
    ZEND_ARG_TYPE_MASK(0, timestamp, MAY_BE_LONG | MAY_BE_DOUBLE | MAY_BE_STRING, NULL)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_timestamp_class_getTimestamp, ZEND_SEND_BY_VAL, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_timestamp_class_toString, ZEND_SEND_BY_VAL, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_timestamp_class_toAmqpValue, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

zend_function_entry amqp_timestamp_class_functions[] = {
	PHP_ME(amqp_timestamp_class, __construct, 	arginfo_amqp_timestamp_class_construct,	ZEND_ACC_PUBLIC)
	PHP_ME(amqp_timestamp_class, getTimestamp, 	arginfo_amqp_timestamp_class_getTimestamp,	ZEND_ACC_PUBLIC)
	PHP_ME(amqp_timestamp_class, __toString, 	arginfo_amqp_timestamp_class_toString,	ZEND_ACC_PUBLIC)
	PHP_ME(amqp_timestamp_class, toAmqpValue, 	arginfo_amqp_timestamp_class_toAmqpValue,	ZEND_ACC_PUBLIC)
	PHP_ME(amqp_timestamp_class, __serialize, arginfo_amqp_timestamp_class_serialize, ZEND_ACC_PUBLIC)
	PHP_ME(amqp_timestamp_class, __unserialize, arginfo_amqp_timestamp_class_unserialize, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};


PHP_MINIT_FUNCTION(amqp_timestamp)
{
    zend_class_entry ce;

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Values", "Timestamp", amqp_timestamp_class_functions);
    this_ce = zend_register_internal_class(&ce);
    php_amqp_register_deprecated_alias("AMQPTimestamp", this_ce);
    zend_class_implements(this_ce, 1, amqp_value_class_entry);
    this_ce->ce_flags |= ZEND_ACC_FINAL;
    this_ce->ce_flags |= ZEND_ACC_READONLY_CLASS | ZEND_ACC_NO_DYNAMIC_PROPERTIES;

    PHP_AMQP_DECLARE_READONLY_PROPERTY(this_ce, "timestamp", IS_STRING, 0);

    zend_declare_class_constant_double(this_ce, ZEND_STRL("MAX"), AMQP_TIMESTAMP_MAX);
    zend_declare_class_constant_double(this_ce, ZEND_STRL("MIN"), AMQP_TIMESTAMP_MIN);

    return SUCCESS;
}
