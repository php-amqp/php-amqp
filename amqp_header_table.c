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

#include <float.h>
#include <math.h>

#include "php.h"
#include "zend_exceptions.h"
#include "zend_interfaces.h"
#include "ext/spl/spl_array.h"

/* ZEND_LONG_FMT expands to PRId64/PRId32, which PHP 7.4 on Windows does not pull in */
#if HAVE_INTTYPES_H || defined(PHP_WIN32)
    #include <inttypes.h>
#endif

#include "php_amqp.h"
#include "amqp_serialization.h"
#include "amqp_value.h"
#include "amqp_decimal.h"
#include "amqp_timestamp.h"
#include "amqp_type.h"
#include "amqp_header_table.h"

static zend_class_entry *amqp_boolean_class_entry;
static zend_class_entry *amqp_int8_class_entry;
static zend_class_entry *amqp_uint8_class_entry;
static zend_class_entry *amqp_int16_class_entry;
static zend_class_entry *amqp_uint16_class_entry;
static zend_class_entry *amqp_int32_class_entry;
static zend_class_entry *amqp_uint32_class_entry;
static zend_class_entry *amqp_int64_class_entry;
static zend_class_entry *amqp_uint64_class_entry;
static zend_class_entry *amqp_float32_class_entry;
static zend_class_entry *amqp_float64_class_entry;
static zend_class_entry *amqp_long_string_class_entry;
static zend_class_entry *amqp_bytes_class_entry;
static zend_class_entry *amqp_field_array_class_entry;
static zend_class_entry *amqp_void_class_entry;
zend_class_entry *amqp_header_table_class_entry;

/* The classes are final, the property of each lives in the first slot */
#define PHP_AMQP_FIELD_VALUE_SLOT 0

typedef struct {
    char kind;
    const char *name;
    zend_class_entry **ce;
    /* Range of the integer types */
    int64_t min;
    uint64_t max;
} php_amqp_field_type;

/* One value class per AMQP field type. The kinds are the tags rabbitmq-c writes. RabbitMQ reads some integer tags
 * differently, e.g. it reads "L" as signed and forwards it as "l", so the broker may change such fields */
static const php_amqp_field_type php_amqp_field_types[] = {
    {AMQP_FIELD_KIND_BOOLEAN,   "Boolean",     &amqp_boolean_class_entry,      0,         0         },
    {AMQP_FIELD_KIND_I8,        "Int8",        &amqp_int8_class_entry,         INT8_MIN,  INT8_MAX  },
    {AMQP_FIELD_KIND_U8,        "UInt8",       &amqp_uint8_class_entry,        0,         UINT8_MAX },
    {AMQP_FIELD_KIND_I16,       "Int16",       &amqp_int16_class_entry,        INT16_MIN, INT16_MAX },
    {AMQP_FIELD_KIND_U16,       "UInt16",      &amqp_uint16_class_entry,       0,         UINT16_MAX},
    {AMQP_FIELD_KIND_I32,       "Int32",       &amqp_int32_class_entry,        INT32_MIN, INT32_MAX },
    {AMQP_FIELD_KIND_U32,       "UInt32",      &amqp_uint32_class_entry,       0,         UINT32_MAX},
    {AMQP_FIELD_KIND_I64,       "Int64",       &amqp_int64_class_entry,        INT64_MIN, INT64_MAX },
    {AMQP_FIELD_KIND_U64,       "UInt64",      &amqp_uint64_class_entry,       0,         UINT64_MAX},
    {AMQP_FIELD_KIND_F32,       "Float32",     &amqp_float32_class_entry,      0,         0         },
    {AMQP_FIELD_KIND_F64,       "Float64",     &amqp_float64_class_entry,      0,         0         },
    {AMQP_FIELD_KIND_DECIMAL,   "Decimal",     &amqp_decimal_class_entry,      0,         0         },
    {AMQP_FIELD_KIND_UTF8,      "LongString",  &amqp_long_string_class_entry,  0,         0         },
    {AMQP_FIELD_KIND_BYTES,     "Bytes",       &amqp_bytes_class_entry,        0,         0         },
    {AMQP_FIELD_KIND_ARRAY,     "FieldArray",  &amqp_field_array_class_entry,  0,         0         },
    {AMQP_FIELD_KIND_TABLE,     "HeaderTable", &amqp_header_table_class_entry, 0,         0         },
    {AMQP_FIELD_KIND_TIMESTAMP, "Timestamp",   &amqp_timestamp_class_entry,    0,         0         },
    {AMQP_FIELD_KIND_VOID,      "_Void",       &amqp_void_class_entry,         0,         0         },
};

#define PHP_AMQP_FIELD_TYPES_COUNT (sizeof(php_amqp_field_types) / sizeof(php_amqp_field_types[0]))

static const php_amqp_field_type *php_amqp_field_type_find(char kind)
{
    for (size_t i = 0; i < PHP_AMQP_FIELD_TYPES_COUNT; i++) {
        if (php_amqp_field_types[i].kind == kind) {
            return &php_amqp_field_types[i];
        }
    }

    return NULL;
}

static const php_amqp_field_type *php_amqp_field_type_of(zend_class_entry *ce)
{
    for (size_t i = 0; i < PHP_AMQP_FIELD_TYPES_COUNT; i++) {
        if (*php_amqp_field_types[i].ce == ce) {
            return &php_amqp_field_types[i];
        }
    }

    return NULL;
}

char php_amqp_field_value_kind(zend_class_entry *ce)
{
    const php_amqp_field_type *type = php_amqp_field_type_of(ce);

    return type ? type->kind : 0;
}

static bool php_amqp_field_value_is_field(zval *value)
{
    return Z_TYPE_P(value) == IS_OBJECT && php_amqp_field_type_of(Z_OBJCE_P(value)) != NULL;
}

/* An integer of any AMQP width, a magnitude of up to 2^64 - 1 does not fit int64_t */
typedef struct {
    bool negative;
    uint64_t magnitude;
} php_amqp_integer;

/* Accepts an int, or a string of decimal digits with an optional minus sign for values beyond PHP_INT_MAX */
static bool php_amqp_integer_parse(zval *value, php_amqp_integer *result)
{
    const char *p, *end;

    if (Z_TYPE_P(value) == IS_LONG) {
        result->negative = Z_LVAL_P(value) < 0;
        /* Negating ZEND_LONG_MIN overflows, negate one more than it */
        result->magnitude = result->negative ? (uint64_t) -(Z_LVAL_P(value) + 1) + 1 : (uint64_t) Z_LVAL_P(value);
        return true;
    }

    if (Z_TYPE_P(value) != IS_STRING) {
        return false;
    }

    p = Z_STRVAL_P(value);
    end = p + Z_STRLEN_P(value);

    result->negative = p < end && *p == '-';
    if (result->negative) {
        p++;
    }

    if (p == end) {
        return false;
    }

    result->magnitude = 0;
    for (; p < end; p++) {
        uint64_t digit;

        if (*p < '0' || *p > '9') {
            return false;
        }

        digit = (uint64_t) (*p - '0');
        if (result->magnitude > (UINT64_MAX - digit) / 10) {
            return false;
        }
        result->magnitude = result->magnitude * 10 + digit;
    }

    if (result->magnitude == 0) {
        result->negative = false;
    }

    return true;
}

