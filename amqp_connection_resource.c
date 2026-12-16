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
#include "ext/date/php_date.h"
#include "zend_exceptions.h"

#ifdef PHP_WIN32
    #include <stdint.h>
    #include "win32/signal.h"
#else
    #include <signal.h>
    #include <stdint.h>
    #include <stdio.h>
#endif

#if HAVE_LIBRABBITMQ_NEW_LAYOUT
    #include <rabbitmq-c/amqp.h>
    #include <rabbitmq-c/framing.h>
    #include <rabbitmq-c/tcp_socket.h>
    #include <rabbitmq-c/ssl_socket.h>
#else
    #include <amqp.h>
    #include <amqp_framing.h>
    #include <amqp_tcp_socket.h>
    #include <amqp_ssl_socket.h>
#endif

#ifdef PHP_WIN32
    #include "win32/unistd.h"
    #include <winsock2.h>
#else
    #include <unistd.h>
    #include <fcntl.h>
    #include <errno.h>
    #include <poll.h>
#endif

#if !defined(PHP_WIN32) && !defined(POLLRDHUP)
    #define POLLRDHUP 0
#endif

#include "amqp_methods_handling.h"
#include "amqp_connection_resource.h"
#include "amqp_connection_io.h"
#include "amqp_channel.h"
#include "php_amqp.h"

#ifndef E_DEPRECATED
    #define E_DEPRECATED E_WARNING
#endif

int le_amqp_connection_resource;
int le_amqp_connection_resource_persistent;

static void connection_resource_destructor(amqp_connection_resource *resource, int persistent);
static void php_amqp_close_connection_from_server(
    amqp_rpc_reply_t reply,
    php_amqp_error *error,
    amqp_connection_resource *resource
);
static void php_amqp_close_channel_from_server(
    amqp_rpc_reply_t reply,
    php_amqp_error *error,
    amqp_connection_resource *resource,
    amqp_channel_t channel_id
);


/* Figure out what's going on connection and handle protocol exceptions, if any */
int php_amqp_connection_resource_error(
    amqp_rpc_reply_t reply,
    php_amqp_error *error,
    amqp_connection_resource *resource,
    amqp_channel_t channel_id
)
{
    assert(resource != NULL);

    switch (reply.reply_type) {
        case AMQP_RESPONSE_NORMAL:
            return PHP_AMQP_RESOURCE_RESPONSE_OK;

        case AMQP_RESPONSE_NONE:
            spprintf(&error->message, 0, "Missing RPC reply type.");
            return PHP_AMQP_RESOURCE_RESPONSE_ERROR;

        case AMQP_RESPONSE_LIBRARY_EXCEPTION:
            spprintf(&error->message, 0, "%s", amqp_error_string2(reply.library_error));
            return PHP_AMQP_RESOURCE_RESPONSE_ERROR;

        case AMQP_RESPONSE_SERVER_EXCEPTION:
            switch (reply.reply.id) {
                case AMQP_CONNECTION_CLOSE_METHOD: {
                    php_amqp_close_connection_from_server(reply, error, resource);
                    return PHP_AMQP_RESOURCE_RESPONSE_ERROR_CONNECTION_CLOSED;
                }
                case AMQP_CHANNEL_CLOSE_METHOD: {
                    php_amqp_close_channel_from_server(reply, error, resource, channel_id);
                    return PHP_AMQP_RESOURCE_RESPONSE_ERROR_CHANNEL_CLOSED;
                }
            }
        /* Default for the above switch should be handled by the below default. */
        default:
            spprintf(&error->message, 0, "Unknown server error, method id 0x%08X", reply.reply.id);
            return PHP_AMQP_RESOURCE_RESPONSE_ERROR;
    }

    /* Should not never get here*/
}

