/* This is a generated file, edit stubs/AMQP/Values/Timestamp.php instead.
 * Stub hash: 9845a20bb3a2631eff382467fee7b13e51b55835 */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Values_Timestamp___construct, 0, 0, 1)
	ZEND_ARG_TYPE_MASK(0, timestamp, MAY_BE_LONG|MAY_BE_DOUBLE|MAY_BE_STRING, NULL)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Values_Timestamp___toString, 0, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Values_Timestamp_getTimestamp arginfo_class_AMQP_Values_Timestamp___toString

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Values_Timestamp_toAmqpValue, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Values_Timestamp___serialize, 0, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Values_Timestamp___unserialize, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()
