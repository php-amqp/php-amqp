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
#include "zend_ast.h"
#include "zend_compile.h"
#include "zend_execute.h"

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

#include "php_amqp.h"
#include "amqp_deprecated_aliases.h"

/* Lowercased deprecated class name => class entry replacing it */
static HashTable php_amqp_deprecated_aliases;
static bool php_amqp_deprecated_aliases_initialized = false;

static zend_ast_process_t php_amqp_previous_ast_process = NULL;

typedef struct {
    zend_string *filename;
    bool in_namespace;
    HashTable imports; /* lowercased local name => imported name, for class imports of the current namespace */
} php_amqp_alias_walker;

void php_amqp_register_deprecated_class(const char *name, zend_class_entry *replacement)
{
    size_t name_len = strlen(name);
    char *lc_name;

    if (!php_amqp_deprecated_aliases_initialized) {
        zend_hash_init(&php_amqp_deprecated_aliases, 16, NULL, NULL, 1);
        php_amqp_deprecated_aliases_initialized = true;
    }

    lc_name = zend_str_tolower_dup(name, name_len);
    zend_hash_str_add_ptr(&php_amqp_deprecated_aliases, lc_name, name_len, replacement);
    efree(lc_name);
}

void php_amqp_register_deprecated_alias(const char *alias, zend_class_entry *ce)
{
    zend_register_class_alias_ex(alias, strlen(alias), ce, true);
    php_amqp_register_deprecated_class(alias, ce);
}

static void php_amqp_alias_walker_warn(
    php_amqp_alias_walker *walker,
    zend_ast *name_ast,
    const char *name,
    size_t name_len
)
{
    zend_class_entry *ce = zend_hash_str_find_ptr_lc(&php_amqp_deprecated_aliases, name, name_len);

    if (ce) {
        zend_error_at(
            E_DEPRECATED,
            walker->filename,
            zend_ast_get_lineno(name_ast),
            "Class %s is deprecated, use %s instead",
            name,
            ZSTR_VAL(ce->name)
        );
    }
}

/* Mirrors zend_resolve_class_name(): only names resolving to a global class can be a deprecated alias */
static void php_amqp_alias_walker_check_name(php_amqp_alias_walker *walker, zend_ast *ast)
{
    zend_string *name;
    const char *str;
    size_t len;

    if (!ast || ast->kind != ZEND_AST_ZVAL || Z_TYPE_P(zend_ast_get_zval(ast)) != IS_STRING) {
        return;
    }

    name = zend_ast_get_str(ast);
    str = ZSTR_VAL(name);
    len = ZSTR_LEN(name);

    switch (ast->attr & ~ZEND_TYPE_NULLABLE) {
        case ZEND_NAME_FQ:
            if (len > 0 && str[0] == '\\') {
                str++;
                len--;
            }
            break;
        case ZEND_NAME_RELATIVE:
            if (walker->in_namespace) {
                return;
            }
            break;
        case ZEND_NAME_NOT_FQ:
            if (walker->in_namespace || memchr(str, '\\', len) != NULL ||
                zend_hash_str_find_ptr_lc(&walker->imports, str, len) != NULL) {
                return;
            }
            break;
        default:
            return;
    }

    php_amqp_alias_walker_warn(walker, ast, str, len);
}

static void php_amqp_alias_walker_check_type(php_amqp_alias_walker *walker, zend_ast *ast)
{
    if (!ast) {
        return;
    }

    if (ast->kind == ZEND_AST_TYPE_UNION || ast->kind == ZEND_AST_TYPE_INTERSECTION) {
        zend_ast_list *list = zend_ast_get_list(ast);
        for (uint32_t i = 0; i < list->children; i++) {
            php_amqp_alias_walker_check_type(walker, list->child[i]);
        }
        return;
    }

    php_amqp_alias_walker_check_name(walker, ast);
}

static void php_amqp_alias_walker_check_name_list(php_amqp_alias_walker *walker, zend_ast *ast)
{
    if (!ast) {
        return;
    }

    zend_ast_list *list = zend_ast_get_list(ast);
    for (uint32_t i = 0; i < list->children; i++) {
        php_amqp_alias_walker_check_name(walker, list->child[i]);
    }
}