static void php_amqp_close_connection_from_server(
    amqp_rpc_reply_t reply,
    php_amqp_error *error,
    amqp_connection_resource *resource
)
{
    amqp_connection_close_t *m = (amqp_connection_close_t *) reply.reply.decoded;
    int result;

    if (!reply.reply.id) {
        error->code = -1;
        spprintf(
            &error->message,
            0,
            "Server connection error: " ZEND_LONG_FMT ", message: %s",
            error->code,
            "unexpected response"
        );
    } else {
        error->code = m->reply_code;
        spprintf(
            &error->message,
            0,
            "Server connection error: %d, message: %.*s",
            m->reply_code,
            (int) m->reply_text.len,
            (char *) m->reply_text.bytes
        );
    }

    /*
	 *    - If r.reply.id == AMQP_CONNECTION_CLOSE_METHOD a connection exception
	 *      occurred, cast r.reply.decoded to amqp_connection_close_t* to see
	 *      details of the exception. The client amqp_send_method() a
	 *      amqp_connection_close_ok_t and disconnect from the broker.
	 */

    amqp_connection_close_ok_t *decoded = (amqp_connection_close_ok_t *) NULL;

    result = amqp_send_method(
        resource->connection_state,
        0, /* NOTE: 0-channel is reserved for things like this */
        AMQP_CONNECTION_CLOSE_OK_METHOD,
        &decoded
    );

    if (result != AMQP_STATUS_OK) {
        zend_throw_exception(amqp_channel_exception_class_entry, "An error occurred while closing the connection.", 0);
    }

    /* Prevent finishing AMQP connection in connection resource destructor */
    resource->state = PHP_AMQP_CONNECTION_FAILED;
}

static void php_amqp_close_channel_from_server(
    amqp_rpc_reply_t reply,
    php_amqp_error *error,
    amqp_connection_resource *resource,
    amqp_channel_t channel_id
)
{
    assert(channel_id > 0 && channel_id <= resource->max_slots);

    amqp_channel_close_t *m = (amqp_channel_close_t *) reply.reply.decoded;

    if (!reply.reply.id) {
        error->code = -1;
        spprintf(
            &error->message,
            0,
            "Server channel error: " ZEND_LONG_FMT ", message: %s",
            error->code,
            "unexpected response"
        );
    } else {
        error->code = m->reply_code;
        spprintf(
            &error->message,
            0,
            "Server channel error: %d, message: %.*s",
            m->reply_code,
            (int) m->reply_text.len,
            (char *) m->reply_text.bytes
        );
    }

    /*
	 *    - If r.reply.id == AMQP_CHANNEL_CLOSE_METHOD a channel exception
	 *      occurred, cast r.reply.decoded to amqp_channel_close_t* to see details
	 *      of the exception. The client should amqp_send_method() a
	 *      amqp_channel_close_ok_t. The channel must be re-opened before it
	 *      can be used again. Any resources associated with the channel
	 *      (auto-delete exchanges, auto-delete queues, consumers) are invalid
	 *      and must be recreated before attempting to use them again.
	 */
    if (resource) {
        int result;
        amqp_channel_close_ok_t *decoded = (amqp_channel_close_ok_t *) NULL;

        result = amqp_send_method(resource->connection_state, channel_id, AMQP_CHANNEL_CLOSE_OK_METHOD, &decoded);
        if (result != AMQP_STATUS_OK) {
            zend_throw_exception(amqp_channel_exception_class_entry, "An error occurred while closing channel.", 0);
        }
    }
}


bool php_amqp_connection_lookup_channel(
    amqp_connection_resource *connection,
    amqp_channel_t id,
    amqp_channel_resource **owner
)
{
    if (id == 0 || id > connection->max_slots) {
        *owner = NULL;
        return false;
    }

    *owner = connection->slots[id - 1].channel;
    return true;
}

static void php_amqp_handle_server_close(
    amqp_connection_resource *connection,
    amqp_channel_resource *owner,
    const amqp_frame_t *frame,
    php_amqp_receive_mode mode
)
{
    amqp_rpc_reply_t reply = {0};
    if ((frame->payload.method.id == AMQP_CONNECTION_CLOSE_METHOD && frame->channel == 0) ||
        (frame->payload.method.id == AMQP_CHANNEL_CLOSE_METHOD && owner)) {
        reply.reply_type = AMQP_RESPONSE_SERVER_EXCEPTION;
        reply.reply = frame->payload.method;
    } else {
        reply.reply_type = AMQP_RESPONSE_LIBRARY_EXCEPTION;
        reply.library_error = AMQP_STATUS_WRONG_METHOD;
    }

    zend_class_entry *exception_ce = amqp_exception_class_entry;
    if (mode == PHP_AMQP_WAIT_CONFIRM) {
        exception_ce = amqp_channel_exception_class_entry;
    } else if (mode == PHP_AMQP_WAIT_RETURN) {
        exception_ce = amqp_queue_exception_class_entry;
    }
    php_amqp_handle_reply_error(reply, connection, owner, exception_ce);
}

