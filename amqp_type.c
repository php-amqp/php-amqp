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

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif
/* ZEND_LONG_FMT expands to PRId64/PRId32, which PHP 7.4 on Windows does not pull in */
#if HAVE_INTTYPES_H || defined(PHP_WIN32)
    #include <inttypes.h>
#endif

#include "Zend/zend_interfaces.h"
#include "Zend/zend_exceptions.h"
#include "amqp_value.h"
#include "amqp_decimal.h"
#include "amqp_timestamp.h"
#include "amqp_header_table.h"
#include "amqp_type.h"

#ifdef PHP_WIN32
    #define strtoimax _strtoi64
#endif

static void php_amqp_type_free_amqp_array_internal(amqp_array_t *array);
static void php_amqp_type_free_amqp_table_internal(amqp_table_t *object, bool clear_root);
void php_amqp_type_zval_to_amqp_array_internal(zval *value, amqp_array_t *arguments, zend_ulong depth);
void php_amqp_type_zval_to_amqp_container_internal(zval *array, amqp_field_value_t **field_ptr, zend_ulong depth);
void php_amqp_type_zval_to_amqp_table_internal(
    zval *array,
    amqp_table_t *amqp_table,
    zend_ulong depth,
    bool numeric_keys
);
bool php_amqp_type_zval_to_amqp_value_internal(
    zval *value,
    amqp_field_value_t **field_ptr,
    char *key,
    zend_ulong depth
);

amqp_bytes_t php_amqp_type_char_to_amqp_long(char const *cstr, size_t len)
{
    amqp_bytes_t result;

    if (len < 1) {
        return amqp_empty_bytes;
    }

    result.len = (size_t) len;
    result.bytes = (void *) cstr;

    return result;
}

void php_amqp_type_zval_to_amqp_container_internal(zval *array, amqp_field_value_t **field_ptr, zend_ulong depth)
{
    HashTable *ht;
    zend_string *key;
    amqp_field_value_t *field;

    ht = Z_ARRVAL_P(array);

    bool is_amqp_array = 1;

    ZEND_HASH_FOREACH_STR_KEY(ht, key)
        if (key) {
            is_amqp_array = 0;
            break;
        }
    ZEND_HASH_FOREACH_END ();

    field = *field_ptr;
    if (is_amqp_array) {
        field->kind = AMQP_FIELD_KIND_ARRAY;
        php_amqp_type_zval_to_amqp_array_internal(array, &field->value.array, depth);
    } else {
        field->kind = AMQP_FIELD_KIND_TABLE;
        php_amqp_type_zval_to_amqp_table_internal(array, &field->value.table, depth, depth > 0);
    }
}

/* Numeric keys are field names if numeric_keys is set, e.g. "1" of a header table, top-level arrays skip them */
void php_amqp_type_zval_to_amqp_table_internal(
    zval *array,
    amqp_table_t *amqp_table,
    zend_ulong depth,
    bool numeric_keys
)
{
    HashTable *ht;
    zval *value_nested;
    zend_string *zkey;
    zend_ulong index;
    char *key;
    size_t key_len;
    /* Holds integer keys converted to strings, key points into it after the block that fills it */
    char str[32];
    zval snapshot;
    ZVAL_COPY(&snapshot, array);
    ht = Z_ARRVAL(snapshot);

    uint32_t allocated = zend_hash_num_elements(ht);
    amqp_table->entries = (amqp_table_entry_t *) ecalloc((size_t) allocated, sizeof(amqp_table_entry_t));
    amqp_table->num_entries = 0;

    ZEND_HASH_FOREACH_KEY_VAL(ht, index, zkey, value_nested)
        char *string_key;
        amqp_table_entry_t *table_entry;
        amqp_field_value_t *field;

        if (EG(exception) || (uint32_t) amqp_table->num_entries >= allocated) {
            break;
        }

        /* Now pull the key */
        if (!zkey) {
            if (numeric_keys) {
                /* Convert to strings non-string keys */
                key_len = snprintf(str, sizeof(str), ZEND_LONG_FMT, (zend_long) index);
                key = str;
            } else {
                /* Skip things that are not strings */
                php_error_docref(NULL, E_WARNING, "Ignoring non-string header field '" ZEND_ULONG_FMT "'", index);

                continue;
            }
        } else {
            key_len = ZSTR_LEN(zkey);
            key = ZSTR_VAL(zkey);
        }

        if (key_len > UINT8_MAX || memchr(key, '\0', key_len)) {
            zend_throw_exception(
                amqp_exception_class_entry,
                "AMQP table keys must fit in a short string and cannot contain NUL.",
                0
            );
            break;
        }
        string_key = estrndup(key, key_len);

        /* Build the array */
        table_entry = &amqp_table->entries[amqp_table->num_entries++];
        field = &table_entry->value;

        if (!php_amqp_type_zval_to_amqp_value_internal(value_nested, &field, key, depth + 1)) {
            /* Reset entries counter back */
            amqp_table->num_entries--;
            efree(string_key);

            continue;
        }

        table_entry->key.bytes = string_key;
        table_entry->key.len = key_len;
    ZEND_HASH_FOREACH_END();
    zval_ptr_dtor(&snapshot);
}

