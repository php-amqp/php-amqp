/* This is a generated file, edit stubs/AMQP/BasicProperties.php instead.
 * Stub hash: 79cb0b822b84a1f165ea883fc1ed02e869a766ee */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_BasicProperties___construct, 0, 0, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, contentType, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, contentEncoding, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, headers, IS_ARRAY, 0, "[]")
	ZEND_ARG_OBJ_TYPE_MASK(0, deliveryMode, AMQP\\DeliveryMode, MAY_BE_LONG, "AMQP\\DeliveryMode::Transient")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, priority, IS_LONG, 0, "0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, correlationId, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, replyTo, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, expiration, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, messageId, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, timestamp, IS_LONG, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, type, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, userId, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, appId, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, clusterId, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_BasicProperties_getContentType, 0, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_BasicProperties_getContentEncoding arginfo_class_AMQP_BasicProperties_getContentType

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_BasicProperties_getHeaders, 0, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_AMQP_BasicProperties_getHeaderTable, 0, 0, AMQP\\Values\\HeaderTable, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_BasicProperties_getDeliveryMode, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_BasicProperties_getPriority arginfo_class_AMQP_BasicProperties_getDeliveryMode

#define arginfo_class_AMQP_BasicProperties_getCorrelationId arginfo_class_AMQP_BasicProperties_getContentType

#define arginfo_class_AMQP_BasicProperties_getReplyTo arginfo_class_AMQP_BasicProperties_getContentType

#define arginfo_class_AMQP_BasicProperties_getExpiration arginfo_class_AMQP_BasicProperties_getContentType

#define arginfo_class_AMQP_BasicProperties_getMessageId arginfo_class_AMQP_BasicProperties_getContentType

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_BasicProperties_getTimestamp, 0, 0, IS_LONG, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_BasicProperties_getType arginfo_class_AMQP_BasicProperties_getContentType

#define arginfo_class_AMQP_BasicProperties_getUserId arginfo_class_AMQP_BasicProperties_getContentType

#define arginfo_class_AMQP_BasicProperties_getAppId arginfo_class_AMQP_BasicProperties_getContentType

#define arginfo_class_AMQP_BasicProperties_getClusterId arginfo_class_AMQP_BasicProperties_getContentType

#define arginfo_class_AMQP_BasicProperties___serialize arginfo_class_AMQP_BasicProperties_getHeaders

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_BasicProperties___unserialize, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()
