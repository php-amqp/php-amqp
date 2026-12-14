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
#include "zend_interfaces.h"
#include "zend_smart_str.h"

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

#include "php_amqp.h"
#include "amqp_flags.h"

/* The methods a flag can be passed to, one interface each */
#define PHP_AMQP_FLAG_USE_QUEUE (1 << 0)
#define PHP_AMQP_FLAG_USE_EXCHANGE (1 << 1)
#define PHP_AMQP_FLAG_USE_CONSUME (1 << 2)
#define PHP_AMQP_FLAG_USE_GET (1 << 3)
#define PHP_AMQP_FLAG_USE_ACK (1 << 4)
#define PHP_AMQP_FLAG_USE_NACK (1 << 5)
#define PHP_AMQP_FLAG_USE_REJECT (1 << 6)
#define PHP_AMQP_FLAG_USE_QUEUE_DELETE (1 << 7)
#define PHP_AMQP_FLAG_USE_EXCHANGE_DELETE (1 << 8)
#define PHP_AMQP_FLAG_USE_PUBLISH (1 << 9)
#define PHP_AMQP_FLAG_USE_ALL ((1 << 10) - 1)

#define PHP_AMQP_FLAG_CASE "Flag"

zend_class_entry *amqp_flag_interface;
zend_class_entry *amqp_queue_flags_interface;
zend_class_entry *amqp_exchange_flags_interface;
zend_class_entry *amqp_consume_flags_interface;
zend_class_entry *amqp_get_flags_interface;
zend_class_entry *amqp_ack_flags_interface;
zend_class_entry *amqp_nack_flags_interface;
zend_class_entry *amqp_reject_flags_interface;
zend_class_entry *amqp_queue_delete_flags_interface;
zend_class_entry *amqp_exchange_delete_flags_interface;
zend_class_entry *amqp_publish_flags_interface;

static zend_class_entry *amqp_flags_none_class_entry;
static zend_class_entry *amqp_flags_complement_class_entry;

typedef struct {
    const char *name;
    uint32_t use;
    zend_class_entry **ce;
} php_amqp_flag_use_definition;

static const php_amqp_flag_use_definition php_amqp_flag_uses[] = {
    {"AMQP\\Flags\\QueueFlags",          PHP_AMQP_FLAG_USE_QUEUE,           &amqp_queue_flags_interface          },
    {"AMQP\\Flags\\ExchangeFlags",       PHP_AMQP_FLAG_USE_EXCHANGE,        &amqp_exchange_flags_interface       },
    {"AMQP\\Flags\\ConsumeFlags",        PHP_AMQP_FLAG_USE_CONSUME,         &amqp_consume_flags_interface        },
    {"AMQP\\Flags\\GetFlags",            PHP_AMQP_FLAG_USE_GET,             &amqp_get_flags_interface            },
    {"AMQP\\Flags\\AckFlags",            PHP_AMQP_FLAG_USE_ACK,             &amqp_ack_flags_interface            },
    {"AMQP\\Flags\\NackFlags",           PHP_AMQP_FLAG_USE_NACK,            &amqp_nack_flags_interface           },
    {"AMQP\\Flags\\RejectFlags",         PHP_AMQP_FLAG_USE_REJECT,          &amqp_reject_flags_interface         },
    {"AMQP\\Flags\\QueueDeleteFlags",    PHP_AMQP_FLAG_USE_QUEUE_DELETE,    &amqp_queue_delete_flags_interface   },
    {"AMQP\\Flags\\ExchangeDeleteFlags", PHP_AMQP_FLAG_USE_EXCHANGE_DELETE, &amqp_exchange_delete_flags_interface},
    {"AMQP\\Flags\\PublishFlags",        PHP_AMQP_FLAG_USE_PUBLISH,         &amqp_publish_flags_interface        },
};

typedef struct {
    const char *name;
    zend_long bit;
    uint32_t uses;
    zend_class_entry *ce;
} php_amqp_flag_definition;

