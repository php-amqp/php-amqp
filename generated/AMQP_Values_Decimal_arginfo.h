/* This is a generated file, edit stubs/AMQP/Values/Decimal.php instead.
 * Stub hash: 91fd5ea4cb922948f4b665278bb278054a1c242a */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Values_Decimal___construct, 0, 0, 2)
	ZEND_ARG_TYPE_INFO(0, exponent, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, significand, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Values_Decimal_getExponent, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Values_Decimal_getSignificand arginfo_class_AMQP_Values_Decimal_getExponent

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Values_Decimal_toAmqpValue, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Values_Decimal___serialize, 0, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Values_Decimal___unserialize, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()