static bool php_amqp_integer_in_range(const php_amqp_integer *value, const php_amqp_field_type *type)
{
    if (value->negative) {
        return type->min < 0 && value->magnitude - 1 <= (uint64_t) -(type->min + 1);
    }

    return value->magnitude <= type->max;
}

static int64_t php_amqp_integer_to_signed(const php_amqp_integer *value)
{
    return value->negative ? -(int64_t) (value->magnitude - 1) - 1 : (int64_t) value->magnitude;
}

/* An int if it fits, a string of decimal digits otherwise */
static void php_amqp_integer_to_zval(bool negative, uint64_t magnitude, zval *result)
{
    if (negative && magnitude - 1 <= (uint64_t) ZEND_LONG_MAX) {
        ZVAL_LONG(result, -(zend_long) (magnitude - 1) - 1);
    } else if (!negative && magnitude <= (uint64_t) ZEND_LONG_MAX) {
        ZVAL_LONG(result, (zend_long) magnitude);
    } else {
        ZVAL_STR(result, zend_strpprintf(0, "%s%" PRIu64, negative ? "-" : "", magnitude));
    }
}

static void php_amqp_signed_to_zval(int64_t value, zval *result)
{
    if (value < 0) {
        php_amqp_integer_to_zval(true, (uint64_t) -(value + 1) + 1, result);
    } else {
        php_amqp_integer_to_zval(false, (uint64_t) value, result);
    }
}

static bool php_amqp_header_table_check_name(const char *name, size_t name_len)
{
    if (name_len > UINT8_MAX || memchr(name, '\0', name_len)) {
        zend_throw_exception(
            amqp_value_exception_class_entry,
            "AMQP table keys must fit in a short string and cannot contain NUL.",
            0
        );
        return false;
    }

    return true;
}

/* Writes a boolean, integer, float, string or void value to the field, throws and returns false if it does not fit */
static bool php_amqp_field_value_check(const php_amqp_field_type *type, zval *value, amqp_field_value_t *field)
{
    php_amqp_integer integer;
    double number;

    ZVAL_DEREF(value);

    switch (type->kind) {
        case AMQP_FIELD_KIND_BOOLEAN:
            if (Z_TYPE_P(value) != IS_TRUE && Z_TYPE_P(value) != IS_FALSE) {
                break;
            }
            field->value.boolean = Z_TYPE_P(value) == IS_TRUE;
            field->kind = AMQP_FIELD_KIND_BOOLEAN;
            return true;

        case AMQP_FIELD_KIND_I8:
        case AMQP_FIELD_KIND_U8:
        case AMQP_FIELD_KIND_I16:
        case AMQP_FIELD_KIND_U16:
        case AMQP_FIELD_KIND_I32:
        case AMQP_FIELD_KIND_U32:
        case AMQP_FIELD_KIND_I64:
        case AMQP_FIELD_KIND_U64:
            if (!php_amqp_integer_parse(value, &integer) || !php_amqp_integer_in_range(&integer, type)) {
                char min[24], max[24];

                snprintf(min, sizeof(min), "%" PRId64, type->min);
                snprintf(max, sizeof(max), "%" PRIu64, type->max);
                zend_throw_exception_ex(
                    amqp_value_exception_class_entry,
                    0,
                    "AMQP\\Values\\%s value must be an integer from %s to %s.",
                    type->name,
                    min,
                    max
                );
                return false;
            }

            switch (type->kind) {
                case AMQP_FIELD_KIND_I8:
                    field->value.i8 = (int8_t) php_amqp_integer_to_signed(&integer);
                    break;
                case AMQP_FIELD_KIND_U8:
                    field->value.u8 = (uint8_t) integer.magnitude;
                    break;
                case AMQP_FIELD_KIND_I16:
                    field->value.i16 = (int16_t) php_amqp_integer_to_signed(&integer);
                    break;
                case AMQP_FIELD_KIND_U16:
                    field->value.u16 = (uint16_t) integer.magnitude;
                    break;
                case AMQP_FIELD_KIND_I32:
                    field->value.i32 = (int32_t) php_amqp_integer_to_signed(&integer);
                    break;
                case AMQP_FIELD_KIND_U32:
                    field->value.u32 = (uint32_t) integer.magnitude;
                    break;
                case AMQP_FIELD_KIND_I64:
                    field->value.i64 = php_amqp_integer_to_signed(&integer);
                    break;
                default:
                    field->value.u64 = integer.magnitude;
                    break;
            }
            field->kind = type->kind;
            return true;

        case AMQP_FIELD_KIND_F32:
        case AMQP_FIELD_KIND_F64:
            if (Z_TYPE_P(value) == IS_DOUBLE) {
                number = Z_DVAL_P(value);
            } else if (Z_TYPE_P(value) == IS_LONG) {
                number = (double) Z_LVAL_P(value);
            } else {
                break;
            }

            if (type->kind == AMQP_FIELD_KIND_F64) {
                field->value.f64 = number;
            } else if (zend_finite(number) && fabs(number) > FLT_MAX) {
                /* Converting a finite double beyond the float range is undefined */
                zend_throw_exception(
                    amqp_value_exception_class_entry,
                    "AMQP\\Values\\Float32 value is out of range.",
                    0
                );
                return false;
            } else {
                field->value.f32 = (float) number;
            }
            field->kind = type->kind;
            return true;

        case AMQP_FIELD_KIND_UTF8:
        case AMQP_FIELD_KIND_BYTES:
            if (Z_TYPE_P(value) != IS_STRING) {
                break;
            }
#if SIZE_MAX > UINT32_MAX
            if (Z_STRLEN_P(value) > UINT32_MAX) {
                zend_throw_exception(
                    amqp_value_exception_class_entry,
                    "AMQP string field exceeds the wire length limit.",
                    0
                );
                return false;
            }
#endif
            field->value.bytes.len = Z_STRLEN_P(value);
            field->value.bytes.bytes = Z_STRVAL_P(value);
            field->kind = type->kind;
            return true;

        case AMQP_FIELD_KIND_VOID:
            field->kind = AMQP_FIELD_KIND_VOID;
            return true;

        default:
            break;
    }

    zend_throw_exception_ex(amqp_value_exception_class_entry, 0, "Invalid value for AMQP\\Values\\%s.", type->name);
    return false;
}