void php_amqp_type_zval_to_amqp_array_internal(zval *value, amqp_array_t *arguments, zend_ulong depth)
{
    HashTable *ht;

    zval *value_nested;

    zend_ulong index;
    zend_string *zkey;
    zval snapshot;
    ZVAL_COPY(&snapshot, value);
    ht = Z_ARRVAL(snapshot);

    /* Allocate all the memory necessary for storing the arguments */
    uint32_t allocated = zend_hash_num_elements(ht);
    arguments->entries = (amqp_field_value_t *) ecalloc((size_t) allocated, sizeof(amqp_field_value_t));
    arguments->num_entries = 0;

    ZEND_HASH_FOREACH_KEY_VAL(ht, index, zkey, value_nested)
        char str[32];
        char *key;

        if (EG(exception) || (uint32_t) arguments->num_entries >= allocated) {
            break;
        }

        amqp_field_value_t *field = &arguments->entries[arguments->num_entries++];

        if (zkey) {
            key = ZSTR_VAL(zkey);
        } else {
            snprintf(str, sizeof(str), ZEND_LONG_FMT, (zend_long) index);
            key = str;
        }

        if (!php_amqp_type_zval_to_amqp_value_internal(value_nested, &field, key, depth)) {
            /* Reset entries counter back */
            arguments->num_entries--;

            continue;
        }
    ZEND_HASH_FOREACH_END ();
    zval_ptr_dtor(&snapshot);
}

/* Writes the field with the type of its value object, unlike plain values that get a type inferred */
static bool php_amqp_type_field_value_to_amqp_value_internal(
    zend_object *object,
    char kind,
    amqp_field_value_t *field,
    zend_ulong depth
)
{
    if (kind == AMQP_FIELD_KIND_ARRAY) {
        zval *values = php_amqp_field_array_values(object);
        if (!values) {
            return false;
        }

        field->kind = AMQP_FIELD_KIND_ARRAY;
        php_amqp_type_zval_to_amqp_array_internal(values, &field->value.array, depth + 1);

        return true;
    }

    if (!php_amqp_field_value_scalar_to_amqp(object, kind, field)) {
        return false;
    }

    /* The field owns its bytes, see php_amqp_type_free_amqp_table() */
    if (kind == AMQP_FIELD_KIND_UTF8 || kind == AMQP_FIELD_KIND_BYTES) {
        if (field->value.bytes.len) {
            field->value.bytes.bytes = estrndup(field->value.bytes.bytes, field->value.bytes.len);
        } else {
            field->value.bytes = amqp_empty_bytes;
        }
    }

    return true;
}