/* Single case enums, each flag defined once and implementing the interface of every method accepting it */
static php_amqp_flag_definition php_amqp_flags[] = {
    {"AMQP\\Flags\\Durable",     AMQP_DURABLE,      PHP_AMQP_FLAG_USE_QUEUE | PHP_AMQP_FLAG_USE_EXCHANGE,               NULL},
    {"AMQP\\Flags\\Passive",     AMQP_PASSIVE,      PHP_AMQP_FLAG_USE_QUEUE | PHP_AMQP_FLAG_USE_EXCHANGE,               NULL},
    {"AMQP\\Flags\\AutoDelete",  AMQP_AUTODELETE,   PHP_AMQP_FLAG_USE_QUEUE | PHP_AMQP_FLAG_USE_EXCHANGE,               NULL},
    {"AMQP\\Flags\\Exclusive",   AMQP_EXCLUSIVE,    PHP_AMQP_FLAG_USE_QUEUE,                                            NULL},
    {"AMQP\\Flags\\Internal",    AMQP_INTERNAL,     PHP_AMQP_FLAG_USE_EXCHANGE,                                         NULL},
    {"AMQP\\Flags\\AutoAck",     AMQP_AUTOACK,      PHP_AMQP_FLAG_USE_CONSUME | PHP_AMQP_FLAG_USE_GET,                  NULL},
    {"AMQP\\Flags\\NoLocal",     AMQP_NOLOCAL,      PHP_AMQP_FLAG_USE_CONSUME,                                          NULL},
    {"AMQP\\Flags\\JustConsume", AMQP_JUST_CONSUME, PHP_AMQP_FLAG_USE_CONSUME,                                          NULL},
    {"AMQP\\Flags\\NonBlocking", AMQP_NB_CONSUME,   PHP_AMQP_FLAG_USE_CONSUME,                                          NULL},
    {"AMQP\\Flags\\Multiple",    AMQP_MULTIPLE,     PHP_AMQP_FLAG_USE_ACK | PHP_AMQP_FLAG_USE_NACK,                     NULL},
    {"AMQP\\Flags\\Requeue",     AMQP_REQUEUE,      PHP_AMQP_FLAG_USE_NACK | PHP_AMQP_FLAG_USE_REJECT,                  NULL},
    {"AMQP\\Flags\\IfUnused",    AMQP_IFUNUSED,     PHP_AMQP_FLAG_USE_QUEUE_DELETE | PHP_AMQP_FLAG_USE_EXCHANGE_DELETE, NULL},
    {"AMQP\\Flags\\IfEmpty",     AMQP_IFEMPTY,      PHP_AMQP_FLAG_USE_QUEUE_DELETE,                                     NULL},
    {"AMQP\\Flags\\Mandatory",   AMQP_MANDATORY,    PHP_AMQP_FLAG_USE_PUBLISH,                                          NULL},
};

typedef struct {
    const char *name;
    uint32_t uses;
    zend_class_entry *ce;
} php_amqp_flag_set_definition;

/* Results of combining several flags, one class for every set of interfaces several flags can share */
static php_amqp_flag_set_definition php_amqp_flag_sets[] = {
    {"AMQP\\Flags\\QueueAndExchangeFlagSet", PHP_AMQP_FLAG_USE_QUEUE | PHP_AMQP_FLAG_USE_EXCHANGE, NULL},
    {"AMQP\\Flags\\QueueFlagSet",            PHP_AMQP_FLAG_USE_QUEUE,                              NULL},
    {"AMQP\\Flags\\ExchangeFlagSet",         PHP_AMQP_FLAG_USE_EXCHANGE,                           NULL},
    {"AMQP\\Flags\\ConsumeFlagSet",          PHP_AMQP_FLAG_USE_CONSUME,                            NULL},
    {"AMQP\\Flags\\NackFlagSet",             PHP_AMQP_FLAG_USE_NACK,                               NULL},
    {"AMQP\\Flags\\QueueDeleteFlagSet",      PHP_AMQP_FLAG_USE_QUEUE_DELETE,                       NULL},
};

typedef struct {
    zend_long mask;
    bool initialized;
    zend_object std;
} php_amqp_flag_set_object;

static zend_object_handlers php_amqp_flag_enum_handlers;
static zend_object_handlers php_amqp_flag_set_handlers;

static inline php_amqp_flag_set_object *php_amqp_flag_set_object_fetch(zend_object *obj)
{
    return (php_amqp_flag_set_object *) ((char *) obj - offsetof(php_amqp_flag_set_object, std));
}

static inline bool php_amqp_is_flag_set_object(zend_object *obj)
{
    return obj->handlers == &php_amqp_flag_set_handlers;
}