int php_amqp_connection_dispatch_frame(
    amqp_channel_resource *waiting,
    amqp_frame_t *frame,
    php_amqp_receive_mode mode,
    php_amqp_error *error
)
{
    amqp_connection_resource *connection = waiting->connection_resource;
    amqp_channel_resource *owner;
    php_amqp_connection_lookup_channel(connection, frame->channel, &owner);

    if (frame->frame_type != AMQP_FRAME_METHOD) {
        const char *message = owner == waiting ? amqp_error_string2(AMQP_STATUS_UNEXPECTED_STATE) : "Channel mismatch";
        spprintf(&error->message, 0, "%s", message);
        return PHP_AMQP_RESOURCE_RESPONSE_UNEXPECTED;
    }

    amqp_method_t *method = &frame->payload.method;
    if (method->id == AMQP_CONNECTION_CLOSE_METHOD || method->id == AMQP_CHANNEL_CLOSE_METHOD) {
        php_amqp_handle_server_close(connection, owner, frame, mode);
        return PHP_AMQP_RESOURCE_RESPONSE_BREAK;
    }

    if (!owner && frame->channel > 0 && frame->channel <= connection->max_slots &&
        connection->slots[frame->channel - 1].state == PHP_AMQP_SLOT_RETIRED) {
        /* The channel is closed, so its buffered confirms and returns have no recipient. */
        switch (method->id) {
            case AMQP_BASIC_ACK_METHOD:
            case AMQP_BASIC_NACK_METHOD:
                return PHP_AMQP_RESOURCE_RESPONSE_OK;
            case AMQP_BASIC_RETURN_METHOD:
            case AMQP_BASIC_DELIVER_METHOD: {
                amqp_message_t discarded;
                amqp_rpc_reply_t reply = amqp_read_message(connection->connection_state, frame->channel, &discarded, 0);
                if (reply.reply_type == AMQP_RESPONSE_NORMAL) {
                    amqp_destroy_message(&discarded);
                    return PHP_AMQP_RESOURCE_RESPONSE_OK;
                }
                break;
            }
        }
    }
    if (!owner || !owner->parent) {
        spprintf(&error->message, 0, "Channel mismatch");
        return PHP_AMQP_RESOURCE_RESPONSE_UNEXPECTED;
    }

    bool foreign = owner != waiting;
    if (!foreign && mode == PHP_AMQP_WAIT_RETURN && method->id != AMQP_BASIC_RETURN_METHOD) {
        return PHP_AMQP_RESOURCE_RESPONSE_UNEXPECTED;
    }

    int status = php_amqp_dispatch_method(error, owner, method, foreign);
    /* A foreign method that could not be handled is unexpected for the waiting channel. */
    if (foreign && status < PHP_AMQP_RESOURCE_RESPONSE_OK) {
        return PHP_AMQP_RESOURCE_RESPONSE_UNEXPECTED;
    }
    return status;
}

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
    #include <pthread.h>
    #include <errno.h>
    #include <time.h>

void php_amqp_block_sigpipe(php_amqp_sigpipe_guard *guard)
{
    sigset_t previous, pending;
    sigemptyset(&guard->set);
    sigaddset(&guard->set, SIGPIPE);
    guard->unblock = pthread_sigmask(SIG_BLOCK, &guard->set, &previous) == 0 && !sigismember(&previous, SIGPIPE);
    guard->drain = guard->unblock && sigpending(&pending) == 0 && !sigismember(&pending, SIGPIPE);
}

void php_amqp_restore_sigpipe(php_amqp_sigpipe_guard *guard, bool check_pending)
{
    int saved_errno = errno;
    if (check_pending && guard->drain) {
        struct timespec zero = {0, 0};
        while (sigtimedwait(&guard->set, NULL, &zero) == -1 && errno == EINTR) {
        }
    }
    if (guard->unblock) {
        pthread_sigmask(SIG_UNBLOCK, &guard->set, NULL);
    }
    errno = saved_errno;
}
#endif

/* Socket-related functions */
#ifdef PHP_WIN32
/* SO_RCVTIMEO and SO_SNDTIMEO take milliseconds, 0 means no timeout. Windows used to wait 500 ms longer than
 * requested, but Windows Server 2022, Windows Server 2025 and Windows 11 wait as requested, rounded up to the
 * scheduler tick, see #740 */
