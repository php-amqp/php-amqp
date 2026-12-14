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

#include "amqp_basic_properties.h"
#include "amqp_methods_handling.h"

static int php_amqp_call_callback_with_params(zval params, amqp_callback_bucket *cb);
static int php_amqp_call_basic_return_callback(amqp_basic_return_t *m, amqp_message_t *msg, amqp_callback_bucket *cb);
static int php_amqp_call_basic_ack_callback(amqp_basic_ack_t *m, amqp_callback_bucket *cb);
static int php_amqp_call_basic_nack_callback(amqp_basic_nack_t *m, amqp_callback_bucket *cb);

static int php_amqp_handle_basic_return(php_amqp_error *error, amqp_channel_object *channel, amqp_method_t *method)
{
    amqp_rpc_reply_t ret;
    amqp_message_t msg;
    int status = PHP_AMQP_RESOURCE_RESPONSE_OK;

    assert(AMQP_BASIC_RETURN_METHOD == method->id);

    amqp_basic_return_t *m = (amqp_basic_return_t *) method->decoded;

    ret = amqp_read_message(
        channel->channel_resource->connection_resource->connection_state,
        channel->channel_resource->channel_id,
        &msg,
        0
    );

    if (AMQP_RESPONSE_NORMAL != ret.reply_type) {
        return php_amqp_connection_resource_error(
            ret,
            error,
            channel->channel_resource->connection_resource,
            channel->channel_resource->channel_id
        );
    }

    if (channel->callbacks.basic_return.fci.size > 0) {
        status = php_amqp_call_basic_return_callback(m, &msg, &channel->callbacks.basic_return);
    } else {
        zend_error(
            E_NOTICE,
            "Unhandled basic.return method from server received. Use AMQP\\Channel::setReturnCallback() to process it."
        );
        status = PHP_AMQP_RESOURCE_RESPONSE_BREAK;
    }

    amqp_destroy_message(&msg);

    return status;
}

static int php_amqp_call_basic_return_callback(amqp_basic_return_t *m, amqp_message_t *msg, amqp_callback_bucket *cb)
{
    zval params;
    zval basic_properties;

    int status = PHP_AMQP_RESOURCE_RESPONSE_OK;

    ZVAL_UNDEF(&params);
    array_init(&params);

    ZVAL_UNDEF(&basic_properties);

    /* callback(int $reply_code, string $reply_text, string $exchange, string $routing_key, AMQPBasicProperties $properties, string $body); */

    add_next_index_long(&params, (zend_long) m->reply_code);
    add_next_index_stringl(&params, m->reply_text.bytes, m->reply_text.len);
    add_next_index_stringl(&params, m->exchange.bytes, m->exchange.len);
    add_next_index_stringl(&params, m->routing_key.bytes, m->routing_key.len);

    php_amqp_basic_properties_to_zval(&msg->properties, &basic_properties);
    add_next_index_zval(&params, &basic_properties);
    Z_ADDREF_P(&basic_properties);

    add_next_index_stringl(&params, msg->body.bytes, msg->body.len);

    status = php_amqp_call_callback_with_params(params, cb);

    zval_ptr_dtor(&basic_properties);

    return status;
}

static int php_amqp_handle_basic_ack(amqp_channel_object *channel, amqp_method_t *method)
{
    assert(AMQP_BASIC_ACK_METHOD == method->id);

    amqp_basic_ack_t *m = (amqp_basic_ack_t *) method->decoded;

    if (channel->callbacks.basic_ack.fci.size > 0) {
        return php_amqp_call_basic_ack_callback(m, &channel->callbacks.basic_ack);
    }

    zend_error(
        E_NOTICE,
        "Unhandled basic.ack method from server received. Use AMQP\\Channel::setConfirmCallback() to process it."
    );

    return PHP_AMQP_RESOURCE_RESPONSE_BREAK;
}

static int php_amqp_call_basic_ack_callback(amqp_basic_ack_t *m, amqp_callback_bucket *cb)
{
    zval params;

    ZVAL_UNDEF(&params);
    array_init(&params);

    /* callback(int $delivery_tag, bool $multiple); */
    add_next_index_long(&params, (zend_long) m->delivery_tag);
    add_next_index_bool(&params, m->multiple);

    return php_amqp_call_callback_with_params(params, cb);
}