bool php_amqp_type_zval_to_amqp_value_internal(zval *value, amqp_field_value_t **field_ptr, char *key, zend_ulong depth)
{
    bool result;
    char type[16];
    char kind;
    amqp_field_value_t *field;

    if (depth > PHP_AMQP_G(serialization_depth)) {
        zend_throw_exception_ex(
            amqp_exception_class_entry,
            0,
            "Maximum serialization depth of " ZEND_LONG_FMT " reached while serializing value",
            PHP_AMQP_G(serialization_depth)
        );
        return 0;
    }

    result = 1;
    field = *field_ptr;

    ZVAL_DEREF(value);
    switch (Z_TYPE_P(value)) {
        case IS_TRUE:
        case IS_FALSE:
            field->kind = AMQP_FIELD_KIND_BOOLEAN;
            field->value.boolean = (amqp_boolean_t) Z_TYPE_P(value) != IS_FALSE;
            break;
        case IS_DOUBLE:
            field->kind = AMQP_FIELD_KIND_F64;
            field->value.f64 = Z_DVAL_P(value);
            break;
        case IS_LONG:
            field->kind = AMQP_FIELD_KIND_I64;
            field->value.i64 = Z_LVAL_P(value);
            break;
        case IS_STRING:
            field->kind = AMQP_FIELD_KIND_UTF8;

#if SIZE_MAX > UINT32_MAX
            if (Z_STRLEN_P(value) > UINT32_MAX) {
                zend_throw_exception(amqp_exception_class_entry, "AMQP string field exceeds the wire length limit.", 0);
                return false;
            }
#endif
            if (Z_STRLEN_P(value)) {
                amqp_bytes_t bytes;
                bytes.len = (size_t) Z_STRLEN_P(value);
                bytes.bytes = estrndup(Z_STRVAL_P(value), Z_STRLEN_P(value));

                field->value.bytes = bytes;
            } else {
                field->value.bytes = amqp_empty_bytes;
            }

            break;
        case IS_ARRAY:
            php_amqp_type_zval_to_amqp_container_internal(value, &field, depth + 1);
            break;
        case IS_NULL:
            field->kind = AMQP_FIELD_KIND_VOID;
            break;
        case IS_OBJECT:
            if (instanceof_function(Z_OBJCE_P(value), amqp_timestamp_class_entry)) {
                if (!php_amqp_timestamp_get(Z_OBJ_P(value), &field->value.u64)) {
                    return false;
                }

                field->kind = AMQP_FIELD_KIND_TIMESTAMP;

                break;
            } else if (instanceof_function(Z_OBJCE_P(value), amqp_decimal_class_entry)) {
                field->kind = AMQP_FIELD_KIND_DECIMAL;
                zval result_zv;

                zend_call_method_with_0_params(
                    Z_OBJ_P(value),
                    amqp_decimal_class_entry,
                    NULL,
                    "getexponent",
                    &result_zv
                );
                field->value.decimal.decimals = (uint8_t) Z_LVAL(result_zv);
                zval_ptr_dtor(&result_zv);

                zend_call_method_with_0_params(
                    Z_OBJ_P(value),
                    amqp_decimal_class_entry,
                    NULL,
                    "getsignificand",
                    &result_zv
                );
                field->value.decimal.value = (uint32_t) Z_LVAL(result_zv);
                zval_ptr_dtor(&result_zv);

                break;
            } else if (Z_OBJCE_P(value) == amqp_header_table_class_entry) {
                zval *fields = php_amqp_header_table_fields(Z_OBJ_P(value));
                if (!fields) {
                    return false;
                }

                field->kind = AMQP_FIELD_KIND_TABLE;
                php_amqp_type_zval_to_amqp_table_internal(fields, &field->value.table, depth + 1, true);

                break;
            } else if ((kind = php_amqp_field_value_kind(Z_OBJCE_P(value))) != 0) {
                /* Before AMQPValue, toAmqpValue() of the value classes returns the object itself */
                return php_amqp_type_field_value_to_amqp_value_internal(Z_OBJ_P(value), kind, field, depth);
            } else if (instanceof_function(Z_OBJCE_P(value), amqp_value_class_entry)) {
                zval result_zv;
                ZVAL_UNDEF(&result_zv);
                zend_call_method_with_0_params(Z_OBJ_P(value), Z_OBJCE_P(value), NULL, "toamqpvalue", &result_zv);
                if (EG(exception)) {
                    zval_ptr_dtor(&result_zv);
                    return false;
                }
                bool recursion_res = php_amqp_type_zval_to_amqp_value_internal(&result_zv, field_ptr, key, depth + 1);
                zval_ptr_dtor(&result_zv);

                return recursion_res;
            }
        default:
            switch (Z_TYPE_P(value)) {
                case IS_OBJECT:
                    strcpy(type, "object");
                    break;
                case IS_RESOURCE:
                    strcpy(type, "resource");
                    break;
                default:
                    strcpy(type, "unknown");
                    break;
            }

            php_error_docref(NULL, E_WARNING, "Ignoring field '%s' due to unsupported value type (%s)", key, type);
            result = 0;
            break;
    }

    return result;
}