static uint32_t php_amqp_flags_uses(zend_long mask)
{
    uint32_t uses = PHP_AMQP_FLAG_USE_ALL;

    for (size_t i = 0; i < sizeof(php_amqp_flags) / sizeof(php_amqp_flags[0]); i++) {
        if (mask & php_amqp_flags[i].bit) {
            uses &= php_amqp_flags[i].uses;
        }
    }

    return uses;
}

/* Bitmask of a flag enum case or flag set, false for anything else including complements */
static bool php_amqp_flags_mask(zend_object *obj, zend_long *mask)
{
    if (php_amqp_is_flag_set_object(obj)) {
        if (obj->ce == amqp_flags_complement_class_entry) {
            return false;
        }
        *mask = php_amqp_flag_set_object_fetch(obj)->mask;
        return true;
    }

    if (obj->ce == amqp_flags_none_class_entry) {
        *mask = 0;
        return true;
    }

    for (size_t i = 0; i < sizeof(php_amqp_flags) / sizeof(php_amqp_flags[0]); i++) {
        if (obj->ce == php_amqp_flags[i].ce) {
            *mask = php_amqp_flags[i].bit;
            return true;
        }
    }

    return false;
}

zend_long php_amqp_flags_to_long(zend_object *flags)
{
    zend_long mask = 0;

    if (!php_amqp_flags_mask(flags, &mask)) {
        ZEND_UNREACHABLE();
    }

    return mask;
}

static zend_object *php_amqp_flag_set_new(zend_class_entry *ce)
{
    php_amqp_flag_set_object *intern = zend_object_alloc(sizeof(php_amqp_flag_set_object), ce);

    zend_object_std_init(&intern->std, ce);
    intern->std.handlers = &php_amqp_flag_set_handlers;

    return &intern->std;
}

/* Only operator results and flags returned by the extension are interned. */
static void php_amqp_flag_set_get(zval *return_value, zend_class_entry *ce, zend_long mask)
{
    HashTable **cache =
        ce == amqp_flags_complement_class_entry ? &PHP_AMQP_G(flag_complements) : &PHP_AMQP_G(flag_sets);
    zval *cached;

    if (*cache == NULL) {
        ALLOC_HASHTABLE(*cache);
        zend_hash_init(*cache, 8, NULL, ZVAL_PTR_DTOR, 0);
    }

    cached = zend_hash_index_find(*cache, (zend_ulong) mask);
    if (cached == NULL) {
        zval set;
        ZVAL_OBJ(&set, php_amqp_flag_set_new(ce));
        php_amqp_flag_set_object *intern = php_amqp_flag_set_object_fetch(Z_OBJ(set));
        intern->mask = mask;
        intern->initialized = true;
        cached = zend_hash_index_add_new(*cache, (zend_ulong) mask, &set);
    }

    ZVAL_COPY(return_value, cached);
}

static void php_amqp_flags_describe(smart_str *names, zend_long mask)
{
    bool first = true;

    for (size_t i = 0; i < sizeof(php_amqp_flags) / sizeof(php_amqp_flags[0]); i++) {
        if (mask & php_amqp_flags[i].bit) {
            if (!first) {
                smart_str_appends(names, " | ");
            }
            smart_str_append(names, php_amqp_flags[i].ce->name);
            first = false;
        }
    }
    smart_str_0(names);
}

/* The concrete class must implement exactly the interfaces shared by all members. */
static zend_class_entry *php_amqp_flag_set_class(zend_long mask)
{
    uint32_t uses = php_amqp_flags_uses(mask);
    for (size_t i = 0; i < sizeof(php_amqp_flag_sets) / sizeof(php_amqp_flag_sets[0]); i++) {
        if (uses == php_amqp_flag_sets[i].uses) {
            return php_amqp_flag_sets[i].ce;
        }
    }

    ZEND_ASSERT(uses == 0 && "Every set of shared interfaces needs a flag set class");
    return NULL;
}

bool php_amqp_flags_from_long(zval *return_value, zend_long mask)
{
    if (mask == 0) {
        ZVAL_OBJ_COPY(return_value, zend_enum_get_case_cstr(amqp_flags_none_class_entry, PHP_AMQP_FLAG_CASE));
        return true;
    }

    for (size_t i = 0; i < sizeof(php_amqp_flags) / sizeof(php_amqp_flags[0]); i++) {
        if (mask == php_amqp_flags[i].bit) {
            ZVAL_OBJ_COPY(return_value, zend_enum_get_case_cstr(php_amqp_flags[i].ce, PHP_AMQP_FLAG_CASE));
            return true;
        }
    }

    zend_class_entry *ce = php_amqp_flag_set_class(mask);
    if (ce) {
        php_amqp_flag_set_get(return_value, ce, mask);
        return true;
    }

    smart_str names = {0};
    php_amqp_flags_describe(&names, mask);
    zend_type_error("Cannot combine %s, the flags are not accepted by a common method", ZSTR_VAL(names.s));
    smart_str_free(&names);

    return false;
}

