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

/* Writes the properties of a value object for __serialize(): properties declared by the extension under their plain
 * name, which keeps the format independent of the class names, properties of subclasses as PHP writes them */
void php_amqp_serialize_properties(zend_object *object, zval *return_value);

/* Restores the properties written by php_amqp_serialize_properties() for __unserialize(), also those of data serialized
 * by 2.x, which mangles private properties with the deprecated class names. Then calls __wakeup() of a subclass that
 * does not override __unserialize() */
void php_amqp_unserialize_properties(zend_object *object, HashTable *data);
