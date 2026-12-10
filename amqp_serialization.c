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
#include "zend_interfaces.h"
#include "amqp_serialization.h"

void php_amqp_serialize_properties(zend_object *object, zval *return_value)
{
    zend_class_entry *ce = object->ce;

    array_init_size(return_value, ce->default_properties_count);

    for (int i = 0; i < ce->default_properties_count; i++) {
        zend_property_info *info = ce->properties_info_table[i];
        zend_string *key;
        zval *value;

        if (!info) {
            continue;
        }

        value = OBJ_PROP(object, info->offset);
        if (Z_ISUNDEF_P(value)) {
            continue;
        }

        if (info->ce->type == ZEND_INTERNAL_CLASS) {
            const char *plain = zend_get_unmangled_property_name(info->name);
            key = zend_string_init(plain, strlen(plain), 0);
        } else {
            key = zend_string_copy(info->name);
        }

        /* A public property of a subclass would be indistinguishable from the extension's property of the same name */
        if (zend_hash_exists(Z_ARRVAL_P(return_value), key)) {
            zend_throw_error(
                NULL,
                "Cannot serialize %s, property $%s shadows a property of the same name",
                ZSTR_VAL(ce->name),
                ZSTR_VAL(key)
            );
            zend_string_release(key);
            return;
        }

        Z_TRY_ADDREF_P(value);
        zend_hash_add_new(Z_ARRVAL_P(return_value), key, value);
        zend_string_release(key);
    }
}

/* A plain name is a property declared by the extension, or else a public property of a subclass */
static zend_class_entry *php_amqp_unserialize_plain_scope(zend_object *object, zend_string *name)
{
    for (zend_class_entry *scope = object->ce; scope; scope = scope->parent) {
        zend_property_info *info;

        if (scope->type != ZEND_INTERNAL_CLASS) {
            continue;
        }

        info = zend_hash_find_ptr(&scope->properties_info, name);
        if (info && info->ce == scope) {
            return scope;
        }
    }

    return object->ce;
}

static bool php_amqp_unserialize_property(zend_object *object, zend_string *key, zval *value)
{
    const char *class_name, *property_name;
    size_t property_name_len;
    zend_class_entry *scope;
    zend_property_info *info;
    zend_string *name;

    zend_unmangle_property_name_ex(key, &class_name, &property_name, &property_name_len);
    name = zend_string_init(property_name, property_name_len, 0);

    if (!class_name) {
        scope = php_amqp_unserialize_plain_scope(object, name);
    } else if (class_name[0] == '*') {
        scope = object->ce;
    } else {
        /* Private properties are mangled with their declaring class, written by 2.x under its deprecated alias */
        zend_string *declaring_class = zend_string_init(class_name, strlen(class_name), 0);
        scope = zend_lookup_class_ex(declaring_class, NULL, ZEND_FETCH_CLASS_NO_AUTOLOAD);
        zend_string_release(declaring_class);

        if (!scope || !instanceof_function(object->ce, scope)) {
            zend_value_error(
                "%s::__unserialize(): Argument #1 ($data) contains property %s of unrelated class %s",
                ZSTR_VAL(object->ce->name),
                property_name,
                class_name
            );
            zend_string_release(name);
            return false;
        }
    }

    info = zend_hash_find_ptr(&scope->properties_info, name);
    if (!info || (info->flags & ZEND_ACC_STATIC) || ((info->flags & ZEND_ACC_PRIVATE) && info->ce != scope)) {
        zend_throw_error(NULL, "Cannot create dynamic property %s::$%s", ZSTR_VAL(object->ce->name), property_name);
        zend_string_release(name);
        return false;
    }

    /* Enforces the property type and that readonly properties are only initialized once */
    zend_update_property_ex(info->ce, object, name, Z_ISREF_P(value) ? Z_REFVAL_P(value) : value);
    zend_string_release(name);

    return !EG(exception);
}

void php_amqp_unserialize_properties(zend_object *object, HashTable *data)
{
    zend_string *key;
    zval *value;
    zend_function *wakeup;

    ZEND_HASH_FOREACH_STR_KEY_VAL(data, key, value)
        if (!key) {
            zend_value_error(
                "%s::__unserialize(): Argument #1 ($data) must only have string keys",
                ZSTR_VAL(object->ce->name)
            );
            return;
        }

        if (!php_amqp_unserialize_property(object, key, value)) {
            return;
        }
    ZEND_HASH_FOREACH_END();

    /* A subclass overriding __unserialize() restores itself, PHP does not call __wakeup() when __unserialize() exists */
    if (object->ce->__unserialize && object->ce->__unserialize->type != ZEND_INTERNAL_FUNCTION) {
        return;
    }

    wakeup = zend_hash_str_find_ptr(&object->ce->function_table, ZEND_STRL("__wakeup"));
    if (wakeup && wakeup->type == ZEND_USER_FUNCTION) {
        zend_call_known_instance_method_with_0_params(wakeup, object, NULL);
    }
}