amqp_table_t *php_amqp_type_zval_to_amqp_table(zval *value)
{
    amqp_table_t *amqp_table;
    /* In setArguments, we are overwriting all the existing values */
    amqp_table = (amqp_table_t *) ecalloc(1, sizeof(amqp_table_t));

    if (Z_TYPE_P(value) == IS_OBJECT && Z_OBJCE_P(value) == amqp_header_table_class_entry) {
        zval *fields = php_amqp_header_table_fields(Z_OBJ_P(value));
        if (fields) {
            php_amqp_type_zval_to_amqp_table_internal(fields, amqp_table, 0, true);
        }
    } else {
        php_amqp_type_zval_to_amqp_table_internal(value, amqp_table, 0, false);
    }

    /* Serialization failed (e.g. maximum depth reached or AMQPValue::toAmqpValue() threw), never send a partial table */
    if (EG(exception)) {
        php_amqp_type_free_amqp_table(amqp_table);
        return NULL;
    }

    return amqp_table;
}

amqp_table_t *php_amqp_type_convert_zval_to_amqp_table(zval *php_array, zval *channel, uint64_t generation)
{
    amqp_table_t *amqp_table = php_amqp_type_zval_to_amqp_table(php_array);

    if (amqp_table) {
        amqp_channel_resource *current = PHP_AMQP_GET_CHANNEL_RESOURCE(channel);
        if (!current || current->generation != generation || !current->is_connected || !current->connection_resource ||
            !current->connection_resource->is_connected) {
            zend_throw_exception(amqp_channel_exception_class_entry, "Channel changed during argument conversion.", 0);
        } else if (php_amqp_connection_resource_is_foreign(current->connection_resource)) {
            zend_throw_exception(
                amqp_connection_exception_class_entry,
                "Cannot use the parent connection after fork.",
                0
            );
        }
    }

    if (EG(exception)) {
        php_amqp_type_free_amqp_table(amqp_table);
        return NULL;
    }

    return amqp_table;
}


static void php_amqp_type_free_amqp_array_internal(amqp_array_t *array)
{
    if (!array) {
        return;
    }

    int macroEntryCounter;
    for (macroEntryCounter = 0; macroEntryCounter < array->num_entries; macroEntryCounter++) {

        amqp_field_value_t *entry = &array->entries[macroEntryCounter];

        switch (entry->kind) {
            case AMQP_FIELD_KIND_TABLE:
                php_amqp_type_free_amqp_table_internal(&entry->value.table, 0);
                break;
            case AMQP_FIELD_KIND_ARRAY:
                php_amqp_type_free_amqp_array_internal(&entry->value.array);
                break;
            case AMQP_FIELD_KIND_UTF8:
            case AMQP_FIELD_KIND_BYTES:
                if (entry->value.bytes.bytes) {
                    efree(entry->value.bytes.bytes);
                }
                break;
                //
            default:
                break;
        }
    }

    if (array->entries) {
        efree(array->entries);
    }
}