static zend_result php_amqp_flags_do_operation(uint8_t opcode, zval *result, zval *op1, zval *op2)
{
    zend_long mask1 = 0, mask2 = 0;
    bool complement1, complement2;
    zval value;

    /* The engine tries the handler of both operands, report errors only once */
    if (EG(exception)) {
        return FAILURE;
    }

    if (Z_TYPE_P(op1) != IS_OBJECT) {
        return FAILURE;
    }

    complement1 = Z_OBJCE_P(op1) == amqp_flags_complement_class_entry;
    if (complement1) {
        mask1 = php_amqp_flag_set_object_fetch(Z_OBJ_P(op1))->mask;
    } else if (!php_amqp_flags_mask(Z_OBJ_P(op1), &mask1)) {
        return FAILURE;
    }

    if (opcode == ZEND_BW_NOT) {
        if (complement1) {
            /* ~(~Durable::Flag & ~AutoAck::Flag) has no common method, like Durable::Flag | AutoAck::Flag. Unlike for
             * binary operators, the engine reports its own error on FAILURE of a unary one, so signal success with the
             * exception pending. The result of ~ is never the operand. */
            if (!php_amqp_flags_from_long(&value, mask1)) {
                ZVAL_NULL(result);
                return SUCCESS;
            }
        } else {
            php_amqp_flag_set_get(&value, amqp_flags_complement_class_entry, mask1);
        }
    } else {
        if (op2 == NULL || Z_TYPE_P(op2) != IS_OBJECT) {
            return FAILURE;
        }

        complement2 = Z_OBJCE_P(op2) == amqp_flags_complement_class_entry;
        if (complement2) {
            mask2 = php_amqp_flag_set_object_fetch(Z_OBJ_P(op2))->mask;
        } else if (!php_amqp_flags_mask(Z_OBJ_P(op2), &mask2)) {
            return FAILURE;
        }

        if ((complement1 || complement2) && opcode != ZEND_BW_AND) {
            if (opcode == ZEND_BW_OR || opcode == ZEND_BW_XOR) {
                zend_type_error(
                    "%s can only be combined with &, e.g. $flags & ~%s",
                    ZSTR_VAL(amqp_flags_complement_class_entry->name),
                    ZSTR_VAL(php_amqp_flags[0].ce->name)
                );
            }
            return FAILURE;
        }

        switch (opcode) {
            case ZEND_BW_OR:
                if (!php_amqp_flags_from_long(&value, mask1 | mask2)) {
                    return FAILURE;
                }
                break;
            case ZEND_BW_XOR:
                if (!php_amqp_flags_from_long(&value, mask1 ^ mask2)) {
                    return FAILURE;
                }
                break;
            case ZEND_BW_AND:
                if (complement1 && complement2) {
                    php_amqp_flag_set_get(&value, amqp_flags_complement_class_entry, mask1 | mask2);
                } else if (!php_amqp_flags_from_long(
                               &value,
                               complement1   ? mask2 & ~mask1
                               : complement2 ? mask1 & ~mask2
                                             : mask1 & mask2
                           )) {
                    return FAILURE;
                }
                break;
            default:
                return FAILURE;
        }
    }

    /* Compound assignments pass the variable as both result and first operand */
    if (result == op1) {
        zval_ptr_dtor(result);
    }
    ZVAL_COPY_VALUE(result, &value);

    return SUCCESS;
}

/* No flags is false, every other flag true */
static zend_result php_amqp_flags_cast_object(zend_object *obj, zval *result, int type)
{
    zend_long mask = 0;

    if (type == _IS_BOOL && php_amqp_flags_mask(obj, &mask)) {
        ZVAL_BOOL(result, mask != 0);
        return SUCCESS;
    }

    return zend_std_cast_object_tostring(obj, result, type);
}