static void php_amqp_alias_walker_add_import(php_amqp_alias_walker *walker, zend_ast *name_ast, zend_ast *alias_ast)
{
    zend_string *name = zend_ast_get_str(name_ast);
    zend_string *local_name = alias_ast ? zend_ast_get_str(alias_ast) : name;
    const char *local = ZSTR_VAL(local_name);
    size_t local_len = ZSTR_LEN(local_name);
    const char *separator = alias_ast ? NULL : zend_memrchr(local, '\\', local_len);
    char *lc_local;

    if (separator) {
        local_len -= separator + 1 - local;
        local = separator + 1;
    }

    lc_local = zend_str_tolower_dup(local, local_len);
    zend_hash_str_update_ptr(&walker->imports, lc_local, local_len, name);
    efree(lc_local);
}

/* use Foo, Bar as Baz; imported names are always fully qualified */
static void php_amqp_alias_walker_use(php_amqp_alias_walker *walker, zend_ast *ast)
{
    zend_ast_list *list = zend_ast_get_list(ast);

    if (ast->attr != ZEND_SYMBOL_CLASS) {
        return;
    }

    for (uint32_t i = 0; i < list->children; i++) {
        zend_ast *use = list->child[i];
        zend_string *name = zend_ast_get_str(use->child[0]);
        const char *str = ZSTR_VAL(name);
        size_t len = ZSTR_LEN(name);

        if (len > 0 && str[0] == '\\') {
            str++;
            len--;
        }

        php_amqp_alias_walker_warn(walker, use->child[0], str, len);
        php_amqp_alias_walker_add_import(walker, use->child[0], use->child[1]);
    }
}

/* use Prefix\{Foo, Bar as Baz}; never names a global class, only shadows */
static void php_amqp_alias_walker_group_use(php_amqp_alias_walker *walker, zend_ast *ast)
{
    zend_ast_list *list = zend_ast_get_list(ast->child[1]);

    for (uint32_t i = 0; i < list->children; i++) {
        zend_ast *use = list->child[i];
        uint32_t type = ast->attr ? ast->attr : use->attr;

        if (type == ZEND_SYMBOL_CLASS) {
            php_amqp_alias_walker_add_import(walker, use->child[0], use->child[1]);
        }
    }
}

static void php_amqp_alias_walker_walk(php_amqp_alias_walker *walker, zend_ast *ast);

static void php_amqp_alias_walker_namespace(php_amqp_alias_walker *walker, zend_ast *ast)
{
    zend_hash_clean(&walker->imports);
    walker->in_namespace = ast->child[0] != NULL;

    /* Braced namespace, otherwise it applies to the following statements */
    if (ast->child[1]) {
        php_amqp_alias_walker_walk(walker, ast->child[1]);
        zend_hash_clean(&walker->imports);
        walker->in_namespace = false;
    }
}

