<?php

declare(strict_types=1);

namespace PhpAmqp\Rector\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\BitwiseOr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Name\FullyQualified;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces the global AMQP_* constants deprecated in php-amqp 3.0 with the flag enums and enums.
 */
final class MigrateGlobalConstantsRector extends AbstractRector
{
    /**
     * Flag constants and their AMQP\Flags enum
     */
    private const FLAGS = [
        'AMQP_NOPARAM' => 'None',
        'AMQP_JUST_CONSUME' => 'JustConsume',
        'AMQP_DURABLE' => 'Durable',
        'AMQP_PASSIVE' => 'Passive',
        'AMQP_EXCLUSIVE' => 'Exclusive',
        'AMQP_AUTODELETE' => 'AutoDelete',
        'AMQP_INTERNAL' => 'Internal',
        'AMQP_NOLOCAL' => 'NoLocal',
        'AMQP_AUTOACK' => 'AutoAck',
        'AMQP_IFEMPTY' => 'IfEmpty',
        'AMQP_IFUNUSED' => 'IfUnused',
        'AMQP_MANDATORY' => 'Mandatory',
        'AMQP_MULTIPLE' => 'Multiple',
        'AMQP_REQUEUE' => 'Requeue',
        'AMQP_NB_CONSUME' => 'NonBlocking',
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

    /**
     * Methods of AMQP\Queue and AMQP\Exchange taking flags, with the position of the flags where it is unambiguous
     */
    private const FLAG_METHODS = [
        'setflags' => 0,
        'get' => 0,
        'consume' => 1,
        'ack' => 1,
        'nack' => 1,
        'reject' => 1,
        'publish' => 2,
        // Queue::delete($flags) and Exchange::delete($name, $flags)
        'delete' => null,
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Replace the global AMQP_* constants with the flag enums and enums', [
            new CodeSample(
                <<<'CODE_SAMPLE'
$queue->setFlags(AMQP_DURABLE | AMQP_EXCLUSIVE);
$queue->consume($callback, AMQP_AUTOACK);
$exchange->setType(AMQP_EX_TYPE_TOPIC);
CODE_SAMPLE
                ,
                <<<'CODE_SAMPLE'
$queue->setFlags(\AMQP\Flags\Durable::Flag | \AMQP\Flags\Exclusive::Flag);
$queue->consume($callback, \AMQP\Flags\AutoAck::Flag);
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
            return $this->replaceEnumConstant($node);
        }

        $method = $this->getName($node->name);
        if ($method === null || !array_key_exists(strtolower($method), self::FLAG_METHODS)) {
            return null;
        }

        $flagsPosition = self::FLAG_METHODS[strtolower($method)];
        $changed = false;
        foreach ($node->args as $position => $arg) {
            if (!$arg instanceof Arg || $arg->unpack || $arg->name !== null) {
                continue;
            }

            $flags = $flagsPosition === $position && $this->isNull($arg->value)
                ? $this->createFlag('None')
                : $this->replaceFlags($arg->value);

            if ($flags !== null) {
                $arg->value = $flags;
                $changed = true;
            }
        }

        return $changed ? $node : null;
    }

    /**
     * Only expressions made of flag constants alone, a partially replaced expression would mix ints and flags
     */
    private function replaceFlags(Expr $expr): ?Expr
    {
        if ($expr instanceof BitwiseOr) {
            $left = $this->replaceFlags($expr->left);
            $right = $this->replaceFlags($expr->right);

            return $left !== null && $right !== null ? new BitwiseOr($left, $right) : null;
        }

        if (!$expr instanceof ConstFetch) {
            return null;
        }

        $name = ltrim($expr->name->toString(), '\\');

        return isset(self::FLAGS[$name]) ? $this->createFlag(self::FLAGS[$name]) : null;
    }

    private function isNull(Expr $expr): bool
    {
        return $expr instanceof ConstFetch && strtolower($expr->name->toString()) === 'null';
    }

    private function createFlag(string $enum): ClassConstFetch
    {
        return new ClassConstFetch(new FullyQualified('AMQP\\Flags\\' . $enum), 'Flag');
    }

    private function replaceEnumConstant(ConstFetch $constFetch): ?Expr
    {
        $name = ltrim($constFetch->name->toString(), '\\');

        if (!isset(self::ENUM_CASES[$name])) {
            return null;
        }

        [$enum, $case] = self::ENUM_CASES[$name];

        return new PropertyFetch(new ClassConstFetch(new FullyQualified($enum), $case), 'value');
    }
}