/* The value of the first property slot, throws and returns NULL if it is not initialized */
static zval *php_amqp_field_value_slot(zend_object *object)
{
    zval *value = OBJ_PROP_NUM(object, PHP_AMQP_FIELD_VALUE_SLOT);

    if (Z_ISUNDEF_P(value)) {
        zend_throw_exception_ex(
            amqp_value_exception_class_entry,
            0,
            "%s is not initialized.",
            ZSTR_VAL(object->ce->name)
        );
        return NULL;
    }

    return value;
}

bool php_amqp_field_value_scalar_to_amqp(zend_object *object, char kind, amqp_field_value_t *field)
{
    zval *value;

    if (kind == AMQP_FIELD_KIND_VOID) {
        field->kind = AMQP_FIELD_KIND_VOID;
        return true;
    }

    if (!(value = php_amqp_field_value_slot(object))) {
        return false;
    }

    return php_amqp_field_value_check(php_amqp_field_type_find(kind), value, field);
}

zval *php_amqp_field_array_values(zend_object *array)
{
    zval *values = php_amqp_field_value_slot(array);

    if (values && Z_TYPE_P(values) != IS_ARRAY) {
        zend_throw_exception(amqp_value_exception_class_entry, "Invalid value for AMQP\\Values\\FieldArray.", 0);
        return NULL;
    }

    return values;
}

zval *php_amqp_header_table_fields(zend_object *table)
{
    zval *fields = php_amqp_field_value_slot(table);

    if (fields && Z_TYPE_P(fields) != IS_ARRAY) {
        zend_throw_exception(amqp_value_exception_class_entry, "Invalid value for AMQP\\Values\\HeaderTable.", 0);
        return NULL;
    }

    return fields;
}

static void php_amqp_field_value_scalar_from_amqp(const amqp_field_value_t *field, zval *result)
{
    switch (field->kind) {
        case AMQP_FIELD_KIND_BOOLEAN:
            ZVAL_BOOL(result, field->value.boolean);
            break;
        case AMQP_FIELD_KIND_I8:
            php_amqp_signed_to_zval(field->value.i8, result);
            break;
        case AMQP_FIELD_KIND_U8:
            php_amqp_integer_to_zval(false, field->value.u8, result);
            break;
        case AMQP_FIELD_KIND_I16:
            php_amqp_signed_to_zval(field->value.i16, result);
            break;
        case AMQP_FIELD_KIND_U16:
            php_amqp_integer_to_zval(false, field->value.u16, result);
            break;
        case AMQP_FIELD_KIND_I32:
            php_amqp_signed_to_zval(field->value.i32, result);
            break;
        case AMQP_FIELD_KIND_U32:
            php_amqp_integer_to_zval(false, field->value.u32, result);
            break;
        case AMQP_FIELD_KIND_I64:
            php_amqp_signed_to_zval(field->value.i64, result);
            break;
        case AMQP_FIELD_KIND_U64:
            php_amqp_integer_to_zval(false, field->value.u64, result);
            break;
        case AMQP_FIELD_KIND_F32:
            ZVAL_DOUBLE(result, (double) field->value.f32);
            break;
        case AMQP_FIELD_KIND_F64:
            ZVAL_DOUBLE(result, field->value.f64);
            break;
        case AMQP_FIELD_KIND_UTF8:
        case AMQP_FIELD_KIND_BYTES:
            if (field->value.bytes.len) {
                ZVAL_STRINGL(result, field->value.bytes.bytes, field->value.bytes.len);
            } else {
                ZVAL_EMPTY_STRING(result);
            }
            break;
        default:
            ZVAL_NULL(result);
            break;
    }
}

/* Takes over the value, which is NULL for AMQP\Values\_Void */
static void php_amqp_field_value_init(zval *result, const php_amqp_field_type *type, zval *value)
{
    object_init_ex(result, *type->ce);

    if (value) {
        zend_update_property(*type->ce, Z_OBJ_P(result), ZEND_STRL("value"), value);
        zval_ptr_dtor(value);
    }
}

/* Takes over the fields */
static void php_amqp_header_table_init(zval *result, zval *fields)
{
    object_init_ex(result, amqp_header_table_class_entry);
    zend_update_property(amqp_header_table_class_entry, Z_OBJ_P(result), ZEND_STRL("fields"), fields);
    zval_ptr_dtor(fields);
}

static bool php_amqp_field_value_from_amqp(amqp_field_value_t *field, zval *result, zend_ulong depth);

bool php_amqp_header_table_from_amqp(amqp_table_t *table, zval *result, zend_ulong depth)
{
    zval fields;

    array_init_size(&fields, table->num_entries > 0 ? (uint32_t) table->num_entries : 0);

    for (int i = 0; i < table->num_entries; i++) {
        amqp_table_entry_t *entry = &table->entries[i];
        zval field;

        if (!php_amqp_field_value_from_amqp(&entry->value, &field, depth + 1)) {
            zval_ptr_dtor(&fields);
            return false;
        }

        zend_symtable_str_update(
            Z_ARRVAL(fields),
            entry->key.len ? (const char *) entry->key.bytes : "",
            entry->key.len,
            &field
        );
    }

    php_amqp_header_table_init(result, &fields);

    return true;
}

static bool php_amqp_field_value_from_amqp(amqp_field_value_t *field, zval *result, zend_ulong depth)
{
    const php_amqp_field_type *type = php_amqp_field_type_find(field->kind);
    zval value;

    if (depth > PHP_AMQP_G(deserialization_depth)) {
        zend_throw_exception_ex(
            amqp_exception_class_entry,
            0,
            "Maximum deserialization depth limit of " ZEND_LONG_FMT " reached while deserializing value",
            PHP_AMQP_G(deserialization_depth)
        );
        return false;
    }

    if (!type) {
        zend_throw_exception_ex(amqp_value_exception_class_entry, 0, "Unsupported AMQP field type '%c'.", field->kind);
        return false;
    }

    switch (field->kind) {
        case AMQP_FIELD_KIND_ARRAY:
            array_init_size(&value, field->value.array.num_entries > 0 ? (uint32_t) field->value.array.num_entries : 0);

            for (int i = 0; i < field->value.array.num_entries; i++) {
                zval entry;

                if (!php_amqp_field_value_from_amqp(&field->value.array.entries[i], &entry, depth + 1)) {
                    zval_ptr_dtor(&value);
                    return false;
                }

                add_next_index_zval(&value, &entry);
            }

            php_amqp_field_value_init(result, type, &value);
            return true;

        case AMQP_FIELD_KIND_TABLE:
            return php_amqp_header_table_from_amqp(&field->value.table, result, depth);

        case AMQP_FIELD_KIND_TIMESTAMP:
            /* Passed as digits, a float cannot hold every 64-bit value */
            php_amqp_integer_to_zval(false, field->value.u64, &value);
            convert_to_string(&value);

            object_init_ex(result, amqp_timestamp_class_entry);
            zend_call_method_with_1_params(
                Z_OBJ_P(result),
                amqp_timestamp_class_entry,
                NULL,
                "__construct",
                NULL,
                &value
            );
            zval_ptr_dtor(&value);
            break;

        case AMQP_FIELD_KIND_DECIMAL: {
            zval exponent;

#if SIZEOF_ZEND_LONG == 4
            if (field->value.decimal.value > ZEND_LONG_MAX) {
                zend_throw_exception(
                    amqp_value_exception_class_entry,
                    "AMQP decimal significand exceeds PHP_INT_MAX.",
                    0
                );
                return false;
            }
#endif
            ZVAL_LONG(&exponent, field->value.decimal.decimals);
            ZVAL_LONG(&value, field->value.decimal.value);

            object_init_ex(result, amqp_decimal_class_entry);
            zend_call_method_with_2_params(
                Z_OBJ_P(result),
                amqp_decimal_class_entry,
                NULL,
                "__construct",
                NULL,
                &exponent,
                &value
            );
            break;
        }

        case AMQP_FIELD_KIND_VOID:
            php_amqp_field_value_init(result, type, NULL);
            return true;

        default:
            php_amqp_field_value_scalar_from_amqp(field, &value);

            /* Only UInt64 takes the digits of values beyond PHP_INT_MAX, which only 32-bit PHP has for the others */
            if (Z_TYPE(value) == IS_STRING && field->kind != AMQP_FIELD_KIND_U64 &&
                field->kind != AMQP_FIELD_KIND_UTF8 && field->kind != AMQP_FIELD_KIND_BYTES) {
                zval_ptr_dtor(&value);
                zend_throw_exception_ex(
                    amqp_value_exception_class_entry,
                    0,
                    "AMQP\\Values\\%s value exceeds PHP_INT_MAX.",
                    type->name
                );
                return false;
            }

            php_amqp_field_value_init(result, type, &value);
            return true;
    }

    if (EG(exception)) {
        zval_ptr_dtor(result);
        ZVAL_UNDEF(result);
        return false;
    }

    return true;
}