static void php_amqp_alias_walker_walk(php_amqp_alias_walker *walker, zend_ast *ast)
{
    uint32_t i, children;

    if (!ast) {
        return;
    }

    if (ast->kind == ZEND_AST_USE) {
        php_amqp_alias_walker_use(walker, ast);
        return;
    }

    if (zend_ast_is_list(ast)) {
        zend_ast_list *list = zend_ast_get_list(ast);
        for (i = 0; i < list->children; i++) {
            php_amqp_alias_walker_walk(walker, list->child[i]);
        }
        return;
    }

    if (ast->kind == ZEND_AST_ZVAL || ast->kind == ZEND_AST_CONSTANT || ast->kind == ZEND_AST_ZNODE) {
        return;
    }

    if (zend_ast_is_special(ast)) {
        zend_ast_decl *decl = (zend_ast_decl *) ast;

        switch (ast->kind) {
            case ZEND_AST_CLASS:
                php_amqp_alias_walker_check_name(walker, decl->child[0]);
                php_amqp_alias_walker_check_name_list(walker, decl->child[1]);
                break;
            case ZEND_AST_FUNC_DECL:
            case ZEND_AST_CLOSURE:
            case ZEND_AST_METHOD:
            case ZEND_AST_ARROW_FUNC:
                /* Parameters before the return type to report in source order */
                php_amqp_alias_walker_walk(walker, decl->child[0]);
                php_amqp_alias_walker_check_type(walker, decl->child[3]);
                for (i = 1; i < sizeof(decl->child) / sizeof(decl->child[0]); i++) {
                    php_amqp_alias_walker_walk(walker, decl->child[i]);
                }
                return;
        }

        for (i = 0; i < sizeof(decl->child) / sizeof(decl->child[0]); i++) {
            php_amqp_alias_walker_walk(walker, decl->child[i]);
        }
        return;
    }

    switch (ast->kind) {
        case ZEND_AST_NAMESPACE:
            php_amqp_alias_walker_namespace(walker, ast);
            return;
        case ZEND_AST_GROUP_USE:
            php_amqp_alias_walker_group_use(walker, ast);
            return;
        case ZEND_AST_NEW:
        case ZEND_AST_STATIC_CALL:
        case ZEND_AST_STATIC_PROP:
        case ZEND_AST_CLASS_CONST:
        case ZEND_AST_CLASS_NAME:
        case ZEND_AST_ATTRIBUTE:
            php_amqp_alias_walker_check_name(walker, ast->child[0]);
            break;
        case ZEND_AST_INSTANCEOF:
            php_amqp_alias_walker_check_name(walker, ast->child[1]);
            break;
        case ZEND_AST_CATCH:
            php_amqp_alias_walker_check_name_list(walker, ast->child[0]);
            break;
        case ZEND_AST_PARAM:
        case ZEND_AST_PROP_GROUP:
            php_amqp_alias_walker_check_type(walker, ast->child[0]);
            break;
    }

    children = zend_ast_get_num_children(ast);
    for (i = 0; i < children; i++) {
        php_amqp_alias_walker_walk(walker, ast->child[i]);
    }
}

static void php_amqp_ast_process(zend_ast *ast)
{
    if (php_amqp_previous_ast_process) {
        php_amqp_previous_ast_process(ast);
    }

    if (!PHP_AMQP_G(deprecate_aliases) || !php_amqp_deprecated_aliases_initialized) {
        return;
    }

    php_amqp_alias_walker walker = {.filename = CG(compiled_filename), .in_namespace = false};
    zend_hash_init(&walker.imports, 8, NULL, NULL, 0);

    php_amqp_alias_walker_walk(&walker, ast);

    zend_hash_destroy(&walker.imports);
}

/* Restores a property like PHP's own unserialization does: directly into its slot without running property hooks,
 * keeping references between properties */
static void php_amqp_unserialize_property(zend_object *object, zend_class_entry *scope, zend_string *name, zval *value)
{
    zend_property_info *info = zend_hash_find_ptr(&scope->properties_info, name);

    if (info && !(info->flags & ZEND_ACC_STATIC)) {
        zval copy, previous, *slot;

#ifdef ZEND_ACC_VIRTUAL
        if (info->flags & ZEND_ACC_VIRTUAL) {
            zend_throw_error(
                NULL,
                "Cannot unserialize value for virtual property %s::$%s",
                ZSTR_VAL(object->ce->name),
                ZSTR_VAL(name)
            );
            return;
        }
#endif

        /* Coercion must not change the array passed in, readonly properties cannot hold references */
        ZVAL_COPY(&copy, (info->flags & ZEND_ACC_READONLY) ? (Z_ISREF_P(value) ? Z_REFVAL_P(value) : value) : value);
        if (ZEND_TYPE_IS_SET(info->type) && !zend_verify_prop_assignable_by_ref(info, &copy, true)) {
            zval_ptr_dtor(&copy);
            return;
        }

        slot = OBJ_PROP(object, info->offset);
        ZVAL_COPY_VALUE(&previous, slot);
        ZVAL_COPY_VALUE(slot, &copy);
        Z_PROP_FLAG_P(slot) &= ~IS_PROP_UNINIT;
        if (Z_ISREF_P(slot) && ZEND_TYPE_IS_SET(info->type)) {
            ZEND_REF_ADD_TYPE_SOURCE(Z_REF_P(slot), info);
        }
        zval_ptr_dtor(&previous);
        return;
    }

    if (object->ce->ce_flags & ZEND_ACC_NO_DYNAMIC_PROPERTIES) {
        zend_throw_error(NULL, "Cannot create dynamic property %s::$%s", ZSTR_VAL(object->ce->name), ZSTR_VAL(name));
        return;
    }

    if (!(object->ce->ce_flags & ZEND_ACC_ALLOW_DYNAMIC_PROPERTIES)) {
        zend_error(
            E_DEPRECATED,
            "Creation of dynamic property %s::$%s is deprecated",
            ZSTR_VAL(object->ce->name),
            ZSTR_VAL(name)
        );
        if (EG(exception)) {
            return;
        }
    }

    Z_TRY_ADDREF_P(value);
    zend_hash_update(zend_std_get_properties(object), name, value);
}

