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
#include "php.h"

/* Registers the pre-namespace name of a class, uses of it in compiled code raise E_DEPRECATED */
void php_amqp_register_deprecated_alias(const char *alias, zend_class_entry *ce);

/* Registers a deprecated class, uses of its name in compiled code raise E_DEPRECATED pointing to the replacement */
void php_amqp_register_deprecated_class(const char *name, zend_class_entry *replacement);

/* Restores the properties of an unserialized object, also from data written by 2.x where private properties are
 * mangled with the deprecated alias of their declaring class */
void php_amqp_unserialize_properties(zend_object *object, HashTable *data);

/* Moves properties unserialized as dynamic properties because 2.x mangled them with the unnamespaced class name into
 * their declared properties */
void php_amqp_unserialize_legacy_properties(zend_object *object);

PHP_MINIT_FUNCTION(amqp_deprecated_aliases);
PHP_MSHUTDOWN_FUNCTION(amqp_deprecated_aliases);