static bool php_amqp_field_value_from_zval(zval *value, zval *result, zend_ulong depth);

/* Converts the elements of an array to value objects */
static bool php_amqp_field_array_values_from_array(zval *array, zval *result, zend_ulong depth)
{
    zval snapshot, *entry;

    /* toAmqpValue() of an element may change the array */
    ZVAL_COPY(&snapshot, array);
    array_init_size(result, zend_hash_num_elements(Z_ARRVAL(snapshot)));

    ZEND_HASH_FOREACH_VAL(Z_ARRVAL(snapshot), entry)
        zval field;

        if (!php_amqp_field_value_from_zval(entry, &field, depth + 1)) {
            zval_ptr_dtor(result);
            zval_ptr_dtor(&snapshot);
            return false;
        }

        add_next_index_zval(result, &field);
    ZEND_HASH_FOREACH_END();

    zval_ptr_dtor(&snapshot);

    return true;
}

/* Converts the values of an array to value objects, keyed by field name */
static bool php_amqp_header_table_fields_from_array(zval *array, zval *result, zend_ulong depth)
{
    zval snapshot, *entry;
    zend_string *key;
    zend_ulong index;

    ZVAL_COPY(&snapshot, array);
    array_init_size(result, zend_hash_num_elements(Z_ARRVAL(snapshot)));

    ZEND_HASH_FOREACH_KEY_VAL(Z_ARRVAL(snapshot), index, key, entry)
        zend_string *name = key ? zend_string_copy(key) : zend_long_to_str((zend_long) index);
        zval field;

        if (!php_amqp_header_table_check_name(ZSTR_VAL(name), ZSTR_LEN(name)) ||
            !php_amqp_field_value_from_zval(entry, &field, depth + 1)) {
            zend_string_release(name);
            zval_ptr_dtor(result);
            zval_ptr_dtor(&snapshot);
            return false;
        }

        zend_symtable_update(Z_ARRVAL_P(result), name, &field);
        zend_string_release(name);
    ZEND_HASH_FOREACH_END();

    zval_ptr_dtor(&snapshot);

    return true;
}

bool php_amqp_header_table_from_array(zval *array, zval *result, zend_ulong depth)
{
    zval fields;

    if (!php_amqp_header_table_fields_from_array(array, &fields, depth)) {
        return false;
    }

    php_amqp_header_table_init(result, &fields);

    return true;
}

/* Infers the type of a plain value like publishing it does, value objects of a field type are kept */
static bool php_amqp_field_value_from_zval(zval *value, zval *result, zend_ulong depth)
{
    zval normalized;
    char kind;

    if (depth > PHP_AMQP_G(serialization_depth)) {
        zend_throw_exception_ex(
            amqp_exception_class_entry,
            0,
            "Maximum serialization depth of " ZEND_LONG_FMT " reached while serializing value",
            PHP_AMQP_G(serialization_depth)
        );
        return false;
    }

    ZVAL_DEREF(value);

    switch (Z_TYPE_P(value)) {
        case IS_TRUE:
        case IS_FALSE:
            kind = AMQP_FIELD_KIND_BOOLEAN;
            ZVAL_COPY(&normalized, value);
            break;
        case IS_LONG:
            kind = AMQP_FIELD_KIND_I64;
            ZVAL_COPY(&normalized, value);
            break;
        case IS_DOUBLE:
            kind = AMQP_FIELD_KIND_F64;
            ZVAL_COPY(&normalized, value);
            break;
        case IS_STRING:
            kind = AMQP_FIELD_KIND_UTF8;
            ZVAL_COPY(&normalized, value);
            break;
        case IS_NULL:
            php_amqp_field_value_init(result, php_amqp_field_type_find(AMQP_FIELD_KIND_VOID), NULL);
            return true;
        case IS_ARRAY: {
            zend_string *key;

            ZEND_HASH_FOREACH_STR_KEY(Z_ARRVAL_P(value), key)
                if (key) {
                    return php_amqp_header_table_from_array(value, result, depth);
                }
            ZEND_HASH_FOREACH_END();

            kind = AMQP_FIELD_KIND_ARRAY;
            if (!php_amqp_field_array_values_from_array(value, &normalized, depth)) {
                return false;
            }
            break;
        }
        case IS_OBJECT:
            if (php_amqp_field_value_is_field(value)) {
                ZVAL_COPY(result, value);
                return true;
            } else if (instanceof_function(Z_OBJCE_P(value), amqp_value_class_entry)) {
                zval amqp_value;
                bool converted;

                ZVAL_UNDEF(&amqp_value);
                zend_call_method_with_0_params(Z_OBJ_P(value), Z_OBJCE_P(value), NULL, "toamqpvalue", &amqp_value);
                if (EG(exception)) {
                    zval_ptr_dtor(&amqp_value);
                    return false;
                }

                converted = php_amqp_field_value_from_zval(&amqp_value, result, depth + 1);
                zval_ptr_dtor(&amqp_value);

                return converted;
            }
            ZEND_FALLTHROUGH;
        default:
            zend_throw_exception_ex(
                amqp_value_exception_class_entry,
                0,
                "Cannot use a value of type %s as AMQP field value.",
                zend_zval_type_name(value)
            );
            return false;
    }

    php_amqp_field_value_init(result, php_amqp_field_type_find(kind), &normalized);

    return true;
}