static DWORD php_amqp_windows_socket_timeout(double timeout)
{
    if (timeout == 0.) {
        return 0;
    }

    /* Do not round a short positive timeout down to no timeout, nor overflow a long one */
    return (DWORD) min(max(timeout * 1.e+3, 1.), (double) MAXDWORD);
}
#endif

int php_amqp_set_resource_read_timeout(amqp_connection_resource *resource, double timeout)
{
    assert(timeout >= 0.0);

#ifdef PHP_WIN32
    DWORD read_timeout = php_amqp_windows_socket_timeout(timeout);
#else
    struct timeval read_timeout;
    read_timeout.tv_sec = (int) floor(timeout);
    read_timeout.tv_usec = (int) ((timeout - floor(timeout)) * 1.e+6);
#endif

    if (0 != setsockopt(
                 amqp_get_sockfd(resource->connection_state),
                 SOL_SOCKET,
                 SO_RCVTIMEO,
                 (char *) &read_timeout,
                 sizeof(read_timeout)
             )) {
        zend_throw_exception(amqp_connection_exception_class_entry, "Socket error: cannot setsockopt SO_RCVTIMEO", 0);
        return 0;
    }

    resource->read_timeout = timeout;

    return 1;
}

int php_amqp_set_resource_rpc_timeout(amqp_connection_resource *resource, double timeout)
{
    assert(timeout >= 0.0);

#if AMQP_VERSION_MAJOR * 100 + AMQP_VERSION_MINOR * 10 + AMQP_VERSION_PATCH >= 90
    struct timeval rpc_timeout;

    rpc_timeout.tv_sec = (int) floor(timeout);
    rpc_timeout.tv_usec = (int) ((timeout - floor(timeout)) * 1.e+6);

    if (AMQP_STATUS_OK != amqp_set_rpc_timeout(resource->connection_state, timeout == 0.0 ? NULL : &rpc_timeout)) {
        zend_throw_exception(amqp_connection_exception_class_entry, "Cannot set rpc_timeout", 0);
        return 0;
    }
#endif

    resource->rpc_timeout = timeout;

    return 1;
}

int php_amqp_set_resource_write_timeout(amqp_connection_resource *resource, double timeout)
{
    assert(timeout >= 0.0);

#ifdef PHP_WIN32
    DWORD write_timeout = php_amqp_windows_socket_timeout(timeout);
#else
    struct timeval write_timeout;
    write_timeout.tv_sec = (int) floor(timeout);
    write_timeout.tv_usec = (int) ((timeout - floor(timeout)) * 1.e+6);
#endif

    if (0 != setsockopt(
                 amqp_get_sockfd(resource->connection_state),
                 SOL_SOCKET,
                 SO_SNDTIMEO,
                 (char *) &write_timeout,
                 sizeof(write_timeout)
             )) {
        zend_throw_exception(amqp_connection_exception_class_entry, "Socket error: cannot setsockopt SO_SNDTIMEO", 0);
        return 0;
    }

    resource->write_timeout = timeout;

    return 1;
}


bool php_amqp_connection_resource_peer_closed(amqp_connection_resource *resource)
{
    int fd = amqp_get_sockfd(resource->connection_state);

    if (fd < 0) {
        return true;
    }

#ifdef PHP_WIN32
    WSAPOLLFD pfd;

    pfd.fd = (SOCKET) fd;
    pfd.events = POLLRDNORM;
    pfd.revents = 0;

    if (WSAPoll(&pfd, 1, 0) <= 0) {
        return false;
    }

    /* WSAPoll reports the peer's graceful close as POLLHUP, even when unread frames are queued before it */
    return (pfd.revents & (POLLHUP | POLLERR | POLLNVAL)) != 0;
#else
    struct pollfd pfd;
    int res;

    pfd.fd = fd;
    pfd.events = POLLIN | POLLRDHUP;
    pfd.revents = 0;

    do {
        res = poll(&pfd, 1, 0);
    } while (res < 0 && errno == EINTR);

    if (res <= 0) {
        return false;
    }

    /* POLLRDHUP (Linux) reports the peer's FIN even when unread frames (e.g. heartbeats) are queued before it */
    if (pfd.revents & (POLLHUP | POLLERR | POLLNVAL | POLLRDHUP)) {
        return true;
    }

    if (!(pfd.revents & POLLIN)) {
        return false;
    }

    /* Elsewhere, only detect EOF without pending data; reading frames here would steal them from later waits */
    char byte;
    ssize_t received;

    do {
        received = recv(fd, &byte, 1, MSG_PEEK | MSG_DONTWAIT);
    } while (received < 0 && errno == EINTR);

    return received == 0 || (received < 0 && errno != EAGAIN && errno != EWOULDBLOCK);
#endif
}