void php_amqp_unserialize_properties(zend_object *object, HashTable *data)
{
    zend_string *key;
    zval *value;

    ZEND_HASH_FOREACH_STR_KEY_VAL(data, key, value)
        const char *class_name, *property_name;
        size_t property_name_len;
        zend_class_entry *scope = object->ce;

        if (!key) {
            zend_value_error(
                "%s::__unserialize(): Argument #1 ($data) must only have string keys",
                ZSTR_VAL(object->ce->name)
            );
            return;
        }

        zend_unmangle_property_name_ex(key, &class_name, &property_name, &property_name_len);

        /* Private properties are mangled with the declaring class, which resolves the 2.x alias as well */
        if (class_name && class_name[0] != '*') {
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
                return;
            }
        }

        zend_string *name = zend_string_init(property_name, property_name_len, 0);
        php_amqp_unserialize_property(object, scope, name, value);
        zend_string_release(name);
        if (EG(exception)) {
            return;
        }
    ZEND_HASH_FOREACH_END();
}

void php_amqp_unserialize_legacy_properties(zend_object *object)
{
    HashTable *properties = zend_std_get_properties(object);
    zend_string *key;
    zval *value;
    HashTable legacy;

    zend_hash_init(&legacy, 0, NULL, NULL, 0);

    /* Unserialization stores private properties mangled with a 2.x class name as dynamic properties */
    ZEND_HASH_FOREACH_STR_KEY_VAL(properties, key, value)
        const char *class_name, *property_name;
        size_t property_name_len;

        if (!key || Z_TYPE_P(value) == IS_INDIRECT || ZSTR_LEN(key) == 0 || ZSTR_VAL(key)[0] != '\0') {
            continue;
        }

        zend_unmangle_property_name_ex(key, &class_name, &property_name, &property_name_len);
        if (class_name && class_name[0] != '*') {
            zend_hash_add_ptr(&legacy, key, value);
        }
    ZEND_HASH_FOREACH_END();

    ZEND_HASH_FOREACH_STR_KEY_PTR(&legacy, key, value)
    const char *class_name, *property_name;
    size_t property_name_len;
    zend_string *declaring_class, *name;
    zend_class_entry *scope;

    zend_unmangle_property_name_ex(key, &class_name, &property_name, &property_name_len);
    declaring_class = zend_string_init(class_name, strlen(class_name), 0);
    scope = zend_lookup_class_ex(declaring_class, NULL, ZEND_FETCH_CLASS_NO_AUTOLOAD);

    /* Only aliases of the declaring class, e.g. AMQPBasicProperties for AMQP\BasicProperties */
    if (scope && instanceof_function(object->ce, scope) && !zend_string_equals(scope->name, declaring_class)) {
        name = zend_string_init(property_name, property_name_len, 0);
        php_amqp_unserialize_property(object, scope, name, value);
        zend_string_release(name);
        if (!EG(exception)) {
            zend_hash_del(properties, key);
        }
    }

    zend_string_release(declaring_class);
    if (EG(exception)) {
        break;
    }
ZEND_HASH_FOREACH_END ();

zend_hash_destroy(&legacy);
}

PHP_MINIT_FUNCTION(amqp_deprecated_aliases)
{
    php_amqp_previous_ast_process = zend_ast_process;
    zend_ast_process = php_amqp_ast_process;

    return SUCCESS;
}

PHP_MSHUTDOWN_FUNCTION(amqp_deprecated_aliases)
{
    zend_ast_process = php_amqp_previous_ast_process;

    if (php_amqp_deprecated_aliases_initialized) {
        zend_hash_destroy(&php_amqp_deprecated_aliases);
        php_amqp_deprecated_aliases_initialized = false;
    }

    return SUCCESS;
}
