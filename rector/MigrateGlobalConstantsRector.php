<?php

declare(strict_types=1);

namespace PhpAmqp\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\BitwiseOr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Name\FullyQualified;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces the global AMQP_* constants deprecated in php-amqp 3.0 with the flag classes and enums.
 */
final class MigrateGlobalConstantsRector extends AbstractRector
{
    /**
     * Flags with exactly one replacement
     */
    private const FLAGS = [
        'AMQP_JUST_CONSUME' => ['AMQP\\ConsumeFlags', 'JUST_CONSUME'],
        'AMQP_NOLOCAL' => ['AMQP\\ConsumeFlags', 'NOLOCAL'],
        'AMQP_AUTOACK' => ['AMQP\\ConsumeFlags', 'AUTOACK'],
        'AMQP_NB_CONSUME' => ['AMQP\\ConsumeFlags', 'NB_CONSUME'],
        'AMQP_EXCLUSIVE' => ['AMQP\\QueueFlags', 'EXCLUSIVE'],
        'AMQP_INTERNAL' => ['AMQP\\ExchangeFlags', 'INTERNAL'],
        'AMQP_IFEMPTY' => ['AMQP\\DeleteFlags', 'IFEMPTY'],
        'AMQP_IFUNUSED' => ['AMQP\\DeleteFlags', 'IFUNUSED'],
        'AMQP_MANDATORY' => ['AMQP\\PublishFlags', 'MANDATORY'],
        'AMQP_IMMEDIATE' => ['AMQP\\PublishFlags', 'IMMEDIATE'],
        'AMQP_MULTIPLE' => ['AMQP\\AckFlags', 'MULTIPLE'],
        'AMQP_REQUEUE' => ['AMQP\\AckFlags', 'REQUEUE'],
    ];

    /**
     * Flags of several flag classes, replaced where the method call tells which one
     */
    private const SHARED_FLAGS = [
        'AMQP_NOPARAM' => 'NOPARAM',
        'AMQP_DURABLE' => 'DURABLE',
        'AMQP_PASSIVE' => 'PASSIVE',
        'AMQP_AUTODELETE' => 'AUTODELETE',
    ];

    /**
     * Replaced by the backing value of the case, which keeps comparisons with getters working
     */
    private const ENUM_CASES = [
        'AMQP_EX_TYPE_DIRECT' => ['AMQP\\ExchangeType', 'Direct'],
        'AMQP_EX_TYPE_FANOUT' => ['AMQP\\ExchangeType', 'Fanout'],
        'AMQP_EX_TYPE_TOPIC' => ['AMQP\\ExchangeType', 'Topic'],
        'AMQP_EX_TYPE_HEADERS' => ['AMQP\\ExchangeType', 'Headers'],
        'AMQP_SASL_METHOD_PLAIN' => ['AMQP\\SaslMethod', 'Plain'],
        'AMQP_SASL_METHOD_EXTERNAL' => ['AMQP\\SaslMethod', 'External'],
        'AMQP_DELIVERY_MODE_TRANSIENT' => ['AMQP\\DeliveryMode', 'Transient'],
        'AMQP_DELIVERY_MODE_PERSISTENT' => ['AMQP\\DeliveryMode', 'Persistent'],
    ];

    private const METHOD_FLAGS = [
        'publish' => 'AMQP\\PublishFlags',
        'consume' => 'AMQP\\ConsumeFlags',
        'get' => 'AMQP\\ConsumeFlags',
        'ack' => 'AMQP\\AckFlags',
        'nack' => 'AMQP\\AckFlags',
        'reject' => 'AMQP\\AckFlags',
        'delete' => 'AMQP\\DeleteFlags',
    ];

    private const SET_FLAGS_RECEIVERS = [
        'AMQP\\Queue' => 'AMQP\\QueueFlags',
        'AMQPQueue' => 'AMQP\\QueueFlags',
        'AMQP\\Exchange' => 'AMQP\\ExchangeFlags',
        'AMQPExchange' => 'AMQP\\ExchangeFlags',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Replace the global AMQP_* constants with flag classes and enums', [
            new CodeSample(
                <<<'CODE_SAMPLE'
$queue->setFlags(AMQP_DURABLE | AMQP_EXCLUSIVE);
$queue->consume($callback, AMQP_AUTOACK);
$exchange->setType(AMQP_EX_TYPE_TOPIC);
CODE_SAMPLE
                ,
                <<<'CODE_SAMPLE'
$queue->setFlags(\AMQP\QueueFlags::DURABLE | \AMQP\QueueFlags::EXCLUSIVE);
$queue->consume($callback, \AMQP\ConsumeFlags::AUTOACK);
$exchange->setType(\AMQP\ExchangeType::Topic->value);
CODE_SAMPLE
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [MethodCall::class, ConstFetch::class];
    }

    /**
     * @param MethodCall|ConstFetch $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof ConstFetch) {
            return $this->replaceConstant($node, null);
        }

        $flagsClass = $this->resolveFlagsClass($node);
        if ($flagsClass === null) {
            return null;
        }

        $changed = false;
        foreach ($node->args as $arg) {
            if (!$arg instanceof Arg) {
                continue;
            }

            $value = $this->replaceFlags($arg->value, $flagsClass);
            if ($value !== null) {
                $arg->value = $value;
                $changed = true;
            }
        }

        return $changed ? $node : null;
    }

    private function resolveFlagsClass(MethodCall $methodCall): ?string
    {
        $method = $this->getName($methodCall->name);
        if ($method === null) {
            return null;
        }

        $method = strtolower($method);
        if ($method !== 'setflags') {
            return self::METHOD_FLAGS[$method] ?? null;
        }

        foreach (self::SET_FLAGS_RECEIVERS as $class => $flagsClass) {
            if ($this->isObjectType($methodCall->var, new ObjectType($class))) {
                return $flagsClass;
            }
        }

        return null;
    }

    private function replaceFlags(Expr $expr, string $flagsClass): ?Expr
    {
        if ($expr instanceof BitwiseOr) {
            $left = $this->replaceFlags($expr->left, $flagsClass);
            $right = $this->replaceFlags($expr->right, $flagsClass);
            if ($left === null && $right === null) {
                return null;
            }

            $expr->left = $left ?? $expr->left;
            $expr->right = $right ?? $expr->right;

            return $expr;
        }

        return $expr instanceof ConstFetch ? $this->replaceConstant($expr, $flagsClass) : null;
    }

    private function replaceConstant(ConstFetch $constFetch, ?string $flagsClass): ?Expr
    {
        $name = ltrim($constFetch->name->toString(), '\\');

        if (isset(self::FLAGS[$name])) {
            [$class, $constant] = self::FLAGS[$name];

            return new ClassConstFetch(new FullyQualified($class), $constant);
        }

        if (isset(self::SHARED_FLAGS[$name]) && $flagsClass !== null) {
            return new ClassConstFetch(new FullyQualified($flagsClass), self::SHARED_FLAGS[$name]);
        }

        if (isset(self::ENUM_CASES[$name])) {
            [$enum, $case] = self::ENUM_CASES[$name];

            return new PropertyFetch(new ClassConstFetch(new FullyQualified($enum), $case), 'value');
        }

        return null;
    }
}
