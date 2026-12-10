<?php

declare(strict_types=1);

namespace PhpAmqp\Rector\Rector;

use PhpParser\Node;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeVisitor;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Removes imports of the class names deprecated in php-amqp 3.0. RenameClassRector rewrites their usages to the
 * fully qualified new names but leaves the imports, which keep raising the deprecation.
 */
final class RemoveDeprecatedClassImportsRector extends AbstractRector
{
    public const CLASS_RENAMES = [
        'AMQPBasicProperties' => 'AMQP\\BasicProperties',
        'AMQPChannel' => 'AMQP\\Channel',
        'AMQPChannelException' => 'AMQP\\ChannelException',
        'AMQPConnectionException' => 'AMQP\\ConnectionException',
        'AMQPConnectionIO' => 'AMQP\\ConnectionIO',
        'AMQPDecimal' => 'AMQP\\Decimal',
        'AMQPEnvelope' => 'AMQP\\Envelope',
        'AMQPEnvelopeException' => 'AMQP\\EnvelopeException',
        'AMQPException' => 'AMQP\\Exception',
        'AMQPExchange' => 'AMQP\\Exchange',
        'AMQPExchangeException' => 'AMQP\\ExchangeException',
        'AMQPQueue' => 'AMQP\\Queue',
        'AMQPQueueException' => 'AMQP\\QueueException',
        'AMQPTimestamp' => 'AMQP\\Timestamp',
        'AMQPValue' => 'AMQP\\Value',
        'AMQPValueException' => 'AMQP\\ValueException',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Remove imports of the deprecated php-amqp class names', [
            new CodeSample(
                <<<'CODE_SAMPLE'
namespace App;

use AMQPQueue;
CODE_SAMPLE
                ,
                <<<'CODE_SAMPLE'
namespace App;
CODE_SAMPLE
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Use_::class];
    }

    /**
     * @param Use_ $node
     */
    public function refactor(Node $node): Node|int|null
    {
        if ($node->type !== Use_::TYPE_NORMAL) {
            return null;
        }

        $deprecated = array_change_key_case(self::CLASS_RENAMES);
        $uses = array_values(array_filter(
            $node->uses,
            static fn (Node\UseItem $use): bool => !isset($deprecated[strtolower($use->name->toString())])
        ));

        if (count($uses) === count($node->uses)) {
            return null;
        }

        if ($uses === []) {
            return NodeVisitor::REMOVE_NODE;
        }

        $node->uses = $uses;

        return $node;
    }
}