/* Channel-related functions */

bool php_amqp_attach_channel(amqp_connection_resource *connection, amqp_channel_resource *channel)
{
    if (!php_amqp_connection_is_usable(connection)) {
        return false;
    }

    /* A close-ok ends the broker's stream for this id, but an RPC may already have queued earlier
     * frames. With no channels left every queued channel frame is obsolete. Otherwise keep retired
     * ids out of circulation until the active channels have read their frames. */
    if (!connection->used_slots) {
        while (amqp_frames_enqueued(connection->connection_state)) {
            amqp_frame_t frame;
            if (amqp_simple_wait_frame(connection->connection_state, &frame) != AMQP_STATUS_OK) {
                return false;
            }
        }
    }
    bool queued = amqp_frames_enqueued(connection->connection_state);

    /* Start at the used count to avoid immediately recycling the most recently freed id (gh50). */
    for (amqp_channel_t i = 0; i < connection->max_slots; i++) {
        amqp_channel_t index = (amqp_channel_t) ((connection->used_slots + i) % connection->max_slots);
        php_amqp_channel_slot *slot = &connection->slots[index];
        if (slot->state != PHP_AMQP_SLOT_FREE && (queued || slot->state != PHP_AMQP_SLOT_RETIRED)) {
            continue;
        }

        slot->state = PHP_AMQP_SLOT_ATTACHED;
        slot->channel = channel;
        connection->used_slots++;
        channel->connection_resource = connection;
        channel->channel_id = (amqp_channel_t) (index + 1);
        channel->generation = ++PHP_AMQP_G(channel_generation);
        channel->state = PHP_AMQP_CHANNEL_OPENING;
        return true;
    }

    return false;
}

static void php_amqp_detach_channel(amqp_channel_resource *channel, php_amqp_slot_state next)
{
    amqp_connection_resource *connection = channel->connection_resource;
    assert(connection && channel->channel_id > 0 && channel->channel_id <= connection->max_slots);
    php_amqp_channel_slot *slot = &connection->slots[channel->channel_id - 1];
    assert(slot->state == PHP_AMQP_SLOT_ATTACHED && slot->channel == channel);

    channel->connection_resource = NULL;
    slot->channel = NULL;
    slot->state = next;
    if (next == PHP_AMQP_SLOT_FREE) {
        if (amqp_frames_enqueued(connection->connection_state)) {
            slot->state = PHP_AMQP_SLOT_RETIRED;
        }
        connection->used_slots--;
    }
}

/* A broker close or lost transport needs no channel.close. A crossed close already detached the channel,
 * so it must not release the reserved id. */
void php_amqp_invalidate_channel(amqp_channel_resource *channel)
{
    if (channel->connection_resource) {
        php_amqp_detach_channel(channel, PHP_AMQP_SLOT_FREE);
    }
    channel->state = PHP_AMQP_CHANNEL_CLOSED;
}

amqp_connection_resource *php_amqp_begin_channel_close(amqp_channel_resource *channel)
{
    amqp_connection_resource *connection = channel->connection_resource;
    if (!connection) {
        return NULL;
    }

    /* During graceful connection teardown only close handshakes may still use the transport. */
    if (!php_amqp_channel_is_open(channel) ||
        (!php_amqp_connection_is_open(connection) && connection->state != PHP_AMQP_CONNECTION_CLOSING) ||
        php_amqp_connection_resource_is_foreign(connection)) {
        php_amqp_invalidate_channel(channel);
        return NULL;
    }

    /* Detach before the RPC. Its failure can recursively tear down and free the transport. */
    channel->state = PHP_AMQP_CHANNEL_CLOSING;
    php_amqp_detach_channel(channel, PHP_AMQP_SLOT_RESERVED);
    return connection;
}