static int php_amqp_handle_basic_nack(amqp_channel_object *channel, amqp_method_t *method)
{
    int status = PHP_AMQP_RESOURCE_RESPONSE_OK;

    assert(AMQP_BASIC_NACK_METHOD == method->id);

    amqp_basic_nack_t *m = (amqp_basic_nack_t *) method->decoded;

    if (channel->callbacks.basic_nack.fci.size > 0) {
        status = php_amqp_call_basic_nack_callback(m, &channel->callbacks.basic_nack);
    } else {
        zend_error(
            E_NOTICE,
            "Unhandled basic.nack method from server received. Use AMQP\\Channel::setConfirmCallback() to process it."
        );
        status = PHP_AMQP_RESOURCE_RESPONSE_BREAK;
    }

    return status;
}

static int php_amqp_call_basic_nack_callback(amqp_basic_nack_t *m, amqp_callback_bucket *cb)
{
    zval params;

    ZVAL_UNDEF(&params);
    array_init(&params);

    /* callback(int $delivery_tag, bool $multiple, bool $requeue); */
    add_next_index_long(&params, (zend_long) m->delivery_tag);
    add_next_index_bool(&params, m->multiple);
    add_next_index_bool(&params, m->requeue);

    return php_amqp_call_callback_with_params(params, cb);
}

static int php_amqp_call_callback_with_params(zval params, amqp_callback_bucket *cb)
{
    zend_fcall_info fci = cb->fci;
    zend_fcall_info_cache fcc = cb->fcc;
    zval retval;
    ZVAL_UNDEF(&retval);
    Z_TRY_ADDREF(fci.function_name);
    if (fci.object) {
        GC_ADDREF(fci.object);
    }

    zend_fcall_info_args(&fci, &params);
    fci.retval = &retval;
    zend_call_function(&fci, &fcc);
    bool stop = Z_TYPE(retval) == IS_FALSE;

    zend_fcall_info_args_clear(&fci, 1);
    zval_ptr_dtor(&params);
    zval_ptr_dtor(&retval);
    zval_ptr_dtor(&fci.function_name);
    if (fci.object) {
        OBJ_RELEASE(fci.object);
    }

    return stop || EG(exception) ? PHP_AMQP_RESOURCE_RESPONSE_BREAK : PHP_AMQP_RESOURCE_RESPONSE_OK;
}

/* Whether a channel resource read again after a callback is still the open one it was before */
static bool php_amqp_channel_resource_is_current(
    amqp_channel_resource *channel_resource,
    amqp_connection_resource *connection_resource,
    uint64_t generation
)
{
    return channel_resource && channel_resource->generation == generation && channel_resource->is_connected &&
           channel_resource->connection_resource == connection_resource;
}

static void php_amqp_enqueue_confirm(
    amqp_channel_resource *channel_resource,
    amqp_method_number_t id,
    uint64_t delivery_tag,
    amqp_boolean_t multiple,
    amqp_boolean_t requeue
)
{
    /* Compact the already replayed head before growing */
    if (channel_resource->pending_confirms_head > 0) {
        memmove(
            channel_resource->pending_confirms,
            channel_resource->pending_confirms + channel_resource->pending_confirms_head,
            channel_resource->pending_confirms_count * sizeof(amqp_pending_confirm)
        );
        channel_resource->pending_confirms_head = 0;
    }

    if (channel_resource->pending_confirms_count == channel_resource->pending_confirms_size) {
        channel_resource->pending_confirms_size =
            channel_resource->pending_confirms_size ? channel_resource->pending_confirms_size * 2 : 16;
        channel_resource->pending_confirms = safe_erealloc(
            channel_resource->pending_confirms,
            channel_resource->pending_confirms_size,
            sizeof(amqp_pending_confirm),
            0
        );
    }

    amqp_pending_confirm *confirm = &channel_resource->pending_confirms[channel_resource->pending_confirms_count++];
    confirm->id = id;
    confirm->delivery_tag = delivery_tag;
    confirm->multiple = multiple;
    confirm->requeue = requeue;
}

void php_amqp_free_pending_confirms(amqp_channel_resource *channel_resource)
{
    if (channel_resource->pending_confirms) {
        efree(channel_resource->pending_confirms);
    }
    channel_resource->pending_confirms = NULL;
    channel_resource->pending_confirms_head = 0;
    channel_resource->pending_confirms_count = 0;
    channel_resource->pending_confirms_size = 0;
}