/* Initializes the value property of a boolean, integer, float or string class with the value receiving it would
 * produce, e.g. the single precision value of a Float32 */
static void php_amqp_field_value_construct(zend_object *object, zval *value)
{
    const php_amqp_field_type *type = php_amqp_field_type_of(object->ce);
    amqp_field_value_t field;
    zval normalized;

    if (php_amqp_readonly_property_initialized(object, object->ce, ZEND_STRL("value")) ||
        !php_amqp_field_value_check(type, value, &field)) {
        return;
    }

    php_amqp_field_value_scalar_from_amqp(&field, &normalized);
    zend_update_property(object->ce, object, ZEND_STRL("value"), &normalized);
    zval_ptr_dtor(&normalized);
}

/* {{{ proto AMQP\Values\Boolean::__construct(bool value) */
static PHP_METHOD(amqp_boolean_class, __construct)
{
    bool flag;
    zval value;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_BOOL(flag)
    ZEND_PARSE_PARAMETERS_END();

    ZVAL_BOOL(&value, flag);
    php_amqp_field_value_construct(Z_OBJ_P(getThis()), &value);
}
/* }}} */

/* {{{ proto AMQP\Values\Int8::__construct(int value)
Shared by the integer classes but UInt64 */
static PHP_METHOD(amqp_long_class, __construct)
{
    zend_long number;
    zval value;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_LONG(number)
    ZEND_PARSE_PARAMETERS_END();

    ZVAL_LONG(&value, number);
    php_amqp_field_value_construct(Z_OBJ_P(getThis()), &value);
}
/* }}} */

/* {{{ proto AMQP\Values\UInt64::__construct(int|string value)
A string of decimal digits reaches the values beyond PHP_INT_MAX */
static PHP_METHOD(amqp_uint64_class, __construct)
{
    zend_string *digits;
    zend_long number;
    zval value;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_STR_OR_LONG(digits, number)
    ZEND_PARSE_PARAMETERS_END();

    if (digits) {
        ZVAL_STR(&value, digits);
    } else {
        ZVAL_LONG(&value, number);
    }
    php_amqp_field_value_construct(Z_OBJ_P(getThis()), &value);
}
/* }}} */

/* {{{ proto AMQP\Values\Float32::__construct(float value)
Shared by Float32 and Float64 */
static PHP_METHOD(amqp_double_class, __construct)
{
    double number;
    zval value;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_DOUBLE(number)
    ZEND_PARSE_PARAMETERS_END();

    ZVAL_DOUBLE(&value, number);
    php_amqp_field_value_construct(Z_OBJ_P(getThis()), &value);
}
/* }}} */

/* {{{ proto AMQP\Values\LongString::__construct(string value)
Shared by LongString and Bytes */
static PHP_METHOD(amqp_string_class, __construct)
{
    zend_string *string;
    zval value;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_STR(string)
    ZEND_PARSE_PARAMETERS_END();

    ZVAL_STR(&value, string);
    php_amqp_field_value_construct(Z_OBJ_P(getThis()), &value);
}
/* }}} */

