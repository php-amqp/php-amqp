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
#ifndef PHP_AMQP_CONNECTION_RESOURCE_H
#define PHP_AMQP_CONNECTION_RESOURCE_H

#define PHP_AMQP_RESOURCE_RESPONSE_BREAK 1
#define PHP_AMQP_RESOURCE_RESPONSE_OK 0
#define PHP_AMQP_RESOURCE_RESPONSE_ERROR -1
#define PHP_AMQP_RESOURCE_RESPONSE_ERROR_CHANNEL_CLOSED -2
#define PHP_AMQP_RESOURCE_RESPONSE_ERROR_CONNECTION_CLOSED -3
#define PHP_AMQP_RESOURCE_RESPONSE_UNEXPECTED -4

extern int le_amqp_connection_resource;
extern int le_amqp_connection_resource_persistent;

#include "php_amqp.h"
#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
#else
    #include <amqp.h>
#endif

void php_amqp_prepare_for_disconnect(amqp_connection_resource *resource);

typedef struct _amqp_connection_params {
    char *login;
    char *password;
    char *host;
    char *vhost;
    int port;
    int channel_max;
    int frame_max;
    int heartbeat;
    double read_timeout;
    double write_timeout;
    double connect_timeout;
    double rpc_timeout;
    char *cacert;
    char *cert;
    char *key;
    int verify;
    int default_ca;
    int sasl_method;
    char *connection_name;
} amqp_connection_params;

/* Figure out what's going on connection and handle protocol exceptions, if any */
int php_amqp_connection_resource_error(
    amqp_rpc_reply_t reply,
    php_amqp_error *error,
    amqp_connection_resource *resource,
    amqp_channel_t channel_id
);

typedef enum { PHP_AMQP_WAIT_RETURN, PHP_AMQP_WAIT_CONFIRM, PHP_AMQP_CONSUME } php_amqp_receive_mode;

/* An in-range channel can have an empty slot. Only out-of-range ids return false. */
bool php_amqp_connection_lookup_channel(
    amqp_connection_resource *connection,
    amqp_channel_t id,
    amqp_channel_resource **owner
);

int php_amqp_connection_dispatch_frame(
    amqp_channel_resource *waiting,
    amqp_frame_t *frame,
    php_amqp_receive_mode mode,
    php_amqp_error *error
);

#ifndef PHP_WIN32
    #include <sys/socket.h>
    #include <signal.h>
#endif

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
typedef struct {
    sigset_t set;
    bool unblock;
    bool drain;
} php_amqp_sigpipe_guard;

void php_amqp_block_sigpipe(php_amqp_sigpipe_guard *guard);
void php_amqp_restore_sigpipe(php_amqp_sigpipe_guard *guard, bool check_pending);
#endif

/* Socket-related functions */
int php_amqp_set_resource_read_timeout(amqp_connection_resource *resource, double read_timeout);
int php_amqp_set_resource_write_timeout(amqp_connection_resource *resource, double write_timeout);

/* Whether the broker already closed the socket, without consuming any pending input */
bool php_amqp_connection_resource_peer_closed(amqp_connection_resource *resource);

/*Not socket-related rpc timeout function */
int php_amqp_set_resource_rpc_timeout(amqp_connection_resource *resource, double rpc_timeout);

/* Channel-related functions */
amqp_channel_t php_amqp_connection_resource_get_available_channel_id(amqp_connection_resource *resource);
int php_amqp_connection_resource_unregister_channel(amqp_connection_resource *resource, amqp_channel_t channel_id);
void php_amqp_connection_resource_reserve_channel(amqp_connection_resource *resource, amqp_channel_t channel_id);
void php_amqp_connection_resource_release_channel(amqp_connection_resource *resource, amqp_channel_t channel_id);
int php_amqp_connection_resource_register_channel(
    amqp_connection_resource *resource,
    amqp_channel_resource *channel_resource,
    amqp_channel_t channel_id
);

/* Creating and destroying resource */
amqp_connection_resource *connection_resource_constructor(amqp_connection_params *params, bool persistent);
ZEND_RSRC_DTOR_FUNC(amqp_connection_resource_dtor_persistent);
ZEND_RSRC_DTOR_FUNC(amqp_connection_resource_dtor);

#endif