int php_amqp_handle_pending_confirms(amqp_channel_object *channel)
{
    amqp_channel_resource *channel_resource = channel->channel_resource;
    amqp_connection_resource *connection_resource = channel_resource->connection_resource;
    uint64_t generation = channel_resource->generation;
    int status = PHP_AMQP_RESOURCE_RESPONSE_OK;

    /* The callbacks may drop the last reference to the channel object */
    GC_ADDREF(&channel->zo);

    while (channel_resource->pending_confirms_count > 0) {
        amqp_pending_confirm confirm = channel_resource->pending_confirms[channel_resource->pending_confirms_head];
        amqp_method_t method = {.id = confirm.id};
        amqp_basic_ack_t ack;
        amqp_basic_nack_t nack;

        channel_resource->pending_confirms_head++;
        channel_resource->pending_confirms_count--;
        if (channel_resource->pending_confirms_count == 0) {
            channel_resource->pending_confirms_head = 0;
        }

        if (AMQP_BASIC_ACK_METHOD == confirm.id) {
            ack.delivery_tag = confirm.delivery_tag;
            ack.multiple = confirm.multiple;
            method.decoded = &ack;
            status = php_amqp_handle_basic_ack(channel, &method);
        } else {
            nack.delivery_tag = confirm.delivery_tag;
            nack.multiple = confirm.multiple;
            nack.requeue = confirm.requeue;
            method.decoded = &nack;
            status = php_amqp_handle_basic_nack(channel, &method);
        }

        if (EG(exception)) {
            status = PHP_AMQP_RESOURCE_RESPONSE_BREAK;
            break;
        }

        /* The callback may have closed or replaced the channel, leave it to the caller to verify it again */
        channel_resource = channel->channel_resource;
        if (PHP_AMQP_RESOURCE_RESPONSE_OK != status ||
            !php_amqp_channel_resource_is_current(channel_resource, connection_resource, generation)) {
            break;
        }
    }

    OBJ_RELEASE(&channel->zo);

    return status;
}

static int php_amqp_dispatch_foreign_return(php_amqp_error *error, amqp_channel_resource *owner, amqp_method_t *method)
{
    /* The callback may destroy or replace the owner. Pin its object until we have checked the resource again. */
    amqp_connection_resource *connection = owner->connection_resource;
    amqp_channel_object *channel = owner->parent;
    uint64_t generation = owner->generation;
    GC_ADDREF(&channel->zo);

    int status = php_amqp_handle_basic_return(error, channel, method);

    owner = channel->channel_resource;
    if (php_amqp_channel_resource_is_current(owner, connection, generation)) {
        php_amqp_maybe_release_buffers_on_channel(connection, owner);
    }
    OBJ_RELEASE(&channel->zo);

    /* A false return only stops a wait on the owning channel. Exceptions still propagate. */
    return status == PHP_AMQP_RESOURCE_RESPONSE_BREAK ? PHP_AMQP_RESOURCE_RESPONSE_OK : status;
}

int php_amqp_dispatch_method(php_amqp_error *error, amqp_channel_resource *owner, amqp_method_t *method, bool foreign)
{
    /* Confirms can wait for their owner. A return must consume its content frames and invoke the callback now. */
    switch (method->id) {
        case AMQP_BASIC_ACK_METHOD: {
            if (!foreign) {
                return php_amqp_handle_basic_ack(owner->parent, method);
            }
            amqp_basic_ack_t *m = (amqp_basic_ack_t *) method->decoded;
            php_amqp_enqueue_confirm(owner, method->id, m->delivery_tag, m->multiple, 0);
            break;
        }
        case AMQP_BASIC_NACK_METHOD: {
            if (!foreign) {
                return php_amqp_handle_basic_nack(owner->parent, method);
            }
            amqp_basic_nack_t *m = (amqp_basic_nack_t *) method->decoded;
            php_amqp_enqueue_confirm(owner, method->id, m->delivery_tag, m->multiple, m->requeue);
            break;
        }
        case AMQP_BASIC_RETURN_METHOD:
            if (foreign) {
                return php_amqp_dispatch_foreign_return(error, owner, method);
            }
            return php_amqp_handle_basic_return(error, owner->parent, method);
        default:
            spprintf(&error->message, 0, "An unexpected method was received 0x%08X\n", method->id);
            return PHP_AMQP_RESOURCE_RESPONSE_UNEXPECTED;
    }

    php_amqp_maybe_release_buffers_on_channel(owner->connection_resource, owner);
    return PHP_AMQP_RESOURCE_RESPONSE_OK;
}