/* {{{ proto mixed AMQP\Values\Int8::getValue() */
static PHP_METHOD(amqp_field_value_class, getValue)
{
    zval *value;

    PHP_AMQP_NOPARAMS()

    if (!(value = php_amqp_field_value_slot(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    RETURN_COPY(value);
}
/* }}} */

/* {{{ proto AMQP\Values\Int8::toAmqpValue() */
static PHP_METHOD(amqp_field_value_class, toAmqpValue)
{
    PHP_AMQP_NOPARAMS()

    RETURN_OBJ_COPY(Z_OBJ_P(getThis()));
}
/* }}} */

/* {{{ proto array AMQP\Values\Int8::__serialize() */
static PHP_METHOD(amqp_field_value_class, __serialize)
{
    PHP_AMQP_NOPARAMS()

    php_amqp_serialize_properties(Z_OBJ_P(getThis()), return_value);
}
/* }}} */

/* {{{ proto void AMQP\Values\Int8::__unserialize(array data)
Rejects a value that does not fit the type */
static PHP_METHOD(amqp_field_value_class, __unserialize)
{
    const php_amqp_field_type *type = php_amqp_field_type_of(Z_OBJCE_P(getThis()));
    amqp_field_value_t field;
    HashTable *data;
    zval *value, *entry;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "h", &data) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_unserialize_properties(Z_OBJ_P(getThis()), data);
    if (EG(exception)) {
        RETURN_THROWS();
    }

    switch (type->kind) {
        case AMQP_FIELD_KIND_VOID:
            return;

        case AMQP_FIELD_KIND_ARRAY:
            if (!(value = php_amqp_field_array_values(Z_OBJ_P(getThis())))) {
                RETURN_THROWS();
            }

            ZEND_HASH_FOREACH_VAL(Z_ARRVAL_P(value), entry)
                if (!php_amqp_field_value_is_field(entry)) {
                    zend_throw_exception(
                        amqp_value_exception_class_entry,
                        "AMQP\\Values\\FieldArray values must be value objects of an AMQP field type.",
                        0
                    );
                    RETURN_THROWS();
                }
            ZEND_HASH_FOREACH_END();
            return;

        default:
            if (!(value = php_amqp_field_value_slot(Z_OBJ_P(getThis()))) ||
                !php_amqp_field_value_check(type, value, &field)) {
                RETURN_THROWS();
            }
            return;
    }
}
/* }}} */

/* {{{ proto AMQP\Values\FieldArray::__construct(array values = [])
Plain values get the type publishing them would */
static PHP_METHOD(amqp_field_array_class, __construct)
{
    zval *values = NULL, normalized, empty;

    ZEND_PARSE_PARAMETERS_START(0, 1)
    Z_PARAM_OPTIONAL
    Z_PARAM_ARRAY(values)
    ZEND_PARSE_PARAMETERS_END();

    if (php_amqp_readonly_property_initialized(Z_OBJ_P(getThis()), amqp_field_array_class_entry, ZEND_STRL("value"))) {
        RETURN_THROWS();
    }

    if (!values) {
        ZVAL_EMPTY_ARRAY(&empty);
        values = &empty;
    }

    if (!php_amqp_field_array_values_from_array(values, &normalized, 1)) {
        RETURN_THROWS();
    }

    zend_update_property(amqp_field_array_class_entry, Z_OBJ_P(getThis()), ZEND_STRL("value"), &normalized);
    zval_ptr_dtor(&normalized);
}
/* }}} */

/* {{{ proto AMQP\Values\_Void::__construct() */
static PHP_METHOD(amqp_void_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

/* {{{ proto null AMQP\Values\_Void::getValue() */
static PHP_METHOD(amqp_void_class, getValue)
{
    PHP_AMQP_NOPARAMS()

    RETURN_NULL();
}
/* }}} */

/* {{{ proto AMQP\Values\HeaderTable::__construct(array fields = [])
Plain values get the type publishing them would */
static PHP_METHOD(amqp_header_table_class, __construct)
{
    zval *fields = NULL, normalized, empty;

    ZEND_PARSE_PARAMETERS_START(0, 1)
    Z_PARAM_OPTIONAL
    Z_PARAM_ARRAY(fields)
    ZEND_PARSE_PARAMETERS_END();

    if (php_amqp_readonly_property_initialized(
            Z_OBJ_P(getThis()),
            amqp_header_table_class_entry,
            ZEND_STRL("fields")
        )) {
        RETURN_THROWS();
    }

    if (!fields) {
        ZVAL_EMPTY_ARRAY(&empty);
        fields = &empty;
    }

    if (!php_amqp_header_table_fields_from_array(fields, &normalized, 0)) {
        RETURN_THROWS();
    }

    zend_update_property(amqp_header_table_class_entry, Z_OBJ_P(getThis()), ZEND_STRL("fields"), &normalized);
    zval_ptr_dtor(&normalized);
}
/* }}} */

/* {{{ proto bool AMQP\Values\HeaderTable::has(string name) */
static PHP_METHOD(amqp_header_table_class, has)
{
    zend_string *name;
    zval *fields;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_STR(name)
    ZEND_PARSE_PARAMETERS_END();

    if (!(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    RETURN_BOOL(zend_symtable_find(Z_ARRVAL_P(fields), name) != NULL);
}
/* }}} */

/* {{{ proto ?AMQP\Values\Value AMQP\Values\HeaderTable::get(string name) */
static PHP_METHOD(amqp_header_table_class, get)
{
    zend_string *name;
    zval *fields, *field;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_STR(name)
    ZEND_PARSE_PARAMETERS_END();

    if (!(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    if (!(field = zend_symtable_find(Z_ARRVAL_P(fields), name))) {
        RETURN_NULL();
    }

    RETURN_COPY(field);
}
/* }}} */

/* {{{ proto AMQP\Values\HeaderTable AMQP\Values\HeaderTable::with(string name, mixed value)
Adds or replaces a field in a copy of the table, a plain value gets the type publishing it would */
static PHP_METHOD(amqp_header_table_class, with)
{
    zend_string *name;
    zval *value, *fields, field, copy;

    ZEND_PARSE_PARAMETERS_START(2, 2)
    Z_PARAM_STR(name)
    Z_PARAM_ZVAL(value)
    ZEND_PARSE_PARAMETERS_END();

    if (!(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    if (!php_amqp_header_table_check_name(ZSTR_VAL(name), ZSTR_LEN(name)) ||
        !php_amqp_field_value_from_zval(value, &field, 1)) {
        RETURN_THROWS();
    }

    ZVAL_ARR(&copy, zend_array_dup(Z_ARRVAL_P(fields)));
    zend_symtable_update(Z_ARRVAL(copy), name, &field);

    php_amqp_header_table_init(return_value, &copy);
}
/* }}} */

/* {{{ proto AMQP\Values\HeaderTable AMQP\Values\HeaderTable::without(string name)
Removes a field from a copy of the table */
static PHP_METHOD(amqp_header_table_class, without)
{
    zend_string *name;
    zval *fields, copy;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_STR(name)
    ZEND_PARSE_PARAMETERS_END();

    if (!(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    if (!zend_symtable_find(Z_ARRVAL_P(fields), name)) {
        RETURN_OBJ_COPY(Z_OBJ_P(getThis()));
    }

    ZVAL_ARR(&copy, zend_array_dup(Z_ARRVAL_P(fields)));
    zend_symtable_del(Z_ARRVAL(copy), name);

    php_amqp_header_table_init(return_value, &copy);
}
/* }}} */

/* {{{ proto array AMQP\Values\HeaderTable::getFields() */
static PHP_METHOD(amqp_header_table_class, getFields)
{
    zval *fields;

    PHP_AMQP_NOPARAMS()

    if (!(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    RETURN_COPY(fields);
}
/* }}} */

/* {{{ proto int AMQP\Values\HeaderTable::count() */
static PHP_METHOD(amqp_header_table_class, count)
{
    zval *fields;

    PHP_AMQP_NOPARAMS()

    if (!(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    RETURN_LONG(zend_hash_num_elements(Z_ARRVAL_P(fields)));
}
/* }}} */

/* {{{ proto Iterator AMQP\Values\HeaderTable::getIterator() */
static PHP_METHOD(amqp_header_table_class, getIterator)
{
    zval *fields;

    PHP_AMQP_NOPARAMS()

    if (!(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    object_init_ex(return_value, spl_ce_ArrayIterator);
    zend_call_known_instance_method_with_1_params(
        spl_ce_ArrayIterator->constructor,
        Z_OBJ_P(return_value),
        NULL,
        fields
    );
}
/* }}} */

/* {{{ proto string AMQP\Values\HeaderTable::encode()
The AMQP field table wire format as rabbitmq-c writes it, including the 32-bit length */
static PHP_METHOD(amqp_header_table_class, encode)
{
    amqp_table_t *table;
    zend_string *encoded;
    size_t size = 4096, offset;
    int status;

    PHP_AMQP_NOPARAMS()

    if (!(table = php_amqp_type_zval_to_amqp_table(getThis()))) {
        RETURN_THROWS();
    }

    while (1) {
        amqp_bytes_t buffer;

        encoded = zend_string_alloc(size, 0);
        buffer.len = size;
        buffer.bytes = ZSTR_VAL(encoded);
        offset = 0;

        status = amqp_encode_table(buffer, table, &offset);
        if (status != AMQP_STATUS_TABLE_TOO_BIG || size > UINT32_MAX) {
            break;
        }

        zend_string_efree(encoded);
        size *= 2;
    }

    php_amqp_type_free_amqp_table(table);

    if (status != AMQP_STATUS_OK) {
        zend_string_efree(encoded);
        zend_throw_exception_ex(
            amqp_value_exception_class_entry,
            0,
            "Cannot encode the AMQP field table: %s",
            amqp_error_string2(status)
        );
        RETURN_THROWS();
    }

    encoded = zend_string_truncate(encoded, offset, 0);
    ZSTR_VAL(encoded)[offset] = '\0';

    RETURN_NEW_STR(encoded);
}
/* }}} */

/* {{{ proto AMQP\Values\HeaderTable AMQP\Values\HeaderTable::decode(string encoded)
Reads the format encode() writes */
static PHP_METHOD(amqp_header_table_class, decode)
{
    zend_string *encoded;
    amqp_bytes_t buffer;
    amqp_pool_t pool;
    amqp_table_t table;
    size_t offset = 0;
    int status;

    ZEND_PARSE_PARAMETERS_START(1, 1)
    Z_PARAM_STR(encoded)
    ZEND_PARSE_PARAMETERS_END();

    buffer.len = ZSTR_LEN(encoded);
    buffer.bytes = ZSTR_VAL(encoded);

    init_amqp_pool(&pool, 4096);

    status = amqp_decode_table(buffer, &pool, &table, &offset);
    if (status != AMQP_STATUS_OK || offset != ZSTR_LEN(encoded)) {
        zend_throw_exception(amqp_value_exception_class_entry, "Cannot decode the AMQP field table.", 0);
    } else {
        php_amqp_header_table_from_amqp(&table, return_value, 0);
    }

    empty_amqp_pool(&pool);
}
/* }}} */

/* {{{ proto AMQP\Values\HeaderTable AMQP\Values\HeaderTable::toAmqpValue() */
static PHP_METHOD(amqp_header_table_class, toAmqpValue)
{
    PHP_AMQP_NOPARAMS()

    RETURN_OBJ_COPY(Z_OBJ_P(getThis()));
}
/* }}} */

/* {{{ proto array AMQP\Values\HeaderTable::__serialize() */
static PHP_METHOD(amqp_header_table_class, __serialize)
{
    PHP_AMQP_NOPARAMS()

    php_amqp_serialize_properties(Z_OBJ_P(getThis()), return_value);
}
/* }}} */

/* {{{ proto void AMQP\Values\HeaderTable::__unserialize(array data)
Rejects fields that are not value objects of an AMQP field type */
static PHP_METHOD(amqp_header_table_class, __unserialize)
{
    HashTable *data;
    zval *fields, *field;
    zend_string *key;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "h", &data) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_unserialize_properties(Z_OBJ_P(getThis()), data);
    if (EG(exception) || !(fields = php_amqp_header_table_fields(Z_OBJ_P(getThis())))) {
        RETURN_THROWS();
    }

    ZEND_HASH_FOREACH_STR_KEY_VAL(Z_ARRVAL_P(fields), key, field)
        if (key && !php_amqp_header_table_check_name(ZSTR_VAL(key), ZSTR_LEN(key))) {
            RETURN_THROWS();
        }

        if (!php_amqp_field_value_is_field(field)) {
            zend_throw_exception(
                amqp_value_exception_class_entry,
                "AMQP\\Values\\HeaderTable fields must be value objects of an AMQP field type.",
                0
            );
            RETURN_THROWS();
        }
    ZEND_HASH_FOREACH_END();
}
/* }}} */

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_field_value_class_toAmqpValue, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_field_value_class_serialize, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_field_value_class_unserialize, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

#define PHP_AMQP_FIELD_VALUE_ARGINFO(group, type)                                                                      \
    ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_##group##_class_construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 1)             \
        ZEND_ARG_TYPE_MASK(0, value, type, NULL)                                                                       \
    ZEND_END_ARG_INFO()                                                                                                \
                                                                                                                       \
    ZEND_BEGIN_ARG_WITH_RETURN_TYPE_MASK_EX(arginfo_amqp_##group##_class_getValue, 0, 0, type)                         \
    ZEND_END_ARG_INFO                                                                                                  \
    ()

PHP_AMQP_FIELD_VALUE_ARGINFO(boolean, MAY_BE_BOOL)
PHP_AMQP_FIELD_VALUE_ARGINFO(long, MAY_BE_LONG)
PHP_AMQP_FIELD_VALUE_ARGINFO(uint64, MAY_BE_LONG | MAY_BE_STRING)
PHP_AMQP_FIELD_VALUE_ARGINFO(double, MAY_BE_DOUBLE)
PHP_AMQP_FIELD_VALUE_ARGINFO(string, MAY_BE_STRING)

#define PHP_AMQP_FIELD_VALUE_FUNCTIONS(group)                                                                          \
    static const zend_function_entry amqp_##group##_class_functions[] = {                                              \
        PHP_ME(amqp_##group##_class, __construct, arginfo_amqp_##group##_class_construct, ZEND_ACC_PUBLIC) PHP_ME(amqp_field_value_class, getValue, arginfo_amqp_##group##_class_getValue, ZEND_ACC_PUBLIC) PHP_ME(amqp_field_value_class, toAmqpValue, arginfo_amqp_field_value_class_toAmqpValue, ZEND_ACC_PUBLIC) PHP_ME(amqp_field_value_class, __serialize, arginfo_amqp_field_value_class_serialize, ZEND_ACC_PUBLIC) PHP_ME(amqp_field_value_class, __unserialize, arginfo_amqp_field_value_class_unserialize, ZEND_ACC_PUBLIC) {NULL, NULL, NULL} \
    };

PHP_AMQP_FIELD_VALUE_FUNCTIONS(boolean)
PHP_AMQP_FIELD_VALUE_FUNCTIONS(long)
PHP_AMQP_FIELD_VALUE_FUNCTIONS(uint64)
PHP_AMQP_FIELD_VALUE_FUNCTIONS(double)
PHP_AMQP_FIELD_VALUE_FUNCTIONS(string)

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_field_array_class_construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, values, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_field_array_class_getValue, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

static const zend_function_entry amqp_field_array_class_functions[] = {
    PHP_ME(amqp_field_array_class, __construct, arginfo_amqp_field_array_class_construct, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_field_value_class, getValue, arginfo_amqp_field_array_class_getValue, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_field_value_class, toAmqpValue, arginfo_amqp_field_value_class_toAmqpValue, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_field_value_class, __serialize, arginfo_amqp_field_value_class_serialize, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_field_value_class, __unserialize, arginfo_amqp_field_value_class_unserialize, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_void_class_construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_MASK_EX(arginfo_amqp_void_class_getValue, 0, 0, MAY_BE_NULL)
ZEND_END_ARG_INFO
()

    static const zend_function_entry amqp_void_class_functions[] = {
    PHP_ME(amqp_void_class, __construct, arginfo_amqp_void_class_construct, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_void_class, getValue, arginfo_amqp_void_class_getValue, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_field_value_class, toAmqpValue, arginfo_amqp_field_value_class_toAmqpValue, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_field_value_class, __serialize, arginfo_amqp_field_value_class_serialize, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_field_value_class, __unserialize, arginfo_amqp_field_value_class_unserialize, ZEND_ACC_PUBLIC)

        {NULL, NULL, NULL}
};

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_header_table_class_construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, fields, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_header_table_class_has, ZEND_SEND_BY_VAL, 1, _IS_BOOL, 0)
    ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_header_table_class_get, 0, 1, AMQP\\Values\\Value, 1)
    ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_header_table_class_with, 0, 2, AMQP\\Values\\HeaderTable, 0)
    ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO(0, value, IS_MIXED, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_header_table_class_without, 0, 1, AMQP\\Values\\HeaderTable, 0)
    ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_header_table_class_getFields, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_header_table_class_count, ZEND_SEND_BY_VAL, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_header_table_class_getIterator, 0, 0, Iterator, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_header_table_class_encode, ZEND_SEND_BY_VAL, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_amqp_header_table_class_decode, 0, 1, AMQP\\Values\\HeaderTable, 0)
    ZEND_ARG_TYPE_INFO(0, encoded, IS_STRING, 0)
ZEND_END_ARG_INFO()

static const zend_function_entry amqp_header_table_class_functions[] = {
    PHP_ME(amqp_header_table_class, __construct, arginfo_amqp_header_table_class_construct, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, has, arginfo_amqp_header_table_class_has, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, get, arginfo_amqp_header_table_class_get, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, with, arginfo_amqp_header_table_class_with, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, without, arginfo_amqp_header_table_class_without, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, getFields, arginfo_amqp_header_table_class_getFields, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, count, arginfo_amqp_header_table_class_count, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, getIterator, arginfo_amqp_header_table_class_getIterator, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, encode, arginfo_amqp_header_table_class_encode, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, decode, arginfo_amqp_header_table_class_decode, ZEND_ACC_PUBLIC | ZEND_ACC_STATIC)
    PHP_ME(amqp_header_table_class, toAmqpValue, arginfo_amqp_field_value_class_toAmqpValue, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, __serialize, arginfo_amqp_field_value_class_serialize, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_header_table_class, __unserialize, arginfo_amqp_field_value_class_unserialize, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

/* A final readonly class in AMQP\Values implementing AMQP\Values\Value. The value property has the given type, none
 * for a type mask of 0 */
static zend_class_entry *php_amqp_register_field_value_class(
    const char *name,
    const zend_function_entry *functions,
    const char *property,
    uint32_t type_mask
)
{
    zend_class_entry ce, *registered;
    char class_name[64];
    size_t class_name_len = (size_t) snprintf(class_name, sizeof(class_name), "AMQP\\Values\\%s", name);

    INIT_CLASS_ENTRY_EX(ce, class_name, class_name_len, functions);
    ce.ce_flags |= ZEND_ACC_FINAL | ZEND_ACC_READONLY_CLASS | ZEND_ACC_NO_DYNAMIC_PROPERTIES;
    registered = zend_register_internal_class(&ce);
    zend_class_implements(registered, 1, amqp_value_class_entry);

    if (type_mask) {
        zend_string *property_name = zend_string_init(property, strlen(property), 1);
        zval undef;

        ZVAL_UNDEF(&undef);
        zend_declare_typed_property(
            registered,
            property_name,
            &undef,
            ZEND_ACC_PRIVATE | ZEND_ACC_READONLY,
            NULL,
            (zend_type) ZEND_TYPE_INIT_MASK(type_mask)
        );
        zend_string_release(property_name);
    }

    return registered;
}

/* A bound that exceeds a PHP int is a string of decimal digits, like the values of UInt64 beyond PHP_INT_MAX */
static void php_amqp_declare_integer_constant(zend_class_entry *ce, const char *name, bool negative, uint64_t magnitude)
{
    char digits[24];
    size_t len;

    if (!negative && magnitude <= (uint64_t) ZEND_LONG_MAX) {
        zend_declare_class_constant_long(ce, name, strlen(name), (zend_long) magnitude);
        return;
    }

    if (negative && magnitude - 1 <= (uint64_t) ZEND_LONG_MAX) {
        zend_declare_class_constant_long(ce, name, strlen(name), -(zend_long) (magnitude - 1) - 1);
        return;
    }

    len = (size_t) snprintf(digits, sizeof(digits), "%s%" PRIu64, negative ? "-" : "", magnitude);
    zend_declare_class_constant_stringl(ce, name, strlen(name), digits, len);
}

PHP_MINIT_FUNCTION(amqp_header_table)
{
    amqp_boolean_class_entry =
        php_amqp_register_field_value_class("Boolean", amqp_boolean_class_functions, "value", MAY_BE_BOOL);
    amqp_int8_class_entry =
        php_amqp_register_field_value_class("Int8", amqp_long_class_functions, "value", MAY_BE_LONG);
    amqp_uint8_class_entry =
        php_amqp_register_field_value_class("UInt8", amqp_long_class_functions, "value", MAY_BE_LONG);
    amqp_int16_class_entry =
        php_amqp_register_field_value_class("Int16", amqp_long_class_functions, "value", MAY_BE_LONG);
    amqp_uint16_class_entry =
        php_amqp_register_field_value_class("UInt16", amqp_long_class_functions, "value", MAY_BE_LONG);
    amqp_int32_class_entry =
        php_amqp_register_field_value_class("Int32", amqp_long_class_functions, "value", MAY_BE_LONG);
    amqp_uint32_class_entry =
        php_amqp_register_field_value_class("UInt32", amqp_long_class_functions, "value", MAY_BE_LONG);
    amqp_int64_class_entry =
        php_amqp_register_field_value_class("Int64", amqp_long_class_functions, "value", MAY_BE_LONG);
    amqp_uint64_class_entry = php_amqp_register_field_value_class(
        "UInt64",
        amqp_uint64_class_functions,
        "value",
        MAY_BE_LONG | MAY_BE_STRING
    );
    amqp_float32_class_entry =
        php_amqp_register_field_value_class("Float32", amqp_double_class_functions, "value", MAY_BE_DOUBLE);
    amqp_float64_class_entry =
        php_amqp_register_field_value_class("Float64", amqp_double_class_functions, "value", MAY_BE_DOUBLE);
    amqp_long_string_class_entry =
        php_amqp_register_field_value_class("LongString", amqp_string_class_functions, "value", MAY_BE_STRING);
    amqp_bytes_class_entry =
        php_amqp_register_field_value_class("Bytes", amqp_string_class_functions, "value", MAY_BE_STRING);
    amqp_field_array_class_entry =
        php_amqp_register_field_value_class("FieldArray", amqp_field_array_class_functions, "value", MAY_BE_ARRAY);
    amqp_void_class_entry = php_amqp_register_field_value_class("_Void", amqp_void_class_functions, NULL, 0);

    amqp_header_table_class_entry =
        php_amqp_register_field_value_class("HeaderTable", amqp_header_table_class_functions, "fields", MAY_BE_ARRAY);
    zend_class_implements(amqp_header_table_class_entry, 2, zend_ce_aggregate, zend_ce_countable);

    /* MIN and MAX of the integer types, the only types with a range */
    for (size_t i = 0; i < PHP_AMQP_FIELD_TYPES_COUNT; i++) {
        const php_amqp_field_type *type = &php_amqp_field_types[i];

        if (type->max == 0) {
            continue;
        }

        php_amqp_declare_integer_constant(
            *type->ce,
            "MIN",
            type->min < 0,
            type->min < 0 ? (uint64_t) -(type->min + 1) + 1 : (uint64_t) type->min
        );
        php_amqp_declare_integer_constant(*type->ce, "MAX", false, type->max);
    }

    return SUCCESS;
}
