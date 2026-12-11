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
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Const_;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;
use Rector\NodeTypeResolver\Node\AttributeKey;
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
     * Position of the flags parameter of the methods taking flags, by class
     */
    private const FLAG_PARAMETERS = [
        'AMQP\\Queue' => [
            'setflags' => 0,
            'get' => 0,
            'consume' => 1,
            'ack' => 1,
            'nack' => 1,
            'reject' => 1,
            'delete' => 0,
        ],
        'AMQP\\Exchange' => [
            'setflags' => 0,
            'publish' => 2,
            'delete' => 1,
        ],
    ];

    /**
     * Classes whose methods take flags, the deprecated ones keep the int API but are renamed in the same run
     */
    private const FLAG_CLASSES = [
        'AMQP\\Queue' => 'AMQP\\Queue',
        'AMQPQueue' => 'AMQP\\Queue',
        'AMQP\\Exchange' => 'AMQP\\Exchange',
        'AMQPExchange' => 'AMQP\\Exchange',
    ];

    /**
     * Constants declared with const in the namespace being traversed, lowercased
     *
     * @var list<string>
     */
    private array $namespaceConstants = [];

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider
    ) {
    }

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
        return [Namespace_::class, MethodCall::class, NullsafeMethodCall::class, ConstFetch::class];
    }

    /**
     * @param Namespace_|MethodCall|NullsafeMethodCall|ConstFetch $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Namespace_) {
            // Visited before the constants used in it
            $this->namespaceConstants = $this->findNamespaceConstants($node);

            return null;
        }

        if ($node instanceof ConstFetch) {
            return $this->replaceEnumConstant($node);
        }

        $method = $this->getName($node->name);
        $class = $this->resolveFlagClass($node);
        if ($method === null || $class === null || !isset(self::FLAG_PARAMETERS[$class][strtolower($method)])) {
            return null;
        }

        $arg = $this->findFlagsArg($node, self::FLAG_PARAMETERS[$class][strtolower($method)]);
        if ($arg === null) {
            return null;
        }

        $flags = $this->isNull($arg->value) ? $this->createFlag('None') : $this->replaceFlags($arg->value);
        if ($flags === null) {
            return null;
        }

        $arg->value = $flags;

        return $node;
    }

    private function resolveFlagClass(MethodCall|NullsafeMethodCall $methodCall): ?string
    {
        // $queue?->get() calls the method of ?AMQPQueue
        $type = TypeCombinator::removeNull($this->getType($methodCall->var));
        foreach (self::FLAG_CLASSES as $class => $flagClass) {
            if ((new ObjectType($class))->isSuperTypeOf($type)->yes()) {
                return $flagClass;
            }
        }

        return null;
    }

    private function findFlagsArg(MethodCall|NullsafeMethodCall $methodCall, int $position): ?Arg
    {
        foreach ($methodCall->args as $index => $arg) {
            if (!$arg instanceof Arg || $arg->unpack) {
                return null;
            }

            if ($arg->name !== null ? $arg->name->toString() === 'flags' : $index === $position) {
                return $arg;
            }
        }

        return null;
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

        $name = $this->resolveGlobalConstant($expr);

        return $name !== null && isset(self::FLAGS[$name]) ? $this->createFlag(self::FLAGS[$name]) : null;
    }

    /**
     * The name of the global constant fetched, null for a constant of a namespace, e.g. App\\AMQP_EX_TYPE_DIRECT used
     * as AMQP_EX_TYPE_DIRECT within namespace App
     */
    private function resolveGlobalConstant(ConstFetch $constFetch): ?string
    {
        $name = $constFetch->name;
        if ($name->isFullyQualified()) {
            return $name->toString();
        }

        if (!$name->isUnqualified()) {
            return null;
        }

        $namespaced = $name->getAttribute(AttributeKey::NAMESPACED_NAME);
        $namespaced = $namespaced instanceof Name ? $namespaced->toString() : $namespaced;
        if (is_string($namespaced) && $namespaced !== $name->toString()) {
            $scope = $constFetch->getAttribute(AttributeKey::SCOPE);
            if (
                in_array(strtolower($namespaced), $this->namespaceConstants, true)
                || $this->reflectionProvider->hasConstant(
                    new FullyQualified($namespaced),
                    $scope instanceof Scope ? $scope : null
                )
            ) {
                return null;
            }
        }

        return $name->toString();
    }

    /**
     * @return list<string>
     */
    private function findNamespaceConstants(Namespace_ $namespace): array
    {
        $constants = [];
        foreach ($namespace->stmts as $stmt) {
            if (!$stmt instanceof Const_) {
                continue;
            }

            foreach ($stmt->consts as $const) {
                $constants[] = strtolower(
                    ltrim(($namespace->name?->toString() ?? '') . '\\' . $const->name->toString(), '\\')
                );
            }
        }

        return $constants;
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
        $name = $this->resolveGlobalConstant($constFetch);

        if ($name === null || !isset(self::ENUM_CASES[$name])) {
            return null;
        }

        [$enum, $case] = self::ENUM_CASES[$name];

        return new PropertyFetch(new ClassConstFetch(new FullyQualified($enum), $case), 'value');
    }
}