static void php_amqp_type_free_amqp_table_internal(amqp_table_t *object, bool clear_root)
{
    if (!object) {
        return;
    }

    if (object->entries) {
        int macroEntryCounter;
        for (macroEntryCounter = 0; macroEntryCounter < object->num_entries; macroEntryCounter++) {

            amqp_table_entry_t *entry = &object->entries[macroEntryCounter];
            efree(entry->key.bytes);

            switch (entry->value.kind) {
                case AMQP_FIELD_KIND_TABLE:
                    php_amqp_type_free_amqp_table_internal(&entry->value.value.table, 0);
                    break;
                case AMQP_FIELD_KIND_ARRAY:
                    php_amqp_type_free_amqp_array_internal(&entry->value.value.array);
                    break;
                case AMQP_FIELD_KIND_UTF8:
                case AMQP_FIELD_KIND_BYTES:
                    if (entry->value.value.bytes.bytes) {
                        efree(entry->value.value.bytes.bytes);
                    }
                    break;
                default:
                    break;
            }
        }
        efree(object->entries);
    }

    if (clear_root) {
        efree(object);
    }
}

void php_amqp_type_free_amqp_table(amqp_table_t *object) { php_amqp_type_free_amqp_table_internal(object, 1); }

static void php_amqp_type_copy_amqp_table_internal(const amqp_table_t *source, amqp_table_t *target);

static void php_amqp_type_copy_amqp_value_internal(const amqp_field_value_t *source, amqp_field_value_t *target)
{
    *target = *source;

    switch (source->kind) {
        case AMQP_FIELD_KIND_UTF8:
        case AMQP_FIELD_KIND_BYTES:
            if (source->value.bytes.len) {
                target->value.bytes.bytes = estrndup(source->value.bytes.bytes, source->value.bytes.len);
            } else {
                target->value.bytes = amqp_empty_bytes;
            }
            break;
        case AMQP_FIELD_KIND_TABLE:
            php_amqp_type_copy_amqp_table_internal(&source->value.table, &target->value.table);
            break;
        case AMQP_FIELD_KIND_ARRAY:
            target->value.array.num_entries = 0;
            target->value.array.entries = NULL;
            if (source->value.array.num_entries > 0) {
                target->value.array.entries = (amqp_field_value_t *)
                    ecalloc((size_t) source->value.array.num_entries, sizeof(amqp_field_value_t));
                for (int i = 0; i < source->value.array.num_entries; i++) {
                    php_amqp_type_copy_amqp_value_internal(
                        &source->value.array.entries[i],
                        &target->value.array.entries[i]
                    );
                }
                target->value.array.num_entries = source->value.array.num_entries;
            }
            break;
        default:
            break;
    }
}

static void php_amqp_type_copy_amqp_table_internal(const amqp_table_t *source, amqp_table_t *target)
{
    target->num_entries = 0;
    target->entries = NULL;

    if (source->num_entries <= 0) {
        return;
    }

    target->entries = (amqp_table_entry_t *) ecalloc((size_t) source->num_entries, sizeof(amqp_table_entry_t));
    for (int i = 0; i < source->num_entries; i++) {
        const amqp_table_entry_t *entry = &source->entries[i];

        target->entries[i].key.len = entry->key.len;
        target->entries[i].key.bytes = estrndup(entry->key.len ? entry->key.bytes : "", entry->key.len);
        php_amqp_type_copy_amqp_value_internal(&entry->value, &target->entries[i].value);
    }
    target->num_entries = source->num_entries;
}

amqp_table_t *php_amqp_type_copy_amqp_table(const amqp_table_t *table)
{
    amqp_table_t *copy = (amqp_table_t *) emalloc(sizeof(amqp_table_t));

    php_amqp_type_copy_amqp_table_internal(table, copy);

    return copy;
}