static void php_amqp_flags_to_array(zval *list, zend_long mask)
{
    array_init(list);

    for (size_t i = 0; i < sizeof(php_amqp_flags) / sizeof(php_amqp_flags[0]); i++) {
        if (mask & php_amqp_flags[i].bit) {
            zval flag;
            ZVAL_OBJ_COPY(&flag, zend_enum_get_case_cstr(php_amqp_flags[i].ce, PHP_AMQP_FLAG_CASE));
            add_next_index_zval(list, &flag);
        }
    }
}

static HashTable *php_amqp_flag_set_data(zend_object *obj)
{
    HashTable *data = zend_new_array(1);
    zval list;

    php_amqp_flags_to_array(&list, php_amqp_flag_set_object_fetch(obj)->mask);
    if (obj->ce == amqp_flags_complement_class_entry) {
        zend_hash_str_add_new(data, ZEND_STRL("except"), &list);
    } else {
        zend_hash_str_add_new(data, ZEND_STRL("flags"), &list);
    }

    return data;
}

static HashTable *php_amqp_flag_set_get_debug_info(zend_object *obj, int *is_temp)
{
    *is_temp = 1;
    return php_amqp_flag_set_data(obj);
}

/* Only the flags of this extension may implement the flag interfaces */
static int php_amqp_flag_interface_gets_implemented(zend_class_entry *iface, zend_class_entry *ce)
{
    if (ce->type == ZEND_INTERNAL_CLASS || (ce->ce_flags & ZEND_ACC_INTERFACE)) {
        return SUCCESS;
    }

    zend_error_noreturn(
        E_ERROR,
        "%s %s cannot implement interface %s, use the flags in the AMQP\\Flags namespace instead",
        zend_get_object_type_uc(ce),
        ZSTR_VAL(ce->name),
        ZSTR_VAL(iface->name)
    );
    return FAILURE;
}

/* {{{ proto bool AMQP\Flags\Flag::has(AMQP\Flags\Flag flag)
Whether all flags of the given flag are set */
static PHP_METHOD(amqp_flags_class, has)
{
    zval *flag;
    zend_long mask = 0, flag_mask;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "O", &flag, amqp_flag_interface) == FAILURE) {
        RETURN_THROWS();
    }

    php_amqp_flags_mask(Z_OBJ_P(getThis()), &mask);
    flag_mask = php_amqp_flags_to_long(Z_OBJ_P(flag));

    RETURN_BOOL((mask & flag_mask) == flag_mask);
}
/* }}} */

/* Complements enumerate the excluded cases. */
static PHP_METHOD(amqp_flags_class, toArray)
{
    PHP_AMQP_NOPARAMS()

    zend_object *obj = Z_OBJ_P(ZEND_THIS);
    zend_long mask =
        php_amqp_is_flag_set_object(obj) ? php_amqp_flag_set_object_fetch(obj)->mask : php_amqp_flags_to_long(obj);
    php_amqp_flags_to_array(return_value, mask);
}

static PHP_METHOD(amqp_flags_class, __serialize)
{
    PHP_AMQP_NOPARAMS()

    RETURN_ARR(php_amqp_flag_set_data(Z_OBJ_P(ZEND_THIS)));
}

static PHP_METHOD(amqp_flags_class, __unserialize)
{
    HashTable *data;
    zend_object *obj = Z_OBJ_P(ZEND_THIS);
    php_amqp_flag_set_object *intern = php_amqp_flag_set_object_fetch(obj);
    bool complement = obj->ce == amqp_flags_complement_class_entry;
    zend_long mask = 0;
    zval *list, *flag;

    if (zend_parse_parameters(ZEND_NUM_ARGS(), "h", &data) == FAILURE) {
        RETURN_THROWS();
    }

    if (intern->initialized) {
        zend_throw_error(NULL, "%s is already initialized", ZSTR_VAL(obj->ce->name));
        RETURN_THROWS();
    }

    list = complement ? zend_hash_str_find(data, ZEND_STRL("except")) : zend_hash_str_find(data, ZEND_STRL("flags"));
    if (zend_hash_num_elements(data) != 1 || !list || Z_TYPE_P(list) != IS_ARRAY ||
        !zend_array_is_list(Z_ARRVAL_P(list))) {
        zend_argument_value_error(1, "must contain only a list named \"%s\"", complement ? "except" : "flags");
        RETURN_THROWS();
    }

    ZEND_HASH_FOREACH_VAL(Z_ARRVAL_P(list), flag)
        zend_long bit;
        if (Z_TYPE_P(flag) != IS_OBJECT || !(Z_OBJCE_P(flag)->ce_flags & ZEND_ACC_ENUM) ||
            !php_amqp_flags_mask(Z_OBJ_P(flag), &bit) || !bit || (mask & bit)) {
            zend_argument_value_error(1, "must list distinct AMQP flag cases other than None");
            RETURN_THROWS();
        }
        mask |= bit;
    ZEND_HASH_FOREACH_END();

    /* ~None excludes nothing, and ~A & ~B is valid even when A | B is not. */
    if (!complement && (zend_hash_num_elements(Z_ARRVAL_P(list)) < 2 || php_amqp_flag_set_class(mask) != obj->ce)) {
        zend_argument_value_error(1, "must describe a valid %s", ZSTR_VAL(obj->ce->name));
        RETURN_THROWS();
    }

    intern->mask = mask;
    intern->initialized = true;
}