void php_amqp_confirm_channel_close(amqp_connection_resource *connection, amqp_channel_resource *channel)
{
    php_amqp_channel_slot *slot = &connection->slots[channel->channel_id - 1];
    assert(channel->state == PHP_AMQP_CHANNEL_CLOSING && slot->state == PHP_AMQP_SLOT_RESERVED);
    slot->state = amqp_frames_enqueued(connection->connection_state) ? PHP_AMQP_SLOT_RETIRED : PHP_AMQP_SLOT_FREE;
    connection->used_slots--;
    channel->state = PHP_AMQP_CHANNEL_CLOSED;
}


/* Creating and destroying resource */

amqp_connection_resource *connection_resource_constructor(amqp_connection_params *params, bool persistent)
{
    struct timeval tv = {0};
    struct timeval *tv_ptr = &tv;
    zend_string *std_datetime;

    amqp_table_entry_t client_properties_entries[4];
    amqp_table_t client_properties_table;

    amqp_table_entry_t custom_properties_entries[2];
    amqp_table_t custom_properties_table;

    amqp_connection_resource *resource;

    /* Allocate space for the connection resource */
    resource = (amqp_connection_resource *) pecalloc(1, sizeof(amqp_connection_resource), persistent);
    resource->state = PHP_AMQP_CONNECTION_OPENING;
    resource->is_persistent = persistent;

#ifndef PHP_WIN32
    resource->owner_pid = getpid();
#endif

    /* Create the connection */
    resource->connection_state = amqp_new_connection();
    if (!resource->connection_state) {
        pefree(resource, persistent);
        zend_throw_exception(amqp_connection_exception_class_entry, "Could not allocate AMQP connection state.", 0);
        return NULL;
    }

#if AMQP_VERSION < AMQP_VERSION_CODE(0, 14, 0, 0)
    if (params->default_ca) {
        zend_throw_exception(
            amqp_connection_exception_class_entry,
            "Socket error: using the default CA certificates requires librabbitmq 0.14.0 or later.",
            0
        );
        connection_resource_destructor(resource, persistent);

        return NULL;
    }
#endif

    /* Create socket object */
    if (params->cacert || params->default_ca) {
        resource->socket = amqp_ssl_socket_new(resource->connection_state);

        if (!resource->socket) {
            zend_throw_exception(
                amqp_connection_exception_class_entry,
                "Socket error: could not create SSL socket.",
                0
            );
            connection_resource_destructor(resource, persistent);

            return NULL;
        }


        if (params->cacert && amqp_ssl_socket_set_cacert(resource->socket, params->cacert) != AMQP_STATUS_OK) {
            zend_throw_exception(
                amqp_connection_exception_class_entry,
                "Socket error: could not set CA certificate.",
                0
            );
            connection_resource_destructor(resource, persistent);

            return NULL;
        }

#if AMQP_VERSION >= AMQP_VERSION_CODE(0, 14, 0, 0)
        if (params->default_ca && amqp_ssl_socket_enable_default_verify_paths(resource->socket) != AMQP_STATUS_OK) {
            zend_throw_exception(
                amqp_connection_exception_class_entry,
                "Socket error: could not load the default CA certificates.",
                0
            );
            connection_resource_destructor(resource, persistent);

            return NULL;
        }
#endif

#if AMQP_VERSION_MAJOR * 100 + AMQP_VERSION_MINOR * 10 + AMQP_VERSION_PATCH >= 80
        amqp_ssl_socket_set_verify_peer(resource->socket, params->verify);
        amqp_ssl_socket_set_verify_hostname(resource->socket, params->verify);
#else
        amqp_ssl_socket_set_verify(resource->socket, params->verify);
#endif

        if (params->cert && params->key) {
            int client_cert_result = amqp_ssl_socket_set_key(resource->socket, params->cert, params->key);
            if (client_cert_result != AMQP_STATUS_OK) {
                zend_throw_exception_ex(
                    amqp_connection_exception_class_entry,
                    0,
                    "Socket error: could not set client cert, %s",
                    amqp_error_string2(client_cert_result)
                );
                connection_resource_destructor(resource, persistent);

                return NULL;
            }
        }

    } else {
        if (params->cert || params->key) {
            zend_throw_exception(
                amqp_connection_exception_class_entry,
                "Socket error: a TLS client certificate or key was configured without a CA certificate (cacert or "
                "default_ca); "
                "refusing to fall back to an unencrypted connection.",
                0
            );
            connection_resource_destructor(resource, persistent);

            return NULL;
        }

        resource->socket = amqp_tcp_socket_new(resource->connection_state);

        if (!resource->socket) {
            zend_throw_exception(amqp_connection_exception_class_entry, "Socket error: could not create socket.", 0);
            connection_resource_destructor(resource, persistent);

            return NULL;
        }
    }

    if (params->connect_timeout > 0) {
        tv.tv_sec = (long int) params->connect_timeout;
        tv.tv_usec = (long int) ((params->connect_timeout - tv.tv_sec) * 1000000);
    } else {
        tv_ptr = NULL;
    }

    /* Try to connect and verify that no error occurred */
    int connection_result = amqp_socket_open_noblock(resource->socket, params->host, params->port, tv_ptr);
    if (connection_result != AMQP_STATUS_OK) {

        zend_throw_exception_ex(
            amqp_connection_exception_class_entry,
            0,
            "Socket error: could not connect to host, %s",
            amqp_error_string2(connection_result)
        );
        connection_resource_destructor(resource, persistent);

        return NULL;
    }

#if !defined(PHP_WIN32) && defined(SO_NOSIGPIPE)
    int enabled = 1;
    if (setsockopt(amqp_get_sockfd(resource->connection_state), SOL_SOCKET, SO_NOSIGPIPE, &enabled, sizeof(enabled)) !=
        0) {
        zend_throw_exception(amqp_connection_exception_class_entry, "Could not configure socket SIGPIPE handling.", 0);
        connection_resource_destructor(resource, persistent);
        return NULL;
    }
#endif

    if (!php_amqp_set_resource_read_timeout(resource, params->read_timeout)) {
        connection_resource_destructor(resource, persistent);
        return NULL;
    }

    if (!php_amqp_set_resource_write_timeout(resource, params->write_timeout)) {
        connection_resource_destructor(resource, persistent);
        return NULL;
    }

    if (!php_amqp_set_resource_rpc_timeout(resource, params->rpc_timeout)) {
        connection_resource_destructor(resource, persistent);
        return NULL;
    }

    client_properties_entries[0].key = amqp_cstring_bytes("type");
    client_properties_entries[0].value.kind = AMQP_FIELD_KIND_UTF8;
    client_properties_entries[0].value.value.bytes = amqp_cstring_bytes("php-amqp extension");

    client_properties_entries[1].key = amqp_cstring_bytes("version");
    client_properties_entries[1].value.kind = AMQP_FIELD_KIND_UTF8;
    client_properties_entries[1].value.value.bytes = amqp_cstring_bytes(PHP_AMQP_VERSION);

    client_properties_entries[2].key = amqp_cstring_bytes("connection type");
    client_properties_entries[2].value.kind = AMQP_FIELD_KIND_UTF8;
    client_properties_entries[2].value.value.bytes = amqp_cstring_bytes(persistent ? "persistent" : "transient");

    client_properties_entries[3].key = amqp_cstring_bytes("connection started");
    client_properties_entries[3].value.kind = AMQP_FIELD_KIND_UTF8;
    std_datetime = php_format_date("D, d M Y H:i:s \\G\\M\\T", sizeof("D, d M Y H:i:s \\G\\M\\T") - 1, time(NULL), 0);
    client_properties_entries[3].value.value.bytes = amqp_cstring_bytes(ZSTR_VAL(std_datetime));

    client_properties_table.entries = client_properties_entries;
    client_properties_table.num_entries = sizeof(client_properties_entries) / sizeof(amqp_table_entry_t);

    custom_properties_entries[0].key = amqp_cstring_bytes("client");
    custom_properties_entries[0].value.kind = AMQP_FIELD_KIND_TABLE;
    custom_properties_entries[0].value.value.table = client_properties_table;


    if (params->connection_name) {
        custom_properties_entries[1].key = amqp_cstring_bytes("connection_name");
        custom_properties_entries[1].value.kind = AMQP_FIELD_KIND_UTF8;
        custom_properties_entries[1].value.value.bytes = amqp_cstring_bytes(params->connection_name);
    }

    custom_properties_table.entries = custom_properties_entries;
    custom_properties_table.num_entries = params->connection_name ? 2 : 1;

    /* We can assume that connection established here but it is not true, real handshake goes during login */

    assert(params->frame_max > 0);

    amqp_rpc_reply_t res = amqp_login_with_properties(
        resource->connection_state,
        params->vhost,
        params->channel_max,
        params->frame_max,
        params->heartbeat,
        &custom_properties_table,
        params->sasl_method,
        params->login,
        params->password
    );

    zend_string_release(std_datetime);

    if (AMQP_RESPONSE_NORMAL != res.reply_type) {
        php_amqp_error error = {0};
        php_amqp_connection_resource_error(res, &error, resource, 0);
        php_amqp_throw_error(&error, amqp_connection_exception_class_entry);

        /* https://www.rabbitmq.com/resources/specs/amqp0-9-1.pdf
		 *
		 * 2.2.4 The Connection Class:
		 * ... a peer that detects an error MUST close the socket without sending any further data.
		 *
		 * 4.10.2 Denial of Service Attacks:
		 * ... The general response to any exceptional condition in the connection negotiation is to pause that connection
		 * (presumably a thread) for a period of several seconds and then to close the network connection. This
		 * includes syntax errors, over-sized data, and failed attempts to authenticate.
		 */
        connection_resource_destructor(resource, persistent);
        return NULL;
    }

    /* Allocate space for the channel slots in the ring buffer */
    resource->max_slots = (amqp_channel_t) amqp_get_channel_max(resource->connection_state);
    assert(resource->max_slots > 0);

    resource->slots = pecalloc(resource->max_slots, sizeof(*resource->slots), persistent);

    return resource;
}

