/* This is a generated file, edit stubs/AMQP/Envelope.php instead.
 * Stub hash: 4ab1f4c6cf3e1c24bbf80486eb3de45b68d75a4c */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Envelope___construct, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Envelope_getBody, 0, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Envelope_getRoutingKey arginfo_class_AMQP_Envelope_getBody

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Envelope_getConsumerTag, 0, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Envelope_getDeliveryTag, 0, 0, IS_LONG, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Envelope_getExchangeName arginfo_class_AMQP_Envelope_getConsumerTag

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Envelope_isRedelivery, 0, 0, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Envelope_getHeader, 0, 1, IS_MIXED, 0)
	ZEND_ARG_TYPE_INFO(0, headerName, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Envelope_hasHeader, 0, 1, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO(0, headerName, IS_STRING, 0)
ZEND_END_ARG_INFO()