/* {{{ proto AMQP\Flags\QueueFlagSet::__construct()
Flag sets are created by combining flags */
static PHP_METHOD(amqp_flags_class, __construct) { PHP_AMQP_NOPARAMS() }
/* }}} */

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_flags_class_has, ZEND_SEND_BY_VAL, 1, _IS_BOOL, 0)
    ZEND_ARG_OBJ_INFO(0, flag, AMQP\\Flags\\Flag, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_flags_class_array, ZEND_SEND_BY_VAL, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_amqp_flags_class_unserialize, ZEND_SEND_BY_VAL, 1, IS_VOID, 0)
    ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_amqp_flags_class__construct, ZEND_SEND_BY_VAL, ZEND_RETURN_VALUE, 0)
ZEND_END_ARG_INFO()

static const zend_function_entry amqp_flag_interface_functions[] = {
    PHP_ABSTRACT_ME(amqp_flags_class, has, arginfo_amqp_flags_class_has)
        PHP_ABSTRACT_ME(amqp_flags_class, toArray, arginfo_amqp_flags_class_array)

    {NULL, NULL, NULL}
};

static const zend_function_entry amqp_flag_enum_functions[] = {
    PHP_ME(amqp_flags_class, has, arginfo_amqp_flags_class_has, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_flags_class, toArray, arginfo_amqp_flags_class_array, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

static const zend_function_entry amqp_flag_set_functions[] = {
    PHP_ME(amqp_flags_class, __construct, arginfo_amqp_flags_class__construct, ZEND_ACC_PRIVATE)
    PHP_ME(amqp_flags_class, has, arginfo_amqp_flags_class_has, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_flags_class, toArray, arginfo_amqp_flags_class_array, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_flags_class, __serialize, arginfo_amqp_flags_class_array, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_flags_class, __unserialize, arginfo_amqp_flags_class_unserialize, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

static const zend_function_entry amqp_flags_complement_functions[] = {
    PHP_ME(amqp_flags_class, __construct, arginfo_amqp_flags_class__construct, ZEND_ACC_PRIVATE)
    PHP_ME(amqp_flags_class, toArray, arginfo_amqp_flags_class_array, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_flags_class, __serialize, arginfo_amqp_flags_class_array, ZEND_ACC_PUBLIC)
    PHP_ME(amqp_flags_class, __unserialize, arginfo_amqp_flags_class_unserialize, ZEND_ACC_PUBLIC)

    {NULL, NULL, NULL}
};

static void php_amqp_flags_implement_uses(zend_class_entry *ce, uint32_t uses)
{
    for (size_t i = 0; i < sizeof(php_amqp_flag_uses) / sizeof(php_amqp_flag_uses[0]); i++) {
        if (uses & php_amqp_flag_uses[i].use) {
            zend_class_implements(ce, 1, *php_amqp_flag_uses[i].ce);
        }
    }
}

static zend_class_entry *php_amqp_flags_register_enum(const char *name, uint32_t uses)
{
    zend_class_entry *ce = zend_register_internal_enum(name, IS_UNDEF, amqp_flag_enum_functions);

    ce->ce_flags |= ZEND_ACC_FINAL; /* like userland enums, not implied for internal ones */
    zend_enum_add_case_cstr(ce, PHP_AMQP_FLAG_CASE, NULL);
    php_amqp_flags_implement_uses(ce, uses);
    ce->default_object_handlers = &php_amqp_flag_enum_handlers;

    return ce;
}

static zend_class_entry *php_amqp_flags_register_set_class(const char *name, uint32_t uses)
{
    zend_class_entry ce, *set_ce;

    INIT_CLASS_ENTRY_EX(ce, name, strlen(name), amqp_flag_set_functions);
    set_ce = zend_register_internal_class(&ce);
    set_ce->ce_flags |= ZEND_ACC_FINAL | ZEND_ACC_NO_DYNAMIC_PROPERTIES;
    set_ce->create_object = php_amqp_flag_set_new;
    set_ce->default_object_handlers = &php_amqp_flag_set_handlers;
    php_amqp_flags_implement_uses(set_ce, uses);

    return set_ce;
}

PHP_MINIT_FUNCTION(amqp_flags)
{
    zend_class_entry ce;

    memcpy(&php_amqp_flag_enum_handlers, &zend_enum_object_handlers, sizeof(zend_object_handlers));
    php_amqp_flag_enum_handlers.do_operation = php_amqp_flags_do_operation;
    php_amqp_flag_enum_handlers.cast_object = php_amqp_flags_cast_object;

    memcpy(&php_amqp_flag_set_handlers, zend_get_std_object_handlers(), sizeof(zend_object_handlers));
    php_amqp_flag_set_handlers.offset = offsetof(php_amqp_flag_set_object, std);
    php_amqp_flag_set_handlers.clone_obj = NULL;
    php_amqp_flag_set_handlers.compare = zend_objects_not_comparable;
    php_amqp_flag_set_handlers.do_operation = php_amqp_flags_do_operation;
    php_amqp_flag_set_handlers.get_debug_info = php_amqp_flag_set_get_debug_info;

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Flags", "Flag", amqp_flag_interface_functions);
    amqp_flag_interface = zend_register_internal_interface(&ce);
    amqp_flag_interface->interface_gets_implemented = php_amqp_flag_interface_gets_implemented;

    for (size_t i = 0; i < sizeof(php_amqp_flag_uses) / sizeof(php_amqp_flag_uses[0]); i++) {
        INIT_CLASS_ENTRY_EX(ce, php_amqp_flag_uses[i].name, strlen(php_amqp_flag_uses[i].name), NULL);
        *php_amqp_flag_uses[i].ce = zend_register_internal_interface(&ce);
        zend_class_implements(*php_amqp_flag_uses[i].ce, 1, amqp_flag_interface);
    }

    amqp_flags_none_class_entry = php_amqp_flags_register_enum("AMQP\\Flags\\None", PHP_AMQP_FLAG_USE_ALL);

    for (size_t i = 0; i < sizeof(php_amqp_flags) / sizeof(php_amqp_flags[0]); i++) {
        php_amqp_flags[i].ce = php_amqp_flags_register_enum(php_amqp_flags[i].name, php_amqp_flags[i].uses);
    }

    for (size_t i = 0; i < sizeof(php_amqp_flag_sets) / sizeof(php_amqp_flag_sets[0]); i++) {
        php_amqp_flag_sets[i].ce =
            php_amqp_flags_register_set_class(php_amqp_flag_sets[i].name, php_amqp_flag_sets[i].uses);
    }

    INIT_NS_CLASS_ENTRY(ce, "AMQP\\Flags", "Complement", amqp_flags_complement_functions);
    amqp_flags_complement_class_entry = zend_register_internal_class(&ce);
    amqp_flags_complement_class_entry->ce_flags |= ZEND_ACC_FINAL | ZEND_ACC_NO_DYNAMIC_PROPERTIES;
    amqp_flags_complement_class_entry->create_object = php_amqp_flag_set_new;
    amqp_flags_complement_class_entry->default_object_handlers = &php_amqp_flag_set_handlers;

    return SUCCESS;
}

void php_amqp_flags_request_shutdown(void)
{
    if (PHP_AMQP_G(flag_sets)) {
        zend_hash_destroy(PHP_AMQP_G(flag_sets));
        FREE_HASHTABLE(PHP_AMQP_G(flag_sets));
        PHP_AMQP_G(flag_sets) = NULL;
    }

    if (PHP_AMQP_G(flag_complements)) {
        zend_hash_destroy(PHP_AMQP_G(flag_complements));
        FREE_HASHTABLE(PHP_AMQP_G(flag_complements));
        PHP_AMQP_G(flag_complements) = NULL;
    }
}