ZEND_RSRC_DTOR_FUNC(amqp_connection_resource_dtor_persistent)
{
    amqp_connection_resource *resource = (amqp_connection_resource *) res->ptr;

    connection_resource_destructor(resource, 1);
}

ZEND_RSRC_DTOR_FUNC(amqp_connection_resource_dtor)
{
    amqp_connection_resource *resource = (amqp_connection_resource *) res->ptr;

    connection_resource_destructor(resource, 0);
}

#ifndef PHP_WIN32
/* Replace socket fd inherited from another process with /dev/null, so that closing it (incl. TLS shutdown) never
 * writes to the socket shared with that process. Closing our copy of the fd does not affect the other process. */
static bool php_amqp_connection_resource_detach_socket(amqp_connection_resource *resource)
{
    int fd = amqp_get_sockfd(resource->connection_state);
    int null_fd;
    bool detached;

    if (fd < 0) {
        return true;
    }

    null_fd = open("/dev/null", O_RDWR);

    if (null_fd < 0) {
        return false;
    }

    detached = dup2(null_fd, fd) >= 0;
    close(null_fd);

    return detached;
}
#endif

static void connection_resource_destructor(amqp_connection_resource *resource, int persistent)
{
    assert(resource != NULL);

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
    php_amqp_sigpipe_guard guard;
    php_amqp_block_sigpipe(&guard);
#endif

    php_amqp_prepare_for_disconnect(resource);
    if (resource->parent) {
        resource->parent->connection_resource = NULL;
    }

    php_amqp_invalidate_streams(resource);

    bool destroy_connection = true;
#ifndef PHP_WIN32
    if (php_amqp_connection_resource_is_foreign(resource)) {
        /* If detaching fails, leak the library state rather than write to the parent's socket. */
        destroy_connection = php_amqp_connection_resource_detach_socket(resource);
    }
#endif

    if (resource->state == PHP_AMQP_CONNECTION_CLOSING && !php_amqp_connection_resource_is_foreign(resource)) {
        amqp_connection_close(resource->connection_state, AMQP_REPLY_SUCCESS);
    }

    if (resource->slots) {
        pefree(resource->slots, persistent);
    }

    if (destroy_connection) {
        amqp_destroy_connection(resource->connection_state);
    }

#if !defined(PHP_WIN32) && !defined(SO_NOSIGPIPE)
    php_amqp_restore_sigpipe(&guard, true);
#endif

    pefree(resource, persistent);
}

void php_amqp_prepare_for_disconnect(amqp_connection_resource *resource)
{
    /* Request cleanup can be followed by the transport destructor. Never restart a graceful close. */
    if (resource->state == PHP_AMQP_CONNECTION_CLOSING || resource->state == PHP_AMQP_CONNECTION_OPENING) {
        return;
    }
    if (resource->state != PHP_AMQP_CONNECTION_FAILED) {
        resource->state = PHP_AMQP_CONNECTION_CLOSING;
    }

    for (amqp_channel_t i = 0; i < resource->max_slots; i++) {
        amqp_channel_resource *channel = resource->slots[i].channel;
        if (channel) {
            php_amqp_close_channel(channel, false);
        }
    }
}
