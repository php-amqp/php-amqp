/* This is a generated file, edit stubs/AMQP/Flags/QueueFlagSet.php instead.
 * Stub hash: 02ce51c7198d41c9412f7cbd48c8c915f2375e6f */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_AMQP_Flags_QueueFlagSet___construct, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Flags_QueueFlagSet_has, 0, 1, _IS_BOOL, 0)
	ZEND_ARG_OBJ_INFO(0, flag, AMQP\\Flags\\Flag, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Flags_QueueFlagSet_toArray, 0, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_AMQP_Flags_QueueFlagSet___serialize arginfo_class_AMQP_Flags_QueueFlagSet_toArray

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_AMQP_Flags_QueueFlagSet___unserialize, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, data, IS_ARRAY, 0)
ZEND_END_ARG_INFO()
